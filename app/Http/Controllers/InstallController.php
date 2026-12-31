<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Category;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * Installation et mises à jour sur un hébergement Web sans accès SSH (OVHcloud mutualisé).
 *
 * Page /installation/{jeton}, active seulement si INSTALL_TOKEN est rempli dans .env.
 * Elle vérifie le serveur, lance les migrations et la mise en cache, et crée le premier
 * super administrateur tant qu'il n'existe aucun compte administrateur.
 * Sans session ni base : elle marche avant même que les tables existent.
 */
class InstallController extends Controller
{
    public function show(string $token): View
    {
        $this->guard($token);

        return view('installation', ['token' => $token, 'checks' => $this->checks(), 'steps' => null, 'needsAdmin' => $this->needsAdmin(), 'fieldErrors' => [], 'old' => []]);
    }

    public function run(string $token): View
    {
        $this->guard($token);
        @set_time_limit(300);

        $steps = [];
        $step = function (string $label, callable $do) use (&$steps) {
            try {
                $out = trim((string) $do());
                $steps[] = ['label' => $label, 'ok' => true, 'out' => $out];
            } catch (Throwable $e) {
                $steps[] = ['label' => $label, 'ok' => false, 'out' => $e->getMessage()];
                report($e);

                return false;
            }

            return true;
        };
        $artisan = function (string $command, array $args = []) {
            Artisan::call($command, $args);

            return Artisan::output();
        };

        // Les anciens fichiers de cache ne doivent pas masquer la nouvelle version.
        $step('Vider les anciens caches', function () use ($artisan) {
            if (app()->runningUnitTests()) {
                return 'Tests : rien à vider.';
            }
            foreach (['config:clear', 'route:clear', 'view:clear', 'event:clear'] as $c) {
                $artisan($c);
            }
            // Un module ajouté (par exemple la connexion avec Google) doit être déclaré.
            $artisan('package:discover');

            return 'Caches vidés, modules relus.';
        });
        $ok = $step('Mettre la base de données à jour', fn () => $artisan('migrate', ['--force' => true]) ?: 'Rien à faire.');
        if ($ok) {
            $step('Catégories de départ', fn () => Category::count() === 0
                ? $artisan('db:seed', ['--class' => 'CategorySeeder', '--force' => true])
                : Category::count().' catégories déjà en place.');
        }
        $step('Dossier des photos', function () use ($artisan) {
            if (config('filesystems.disks.public.root') === public_path('storage')) {
                File::ensureDirectoryExists(public_path('storage'));

                return 'Photos rangées dans public/storage.';
            }
            if (is_link(public_path('storage')) || is_dir(public_path('storage'))) {
                return 'Déjà en place.';
            }

            return $artisan('storage:link');
        });
        // Pas de mise en cache pendant les tests automatiques (elle recharge la configuration).
        if ($ok && ! app()->runningUnitTests()) {
            $step('Mise en cache (site plus rapide)', function () use ($artisan) {
                foreach (['config:cache', 'route:cache', 'view:cache', 'event:cache'] as $c) {
                    $artisan($c);
                }

                return 'Configuration, adresses et pages en cache.';
            });
            $step('Relancer les tâches d\'arrière-plan', fn () => $artisan('queue:restart'));
        }

        return view('installation', ['token' => $token, 'checks' => $this->checks(), 'steps' => $steps, 'needsAdmin' => $this->needsAdmin(), 'fieldErrors' => [], 'old' => []]);
    }

    public function admin(Request $request, string $token): View
    {
        $this->guard($token);
        abort_unless($this->needsAdmin(), 403, 'Un compte administrateur existe déjà : connectez-vous au site.');

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ], [
            'required' => 'Ce champ est obligatoire.',
            'email' => 'Adresse e-mail invalide.',
            'min' => '12 caractères au moins.',
            'confirmed' => 'Les deux mots de passe sont différents.',
        ]);
        $phone = filled($request->input('phone')) ? Phone::normalize($request->input('phone')) : null;
        $validator->after(function ($v) use ($request, $phone) {
            if (filled($request->input('phone')) && $phone === null) {
                $v->errors()->add('phone', 'Numéro sénégalais à 9 chiffres, par exemple 77 123 45 67.');
            }
        });

        if ($validator->fails()) {
            return view('installation', ['token' => $token, 'checks' => $this->checks(), 'steps' => null, 'needsAdmin' => true,
                'fieldErrors' => $validator->errors()->toArray(), 'old' => $request->only('name', 'email', 'phone')]);
        }

        try {
            $user = User::create([
                'role' => Role::Admin, 'name' => $request->input('name'), 'email' => Str::lower($request->input('email')),
                'phone' => $phone ? Phone::format($phone) : null, 'city' => 'Dakar', 'password' => $request->input('password'),
            ]);
            $user->forceFill(['is_super_admin' => true, 'email_verified_at' => now()])->save();
        } catch (\Throwable $e) {
            report($e);

            // La cause s'affiche ici : cette page n'est ouverte qu'à l'équipe technique.
            return view('installation', ['token' => $token, 'checks' => $this->checks(), 'steps' => null, 'needsAdmin' => true,
                'fieldErrors' => ['general' => ['Le compte n\'a pas pu être créé : '.Str::limit($e->getMessage(), 400)]],
                'old' => $request->only('name', 'email', 'phone')]);
        }

        return view('installation', ['token' => $token, 'checks' => $this->checks(), 'steps' => null, 'needsAdmin' => false,
            'fieldErrors' => [], 'old' => [], 'created' => $user->email]);
    }

    /**
     * Ferme la page : vide INSTALL_TOKEN dans le .env (et dans la configuration en cache).
     * À la mise à jour suivante, le script de décompression crée un nouveau jeton.
     */
    public function close(string $token): View
    {
        $this->guard($token);

        $file = app()->environmentFilePath();
        $env = is_file($file) ? (string) file_get_contents($file) : '';
        $closed = preg_replace('/^INSTALL_TOKEN=.*$/m', 'INSTALL_TOKEN=', $env, -1, $count);
        if ($count === 0 || file_put_contents($file, $closed) === false) {
            return view('installation-fermee', ['ok' => false]);
        }

        config(['marketplace.install_token' => null]);
        if (app()->configurationIsCached() && ! app()->runningUnitTests()) {
            try {
                Artisan::call('config:cache');
            } catch (Throwable) {
                Artisan::call('config:clear');
            }
        }

        return view('installation-fermee', ['ok' => true]);
    }

    private function guard(string $token): void
    {
        $expected = (string) config('marketplace.install_token');
        abort_if(strlen($expected) < 32 || ! hash_equals($expected, $token), 404);
    }

    private function needsAdmin(): bool
    {
        try {
            return Schema::hasTable('users') && ! User::where('role', Role::Admin)->exists();
        } catch (Throwable) {
            return false;
        }
    }

    /** @return array<int, array{label: string, ok: bool, value: string}> */
    private function checks(): array
    {
        $checks = [];
        $add = function (string $label, bool $ok, string $value) use (&$checks) {
            $checks[] = compact('label', 'ok', 'value');
        };

        $add('PHP 8.2 ou plus', version_compare(PHP_VERSION, '8.2.0', '>='), PHP_VERSION);
        $missing = array_values(array_filter(['pdo_mysql', 'mbstring', 'openssl', 'curl', 'fileinfo', 'gd', 'intl', 'zip', 'bcmath'], fn ($e) => ! extension_loaded($e)));
        $add('Extensions PHP', ! $missing, $missing ? 'manquantes : '.implode(', ', $missing) : 'toutes présentes');
        $add('Clé de l\'application (APP_KEY)', str_starts_with((string) config('app.key'), 'base64:'), config('app.key') ? 'remplie' : 'vide');
        $add('Mode production', app()->isProduction() && ! config('app.debug'), app()->environment().(config('app.debug') ? ', débogage activé' : ''));
        $add('Dossiers en écriture', is_writable(storage_path()) && is_writable(base_path('bootstrap/cache')), is_writable(storage_path()) ? 'storage et bootstrap/cache' : 'storage non modifiable');

        try {
            DB::select('select 1');
            $pending = collect(File::files(database_path('migrations')))->count() - (Schema::hasTable('migrations') ? DB::table('migrations')->count() : 0);
            $add('Base de données', true, DB::getDatabaseName().($pending > 0 ? " · {$pending} mise(s) à jour à faire" : ' · à jour'));
        } catch (Throwable $e) {
            $add('Base de données', false, 'connexion impossible : vérifiez DB_HOST, DB_DATABASE, DB_USERNAME et DB_PASSWORD dans .env');
        }

        return $checks;
    }
}
