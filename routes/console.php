<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Payments\Payments;
use App\Support\Notify;
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use App\Support\Phone;
use App\Http\Controllers\Admin\ServerController;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

// Confirme d'office la réception 48 h après la livraison, s'il n'y a pas de réclamation ouverte.
Artisan::command('commandes:confirmer-receptions', function () {
    $count = 0;
    Order::awaitingAutomaticReception()->chunkById(200, function ($orders) use (&$count) {
        foreach ($orders as $order) {
            $order->confirmReception(automatic: true);
            $count++;
        }
    });
    $this->info("{$count} réception(s) confirmée(s) automatiquement.");
})->purpose('Confirme la réception des commandes livrées depuis plus de 48 h');

Schedule::command('commandes:confirmer-receptions')->hourly()->withoutOverlapping();

// Annule les commandes à payer en ligne restées impayées, pour remettre le stock en vente.
Artisan::command('commandes:annuler-impayees', function () {
    if (! Payments::enabled()) {
        $this->info('Paiement en ligne non activé : rien à faire.');

        return;
    }
    $count = 0;
    Order::where('status', OrderStatus::Pending)->where('payment_status', PaymentStatus::Pending)
        ->where('payment_method', '!=', PaymentMethod::CashOnDelivery)
        ->where('created_at', '<', now()->subHours((int) config('marketplace.unpaid_cancel_hours')))
        ->chunkById(200, function ($orders) use (&$count) {
            foreach ($orders as $order) {
                DB::transaction(function () use ($order) {
                    $order->releaseStock();
                    $order->moveTo(OrderStatus::Cancelled);
                });
                Notify::unpaidOrderCancelled($order);
                $count++;
            }
        });
    $this->info("{$count} commande(s) impayée(s) annulée(s).");
})->purpose('Annule les commandes impayées et remet leur stock en vente');

Schedule::command('commandes:annuler-impayees')->hourly()->withoutOverlapping();

// Envoie les e-mails en attente. Un seul cron suffit donc sur le serveur (schedule:run).
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping(5)
    ->when(fn () => config('queue.default') !== 'sync');

// Donne (ou retire avec --retirer) le rôle de super administrateur à un compte administrateur.
Artisan::command('admin:super {email} {--retirer}', function (string $email) {
    $user = User::where('email', $email)->where('role', Role::Admin)->first();
    if (! $user) {
        $this->error("Aucun compte administrateur avec l'adresse {$email}.");

        return 1;
    }
    $user->forceFill(['is_super_admin' => ! $this->option('retirer')])->save();
    $this->info($user->is_super_admin ? "{$user->name} est super administrateur." : "{$user->name} n'est plus super administrateur.");
})->purpose('Donne ou retire le rôle de super administrateur');

// Preuve que la planification tourne : la page « État du serveur » l'affiche.
Schedule::call(fn () => Cache::forever(ServerController::HEARTBEAT, now()->toIso8601String()))
    ->everyMinute()->name('battement')->withoutOverlapping();

// Premier compte de l'équipe, sur le serveur : php artisan admin:creer
// Le mot de passe est tapé dans le terminal, sans s'afficher, et n'est écrit nulle part ailleurs.
Artisan::command('admin:creer', function () {
    $name = text('Nom complet', required: true);
    $email = Str::lower(text('Adresse e-mail', required: true, validate: fn ($v) => match (true) {
        ! filter_var($v, FILTER_VALIDATE_EMAIL) => 'Adresse e-mail invalide.',
        User::where('email', Str::lower($v))->exists() => 'Cette adresse a déjà un compte.',
        default => null,
    }));
    $phone = text('Numéro de téléphone (facultatif, pour se connecter avec)', validate: fn ($v) => match (true) {
        $v === '' => null,
        Phone::normalize($v) === null => 'Numéro sénégalais à 9 chiffres, par exemple 77 123 45 67.',
        User::where('login_phone', Phone::normalize($v))->exists() => 'Ce numéro a déjà un compte.',
        default => null,
    });
    $secret = password('Mot de passe (12 caractères au moins)', required: true, validate: fn ($v) => mb_strlen($v) < 12 ? '12 caractères au moins.' : null);
    password('Confirmer le mot de passe', required: true, validate: fn ($v) => $v !== $secret ? 'Les deux mots de passe sont différents.' : null);

    $user = User::create([
        'role' => Role::Admin, 'name' => $name, 'email' => $email, 'city' => 'Dakar',
        'phone' => $phone ? Phone::format(Phone::normalize($phone)) : null,
        'password' => $secret,
    ]);
    $user->forceFill(['is_super_admin' => true, 'email_verified_at' => now()])->save();
    $this->info("{$user->name} est super administrateur. Connexion : {$email}".($phone ? ' ou '.Phone::format(Phone::normalize($phone)) : '').'.');
})->purpose('Crée un compte super administrateur (première mise en ligne)');
