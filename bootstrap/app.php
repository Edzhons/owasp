<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Support\SecurityLog;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // OWASP A02:2025 – drošības galvenes katrai atbildei (arī kļūdu lapām).
        $middleware->append(SecurityHeaders::class);

        // OWASP A01:2025 – 'admin' middleware administratora maršrutiem.
        $middleware->alias(['admin' => EnsureUserIsAdmin::class]);

        // Kur sūtīt jau pieteikušos lietotāju, ja viņš atver /pieteikties vai /registreties.
        $middleware->redirectUsersTo(fn () => route('tickets.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        /*
         * ===================================================================
         * OWASP A10:2025 – Izņēmuma situāciju nepareiza apstrāde
         * OWASP A09:2025 – Drošības žurnalēšanas un brīdināšanas kļūmes
         * -------------------------------------------------------------------
         *  - Kad APP_DEBUG=false, lietotājs NEKAD neredz steka izsekojumu,
         *    SQL vaicājumus vai failu ceļus – tikai mūsu pašu kļūdu lapas
         *    resources/views/errors/{403,404,419,429,500,503}.blade.php.
         *  - Visas neparedzētās kļūdas (500) Laravel automātiski ieraksta
         *    storage/logs/laravel.log ar pilnu informāciju izstrādātājam.
         *  - Piekļuves liegumi (403 no politikām) un limitu pārsniegšana
         *    (429) papildus tiek ierakstīti drošības žurnālā.
         *  - Paroles lauki nekad netiek saglabāti sesijā pēc validācijas
         *    kļūdas (Laravel $dontFlash: password, password_confirmation,
         *    current_password).
         * ===================================================================
         */
        // Gate::authorize()/Policy atteikumu Laravel pārvērš par AccessDeniedHttpException (403).
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            SecurityLog::warning('Piekļuve liegta (politika)', ['url' => $request->path()]);

            return null; // turpinām ar standarta 403 lapu
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            SecurityLog::warning('Pārsniegts pieprasījumu limits', ['url' => $request->path()]);

            return null; // turpinām ar standarta 429 lapu
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
