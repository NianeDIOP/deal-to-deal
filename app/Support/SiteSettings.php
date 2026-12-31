<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Paramètres généraux du site, réglés par le super administrateur :
 * identité et contact, ouverture du site, règles de fonctionnement, envoi des e-mails.
 * Sans réglage enregistré, chaque valeur reprend celle du fichier .env (config).
 */
class SiteSettings
{
    /** Règles de fonctionnement : clé → [libellé, minimum, maximum, clé de config]. */
    public const RULES = [
        'dispute_window_hours' => ['Délai pour signaler un problème après la livraison (heures)', 12, 168, 'marketplace.dispute_window_hours'],
        'dispute_deadline_hours' => ['Délai pour trancher une réclamation (heures)', 24, 240, 'marketplace.dispute_deadline_hours'],
        'unpaid_cancel_hours' => ['Annulation d\'une commande en ligne impayée (heures)', 1, 72, 'marketplace.unpaid_cancel_hours'],
    ];

    /** Serveur d'envoi des e-mails : clé → [libellé, secret]. */
    public const MAIL = [
        'host' => ['Serveur SMTP', false],
        'port' => ['Port', false],
        'encryption' => ['Chiffrement', false],
        'username' => ['Identifiant', false],
        'password' => ['Mot de passe SMTP', true],
        'from_address' => ['Adresse d\'expédition', false],
        'from_name' => ['Nom de l\'expéditeur', false],
    ];

    public static function name(): string
    {
        return Setting::value('site.name') ?: (string) config('app.name', 'DEAL TO DEAL');
    }

    /** Coordonnées affichées au public (pied de page, page de maintenance). */
    public static function contact(): array
    {
        return [
            'email' => Setting::value('site.contact_email'),
            'phone' => Setting::value('site.contact_phone'),
            'whatsapp' => Setting::value('site.contact_whatsapp'),
            'address' => Setting::value('site.address'),
            'hours' => Setting::value('site.hours'),
        ];
    }

    /** Société qui exploite le site, affichée en bas de page (mentions légales). */
    public const COMPANY = ['legal_name' => 'Raison sociale', 'ninea' => 'NINEA', 'rccm' => 'RCCM'];

    /** Réseaux sociaux de la marque, en icônes en bas de page. */
    public const SOCIAL = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'x' => 'X (Twitter)'];

    public static function company(): array
    {
        return collect(self::COMPANY)->mapWithKeys(fn ($l, $key) => [$key => Setting::value("site.company.{$key}")])->all();
    }

    public static function social(): array
    {
        return collect(self::SOCIAL)->mapWithKeys(fn ($l, $key) => [$key => Setting::value("site.social.{$key}")])->all();
    }

    /** Clés « Connexion avec Google » (console Google Cloud), le secret chiffré. */
    public static function google(string $key): ?string
    {
        $value = Setting::value("google.{$key}");
        if ($value === null || $value === '') {
            return null;
        }
        if ($key === 'client_secret') {
            try {
                return Crypt::decryptString($value);
            } catch (Throwable) {
                return null;
            }
        }

        return $value;
    }

    /** Bouton « Continuer avec Google » : clés enregistrées et fonctionnalité ouverte. */
    public static function googleReady(): bool
    {
        return Features::on('login_google') && self::google('client_id') && self::google('client_secret');
    }

    public static function googleRedirect(): string
    {
        return rtrim((string) config('app.url'), '/').'/connexion/google/retour';
    }

    public static function signupOpen(string $role): bool
    {
        return Setting::value("site.signup.{$role}", '1') === '1';
    }

    public static function maintenance(): bool
    {
        return Setting::value('site.maintenance') === '1';
    }

    public static function maintenanceMessage(): string
    {
        return Setting::value('site.maintenance_message')
            ?: 'Le site est en cours de mise à jour. Revenez dans quelques instants.';
    }

    public static function rule(string $key): int
    {
        [, , , $config] = self::RULES[$key];

        return (int) (Setting::value("rules.{$key}") ?? config($config));
    }

    public static function mailCustom(): bool
    {
        return Setting::value('mail.custom') === '1';
    }

    public static function mail(string $key): ?string
    {
        $value = Setting::value("mail.{$key}");
        if ($value === null || $value === '') {
            return null;
        }
        if (self::MAIL[$key][1]) {
            try {
                return Crypt::decryptString($value);
            } catch (Throwable) {
                return null; // clé de l'application changée : le mot de passe est à ressaisir
            }
        }

        return $value;
    }

    /** Quatre derniers caractères d'un secret enregistré, pour le reconnaître sans l'afficher. */
    public static function mailHint(string $key): ?string
    {
        $value = self::mail($key);

        return $value === null ? null : '••••'.mb_substr($value, -4);
    }

    /**
     * Applique les réglages enregistrés à la configuration de Laravel.
     * Appelé au démarrage de chaque requête et de chaque tâche d'arrière-plan.
     */
    public static function apply(): void
    {
        try {
            $values = Setting::values();
        } catch (Throwable) {
            return; // base pas encore prête (installation, composer install)
        }
        if ($values === []) {
            return;
        }

        if (! empty($values['site.name'])) {
            config(['app.name' => $values['site.name'], 'mail.from.name' => $values['site.name']]);
        }
        foreach (self::RULES as $key => [, , , $config]) {
            if (isset($values["rules.{$key}"]) && $values["rules.{$key}"] !== '') {
                config([$config => (int) $values["rules.{$key}"]]);
            }
        }

        if (self::mailCustom() && self::mail('host')) {
            $encryption = self::mail('encryption');
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
                'mail.mailers.smtp.host' => self::mail('host'),
                'mail.mailers.smtp.port' => (int) (self::mail('port') ?: 587),
                'mail.mailers.smtp.username' => self::mail('username'),
                'mail.mailers.smtp.password' => self::mail('password'),
                'mail.from.address' => self::mail('from_address') ?: config('mail.from.address'),
                'mail.from.name' => self::mail('from_name') ?: config('mail.from.name'),
            ]);
        }
    }
}
