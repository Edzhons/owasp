<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Reģistrācija, pieteikšanās un iziešana.
 */
class AuthController extends Controller
{
    /** Cik neveiksmīgi mēģinājumi atļauti vienam lietotājvārdam no vienas IP. */
    private const MAX_LOGIN_ATTEMPTS = 5;

    /** Uz cik sekundēm bloķē pēc limita pārsniegšanas. */
    private const LOCKOUT_SECONDS = 60;

    public function showRegister(): View
    {
        return view('auth.register');
    }

    /*
     * =======================================================================
     * OWASP A07:2025 – Autentifikācijas kļūmes
     * OWASP A05:2025 – Injekcija (ievades validācija)
     * -----------------------------------------------------------------------
     * Reģistrācija:
     *  - lietotājvārdam atļauti tikai burti, cipari, - un _ (alpha_dash);
     *  - parolei piemēro stingro politiku Password::defaults()
     *    (definēta AppServiceProvider::boot) + jāievada divreiz (confirmed);
     *  - parole tiek saglabāta kā bcrypt jaucējvērtība (User::casts 'hashed');
     *  - pēc reģistrācijas sesijas ID tiek atjaunots (session fixation).
     * =======================================================================
     */
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:30', 'alpha_dash:ascii', 'unique:users,username'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'max:128', 'confirmed', Password::defaults()],
        ]);

        // $data satur TIKAI validētos laukus, tāpēc is_admin u.c. nevar "iezagties".
        $user = User::create($data);

        Auth::login($user);
        $request->session()->regenerate();

        SecurityLog::info('Reģistrēts jauns lietotājs', ['username' => $user->username]);

        return redirect()->route('tickets.index')->with('success', 'Konts izveidots. Laipni lūgti!');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    /*
     * =======================================================================
     * OWASP A07:2025 – Autentifikācijas kļūmes
     * OWASP A09:2025 – Drošības žurnalēšanas un brīdināšanas kļūmes
     * -----------------------------------------------------------------------
     * Pieteikšanās:
     *  1) Brute-force aizsardzība: pēc 5 nepareiziem mēģinājumiem konkrētam
     *     lietotājvārdam no vienas IP – bloķēšana uz 60 s (RateLimiter).
     *     Papildus maršrutam ir 'throttle:auth' (10 pieprasījumi/min no IP).
     *  2) Vienāds kļūdas paziņojums gan nepareizam lietotājvārdam, gan
     *     nepareizai parolei – uzbrucējs nevar uzzināt, kuri konti eksistē.
     *  3) Auth::attempt() salīdzina paroles jaucējvērtību laikā nemainīgā
     *     veidā (password_verify), atklāts teksts netiek salīdzināts.
     *  4) Pēc veiksmīgas pieteikšanās session()->regenerate() – novērš
     *     sesijas fiksācijas (session fixation) uzbrukumu.
     *  5) Katrs mēģinājums (veiksmīgs/neveiksmīgs/bloķēts) tiek ierakstīts
     *     drošības žurnālā; bloķēšana – ar līmeni ALERT.
     * =======================================================================
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'max:128'],
        ]);

        $throttleKey = Str::lower($credentials['username']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            SecurityLog::alert('Pieteikšanās bloķēta pēc pārāk daudziem mēģinājumiem', [
                'username' => $credentials['username'],
            ]);

            throw ValidationException::withMessages([
                'username' => "Pārāk daudz neveiksmīgu mēģinājumu. Mēģiniet vēlreiz pēc {$seconds} sekundēm.",
            ]);
        }

        if (! Auth::attempt($credentials)) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);

            SecurityLog::warning('Neveiksmīga pieteikšanās', ['username' => $credentials['username']]);

            throw ValidationException::withMessages([
                'username' => 'Nepareizs lietotājvārds vai parole.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        SecurityLog::info('Veiksmīga pieteikšanās', ['username' => $credentials['username']]);

        return redirect()->intended(route('tickets.index'));
    }

    /*
     * OWASP A07:2025 – iziešana: sesija tiek pilnībā iznīcināta un CSRF
     * marķieris atjaunots, lai veco sesiju nevarētu izmantot atkārtoti.
     */
    public function logout(Request $request): RedirectResponse
    {
        SecurityLog::info('Lietotājs izgāja no sistēmas');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Jūs esat izgājis no sistēmas.');
    }
}
