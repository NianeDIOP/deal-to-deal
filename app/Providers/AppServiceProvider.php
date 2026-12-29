<?php

namespace App\Providers;

use App\Support\LocalMailbox;
use App\Support\SiteSettings;
use Illuminate\Support\Facades\URL;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Réglages du super administrateur (nom du site, règles, serveur d'e-mails).
        SiteSettings::apply();

        // En ligne, toutes les adresses du site sont en https (derrière Cloudflare).
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Pour essayer un vrai serveur d'envoi sans écrire aux clients : tout part vers cette adresse.
        if ($address = config('marketplace.mail_always_to')) {
            Mail::alwaysTo($address);
        }
        if (LocalMailbox::enabled()) {
            Event::listen(MessageSent::class, fn (MessageSent $event) => LocalMailbox::store($event));
        }
    }
}
