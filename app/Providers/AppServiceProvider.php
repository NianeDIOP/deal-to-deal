<?php

namespace App\Providers;

use App\Support\LocalMailbox;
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
        // Pour essayer un vrai serveur d'envoi sans écrire aux clients : tout part vers cette adresse.
        if ($address = config('marketplace.mail_always_to')) {
            Mail::alwaysTo($address);
        }
        if (LocalMailbox::enabled()) {
            Event::listen(MessageSent::class, fn (MessageSent $event) => LocalMailbox::store($event));
        }
    }
}
