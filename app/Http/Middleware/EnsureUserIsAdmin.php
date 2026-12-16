<?php

namespace App\Http\Middleware;

use App\Support\SecurityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/*
 * =======================================================================
 * OWASP A01:2025 – Bojāta piekļuves kontrole
 * -----------------------------------------------------------------------
 * Starpprogrammatūra (middleware) 'admin'. Aizsargā visus /admin/...
 * maršrutus (sk. routes/web.php). Ja lietotājs nav administrators,
 * pieprasījums tiek pārtraukts ar 403 un mēģinājums tiek ierakstīts
 * drošības žurnālā (A09).
 * =======================================================================
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isAdmin()) {
            SecurityLog::warning('Mēģinājums piekļūt administratora sadaļai bez tiesībām', [
                'url' => $request->path(),
            ]);

            abort(403);
        }

        return $next($request);
    }
}
