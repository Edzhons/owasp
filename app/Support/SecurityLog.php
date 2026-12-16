<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

/*
 * =======================================================================
 * OWASP A09:2025 – Drošības žurnalēšanas un brīdināšanas kļūmes
 * -----------------------------------------------------------------------
 * Viena vieta, caur kuru tiek ierakstīti VISI drošības notikumi
 * (pieteikšanās, neveiksmīga pieteikšanās, bloķēšana, paroles maiņa,
 * konta dzēšana, piekļuves liegumi, administratora darbības).
 *
 *  - Ieraksti nonāk atsevišķā failā storage/logs/security-YYYY-MM-DD.log
 *    (kanāls 'security' failā config/logging.php), glabājas 90 dienas.
 *  - Katram ierakstam automātiski pievieno: lietotāja ID, IP adresi,
 *    pārlūku (user agent) un laiku.
 *  - Paroles, sesiju ID un citi noslēpumi žurnālā NETIEK rakstīti.
 *  - Brīdināšana: nopietniem notikumiem (piem., konta bloķēšana pēc
 *    daudziem neveiksmīgiem mēģinājumiem) izmanto līmeni 'alert'.
 *    Ražošanā šo līmeni var pāradresēt uz e-pastu/Slack (LOG_SECURITY_ALERT).
 * =======================================================================
 */
class SecurityLog
{
    public static function info(string $message, array $context = []): void
    {
        Log::channel('security')->info($message, self::withRequestContext($context));
    }

    public static function warning(string $message, array $context = []): void
    {
        Log::channel('security')->warning($message, self::withRequestContext($context));
    }

    public static function alert(string $message, array $context = []): void
    {
        Log::channel('security')->alert($message, self::withRequestContext($context));
    }

    private static function withRequestContext(array $context): array
    {
        $request = request();

        return array_merge([
            'user_id' => $request->user()?->id,
            'ip' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 200),
        ], $context);
    }
}
