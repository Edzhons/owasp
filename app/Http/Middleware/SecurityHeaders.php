<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/*
 * =======================================================================
 * OWASP A02:2025 – Drošības nepareiza konfigurācija
 * OWASP A05:2025 – Injekcija (XSS papildu aizsardzība ar CSP)
 * -----------------------------------------------------------------------
 * Pievieno drošības HTTP galvenes KATRAI atbildei (reģistrēts globāli
 * failā bootstrap/app.php).
 *
 *  - Content-Security-Policy: pārlūks izpilda skriptus/stilus TIKAI no
 *    mūsu servera. Lietotnē nav neviena iebūvēta <script> vai style="",
 *    tāpēc pat ja uzbrucējam izdotos ievietot HTML, tas netiktu izpildīts.
 *  - X-Frame-Options / frame-ancestors: lapu nevar ielikt <iframe>
 *    (aizsardzība pret clickjacking).
 *  - X-Content-Type-Options: aizliedz pārlūkam "minēt" faila tipu.
 *  - Referrer-Policy: neatklāj pilnu URL citām vietnēm.
 *  - Permissions-Policy: atslēdz kameru, mikrofonu, ģeolokāciju.
 *  - Strict-Transport-Security: tikai ja savienojums ir HTTPS.
 *  - Noņem X-Powered-By, lai neatklātu PHP versiju.
 * =======================================================================
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self'",
            "style-src 'self'",
            "img-src 'self' data:",
            "font-src 'self'",
            "connect-src 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "object-src 'none'",
        ]));
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $response->headers->remove('X-Powered-By');
        header_remove('X-Powered-By');

        return $response;
    }
}
