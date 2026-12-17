<?php

use App\Models\Order;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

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

// Envoie les e-mails en attente. Un seul cron suffit donc sur le serveur (schedule:run).
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping(5)
    ->when(fn () => config('queue.default') !== 'sync');
