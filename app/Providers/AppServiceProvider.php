<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\NotPwnedVerifier;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Paroļu noplūdes pārbaudei (HaveIBeenPwned) gaidām max 5 sekundes, nevis 30.
        $this->app->singleton(UncompromisedVerifier::class, fn ($app) => new NotPwnedVerifier($app[HttpFactory::class], 5));
    }

    public function boot(): void
    {
        /*
         * ===================================================================
         * OWASP A07:2025 – Autentifikācijas kļūmes
         * -------------------------------------------------------------------
         * Paroles politika, ko izmanto reģistrācijā un paroles maiņā
         * (Password::defaults()):
         *  - vismaz 10 simboli, lielie + mazie burti, cipari, simboli;
         *  - uncompromised(): parole tiek pārbaudīta HaveIBeenPwned datubāzē
         *    ar k-anonimitāti (uz serveri sūta tikai pirmos 5 SHA-1 jaucējvērtības
         *    simbolus, nevis paroli). Ja parole ir noplūdusi – to noraida.
         * ===================================================================
         */
        Password::defaults(fn () => Password::min(10)
            ->letters()
            ->mixedCase()
            ->numbers()
            ->symbols()
            ->uncompromised());

        /*
         * ===================================================================
         * OWASP A06:2025 – Nedroša arhitektūra (dizains)
         * OWASP A07:2025 – Autentifikācijas kļūmes
         * -------------------------------------------------------------------
         * Pieprasījumu skaita ierobežotāji (rate limiting), piesaistīti
         * maršrutiem routes/web.php ar ->middleware('throttle:...').
         *  - 'auth':    max 10 POST pieprasījumi minūtē no vienas IP
         *               (pieteikšanās/reģistrācija) – apgrūtina automatizētus
         *               uzbrukumus un masveida kontu veidošanu.
         *  - 'tickets': max 3 jauni pieteikumi minūtē un 20 dienā vienam
         *               lietotājam – aizsardzība pret surogātpastu/DoS.
         * Pārsniedzot limitu, lietotājs saņem lapu 429.
         * ===================================================================
         */
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('tickets', fn (Request $request) => [
            Limit::perMinute(3)->by('m'.$request->user()->id),
            Limit::perDay(20)->by('d'.$request->user()->id),
        ]);

        /*
         * OWASP A04:2025 – ražošanas vidē visas saites ģenerē ar https://
         * (lokāli izstrādē paliek http, jo `php artisan serve` neatbalsta TLS).
         */
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
