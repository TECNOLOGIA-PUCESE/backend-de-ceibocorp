<?php

namespace App\Providers;

use App\Mail\Transport\MailjetTransport;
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
        Mail::extend('mailjet', function () {
            return new MailjetTransport(
                (string) config('services.mailjet.key'),
                (string) config('services.mailjet.secret'),
            );
        });
    }
}
