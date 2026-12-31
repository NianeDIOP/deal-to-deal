<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SettingChange;
use Illuminate\Foundation\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * État du serveur, pour le super administrateur : chaque point est vert, orange ou rouge,
 * avec ce qu'il faut faire. Deux actions sans risque : relancer les tâches d'arrière-plan
 * et renvoyer les envois qui ont échoué.
 */
class ServerController extends Controller
{
    /** Clé écrite chaque minute par la planification (routes/console.php). */
    public const HEARTBEAT = 'server.scheduler.heartbeat';

    public function show(): Response
    {
        $checks = [];
        $add = function (string $label, string $status, string $value, ?string $help = null) use (&$checks) {
            $checks[] = compact('label', 'status', 'value', 'help');
        };

        $production = app()->isProduction();
        $add('Environnement', $production ? 'ok' : 'warn', app()->environment(),
            $production ? null : 'En ligne, mettre APP_ENV=production dans le fichier .env.');
        $add('Mode débogage', config('app.debug') ? ($production ? 'error' : 'warn') : 'ok', config('app.debug') ? 'activé' : 'désactivé',
            config('app.debug') ? 'En ligne, mettre APP_DEBUG=false : sinon les erreurs montrent des informations secrètes.' : null);
        $https = str_starts_with((string) config('app.url'), 'https://');
        $add('Adresse du site', $https || ! $production ? 'ok' : 'error', (string) config('app.url'),
            $https ? null : 'En ligne, APP_URL doit commencer par https://');
        $add('PHP', version_compare(PHP_VERSION, '8.2.0', '>=') ? 'ok' : 'error', PHP_VERSION.' · Laravel '.Application::VERSION);
        $opcache = function_exists('opcache_get_status') && (@opcache_get_status(false)['opcache_enabled'] ?? false);
        $add('Accélérateur PHP (OPcache)', $opcache ? 'ok' : ($production ? 'warn' : 'ok'), $opcache ? 'activé' : 'désactivé',
            $opcache || ! $production ? null : 'Activer opcache dans php.ini : le site répond deux à trois fois plus vite.');
        $add('Configuration en cache', app()->configurationIsCached() ? 'ok' : ($production ? 'warn' : 'ok'),
            app()->configurationIsCached() ? 'oui' : 'non', $production && ! app()->configurationIsCached() ? 'Lancer le script de mise en ligne (deploy/mettre-a-jour.sh), qui exécute php artisan optimize.' : null);

        try {
            $started = microtime(true);
            DB::select('select 1');
            $ms = (int) round((microtime(true) - $started) * 1000);
            $size = $this->databaseSize();
            $add('Base de données', 'ok', config('database.default').' · répond en '.$ms.' ms'.($size ? ' · '.$size : ''));
        } catch (Throwable $e) {
            $add('Base de données', 'error', 'injoignable', 'Vérifier DB_HOST, DB_DATABASE, DB_USERNAME et DB_PASSWORD dans le fichier .env.');
        }

        $queue = config('queue.default');
        $pending = $this->count('jobs');
        $failed = $this->count('failed_jobs');
        // Hébergement Web (cron toutes les heures) : pas de programme permanent pour la file.
        $hourly = (int) config('marketplace.scheduler_every_minutes') > 1;
        // Sans fastcgi_finish_request, le visiteur attend la fin des envois « après la réponse ».
        $detached = function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request') || PHP_SAPI === 'cli';
        [$state, $detail, $hint] = match (true) {
            $queue === 'deferred' => $detached
                ? ['ok', 'envoyés juste après la réponse au visiteur', null]
                : ['warn', 'envoyés après la réponse, mais le visiteur attend', 'PHP ne permet pas de libérer le visiteur avant les envois ici (fastcgi_finish_request absent).'],
            $queue === 'sync' => [$production ? 'warn' : 'ok', 'envoyés pendant la réponse (sync) : le visiteur attend',
                $production ? 'Mettre QUEUE_CONNECTION=deferred dans le .env : les e-mails, WhatsApp et SMS partiront juste après la réponse.' : null],
            default => [$pending > 50 ? 'warn' : 'ok', "{$pending} en attente",
                $hourly ? 'Sur l\'hébergement Web, la file ne tourne qu\'une fois par heure : préférer QUEUE_CONNECTION=deferred.'
                    : ($pending > 50 ? 'Beaucoup de tâches en attente : vérifier que la ligne cron « schedule:run » tourne.' : null)],
        };
        $add('Envois (e-mails, WhatsApp, SMS)', $state, $detail, $hint);
        $add('Envois échoués', $failed ? 'warn' : 'ok', (string) $failed, $failed ? 'Utiliser « Renvoyer les envois échoués » après avoir corrigé la cause (serveur d\'e-mails, clés).' : null);

        $beat = Cache::get(self::HEARTBEAT);
        $every = max(1, (int) config('marketplace.scheduler_every_minutes'));
        $late = ! $beat || Carbon::parse($beat)->lt(now()->subMinutes(max(5, (int) ceil($every * 1.5))));
        $add('Tâches planifiées', $late ? ($production ? 'error' : 'warn') : 'ok',
            $beat ? 'dernier passage '.Carbon::parse($beat)->locale('fr')->diffForHumans() : 'jamais',
            $late ? ($every > 1 ? 'La tâche planifiée de l\'espace client OVHcloud (deploy/ovh/cron.php) ne tourne pas' : 'La ligne cron « schedule:run » manque ou ne tourne pas').' : réceptions automatiques et annulations des impayées bloquées.' : null);

        $link = is_link(public_path('storage')) || is_dir(public_path('storage'));
        $add('Photos publiques', $link ? 'ok' : 'error', $link ? 'dossier prêt' : 'dossier absent', $link ? null : 'Lancer php artisan storage:link, ou la page d\'installation.');

        $free = @disk_free_space(base_path());
        $total = @disk_total_space(base_path());
        if ($free && $total) {
            $ratio = $free / $total;
            $add('Espace disque', $ratio < 0.1 ? 'error' : ($ratio < 0.2 ? 'warn' : 'ok'),
                $this->bytes($free).' libres sur '.$this->bytes($total), $ratio < 0.2 ? 'Supprimer les vieilles sauvegardes ou prendre une offre plus grande.' : null);
        }

        $backups = config('marketplace.backup_dir');
        if ($backups) {
            $last = collect(glob(rtrim($backups, '/').'/*.sql.gz') ?: [])->map(fn ($f) => filemtime($f))->max();
            $old = ! $last || $last < now()->subHours(36)->timestamp;
            $add('Dernière sauvegarde', $old ? 'error' : 'ok', $last ? Carbon::createFromTimestamp($last)->locale('fr')->diffForHumans() : 'aucune',
                $old ? 'La sauvegarde de chaque nuit ne tourne pas : vérifier la ligne cron de deploy/sauvegarder.sh.' : null);
        }

        return Inertia::render('Admin/Settings/Server', [
            'checks' => $checks,
            'failedJobs' => $failed ? DB::table('failed_jobs')->latest('failed_at')->take(10)->get(['id', 'queue', 'failed_at', 'exception'])
                ->map(fn ($j) => ['id' => $j->id, 'at' => Carbon::parse($j->failed_at)->toIso8601String(), 'error' => mb_strimwidth(strtok((string) $j->exception, "\n"), 0, 200, '…')]) : [],
        ]);
    }

    public function restartWorkers(Request $request): RedirectResponse
    {
        Artisan::call('queue:restart');
        SettingChange::create(['user_id' => $request->user()->id, 'summary' => 'Site · Tâches d\'arrière-plan relancées', 'ip' => $request->ip()]);

        return back()->with('success', 'Les tâches d\'arrière-plan redémarrent : elles relisent les réglages.');
    }

    public function retryFailed(Request $request): RedirectResponse
    {
        $count = $this->count('failed_jobs');
        Artisan::call('queue:retry', ['id' => ['all']]);
        SettingChange::create(['user_id' => $request->user()->id, 'summary' => "Site · {$count} envoi(s) échoué(s) relancé(s)", 'ip' => $request->ip()]);

        return back()->with('success', "{$count} envoi(s) remis dans la file d'attente.");
    }

    private function count(string $table): int
    {
        try {
            return DB::table($table)->count();
        } catch (Throwable) {
            return 0;
        }
    }

    private function databaseSize(): ?string
    {
        try {
            if (DB::getDriverName() !== 'mysql' && DB::getDriverName() !== 'mariadb') {
                return null;
            }
            $bytes = DB::selectOne('select sum(data_length + index_length) as size from information_schema.tables where table_schema = ?', [DB::getDatabaseName()])->size;

            return $this->bytes((float) $bytes);
        } catch (Throwable) {
            return null;
        }
    }

    private function bytes(float $bytes): string
    {
        foreach (['o', 'Ko', 'Mo', 'Go', 'To'] as $unit) {
            if ($bytes < 1024 || $unit === 'To') {
                return number_format($bytes, $unit === 'o' ? 0 : 1, ',', ' ').' '.$unit;
            }
            $bytes /= 1024;
        }

        return '';
    }
}
