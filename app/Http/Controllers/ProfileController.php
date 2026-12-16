<?php

namespace App\Http\Controllers;

use App\Support\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Profils: lietotājvārda maiņa, paroles maiņa, konta dzēšana.
 * Visi maršruti aizsargāti ar 'auth' middleware (routes/web.php).
 */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('profile.show', ['user' => $request->user()]);
    }

    /*
     * OWASP A01:2025 – lietotājs vienmēr maina TIKAI savu kontu:
     * tiek izmantots $request->user() (no sesijas), nevis ID no URL vai formas.
     */
    public function updateUsername(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validateWithBag('username', [
            'username' => ['required', 'string', 'min:3', 'max:30', 'alpha_dash:ascii',
                Rule::unique('users', 'username')->ignore($user->id)],
        ]);

        $old = $user->username;
        $user->update($data);

        SecurityLog::info('Lietotājvārds nomainīts', ['from' => $old, 'to' => $user->username]);

        return back()->with('success', 'Lietotājvārds nomainīts.');
    }

    /*
     * =======================================================================
     * OWASP A07:2025 – Autentifikācijas kļūmes
     * -----------------------------------------------------------------------
     * Paroles maiņa:
     *  - jāievada PAŠREIZĒJĀ parole (current_password) – ja kāds atrod
     *    atstātu atvērtu sesiju, viņš nevar nomainīt paroli;
     *  - jaunajai parolei tā pati stingrā politika kā reģistrācijā;
     *  - pēc maiņas tiek izdzēstas VISAS citas šī lietotāja sesijas
     *    (citās ierīcēs/pārlūkos), un pašreizējā sesija tiek atjaunota.
     * =======================================================================
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'max:128', 'confirmed', Password::defaults()],
        ]);

        $user->update(['password' => $data['password']]);

        // Izraksta lietotāju no visām citām ierīcēm (sesijas glabājas DB tabulā 'sessions').
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        $request->session()->regenerate();

        SecurityLog::info('Parole nomainīta, citas sesijas pārtrauktas');

        return back()->with('success', 'Parole nomainīta. Citās ierīcēs jums būs jāpiesakās no jauna.');
    }

    /*
     * =======================================================================
     * OWASP A07:2025 – Autentifikācijas kļūmes
     * OWASP A10:2025 – Izņēmuma situāciju nepareiza apstrāde
     * -----------------------------------------------------------------------
     * Konta dzēšana:
     *  - jāapstiprina ar paroli (current_password);
     *  - dzēšana notiek DB transakcijā – ja kaut kas noiet greizi, netiek
     *    izdzēsta tikai daļa datu ("viss vai nekas"); pieteikumi dzēšas
     *    kaskādē (foreign key cascadeOnDelete);
     *  - pēc tam sesija tiek iznīcināta.
     * =======================================================================
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('delete', [
            'current_password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        SecurityLog::info('Konts tiek dzēsts', ['username' => $user->username]);

        // Vispirms izrakstām lietotāju. (Ja dzēstu pirms tam, Auth::logout()
        // mēģinātu saglabāt "remember me" marķieri un konts tiktu izveidots no jauna.)
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        DB::transaction(function () use ($user) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });

        return redirect()->route('home')->with('success', 'Jūsu konts un visi pieteikumi ir dzēsti.');
    }
}
