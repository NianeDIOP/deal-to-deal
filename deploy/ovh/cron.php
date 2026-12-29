<?php

/*
 * Tâche planifiée d'un hébergement Web OVHcloud (mutualisé).
 * Espace client OVHcloud → Hébergements → Tâches planifiées - Cron → Ajouter :
 *   Commande : deal/deploy/ovh/cron.php · Langage : PHP 8.3 · Fréquence : toutes les heures.
 *
 * Le cron d'OVHcloud ne passe qu'une fois par heure, et à une minute quelconque :
 * on lance donc directement les tâches, sans passer par « schedule:run ».
 */

use App\Http\Controllers\Admin\ServerController;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;

define('LARAVEL_START', microtime(true));
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$tasks = [
    ['commandes:confirmer-receptions', []],
    ['commandes:annuler-impayees', []],
];
// Envois en attente, si la file d'attente n'est pas en mode immédiat (sync).
if (config('queue.default') !== 'sync') {
    $tasks[] = ['queue:work', ['--stop-when-empty' => true, '--max-time' => 240, '--tries' => 3]];
}

$status = 0;
foreach ($tasks as [$command, $args]) {
    try {
        $code = $kernel->call($command, $args);
        echo date('Y-m-d H:i:s')." {$command} : ".trim($kernel->output()).PHP_EOL;
        $status = max($status, $code);
    } catch (Throwable $e) {
        report($e);
        echo date('Y-m-d H:i:s')." {$command} : ÉCHEC ".$e->getMessage().PHP_EOL;
        $status = 1;
    }
}

// Preuve de passage, affichée dans « État du serveur ».
Cache::forever(ServerController::HEARTBEAT, now()->toIso8601String());

exit($status);
