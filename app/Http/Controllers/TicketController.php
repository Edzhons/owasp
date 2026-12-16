<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Support\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * "Mani pieteikumi" un "Jauns pieteikums".
 * Visi maršruti aizsargāti ar 'auth' middleware (routes/web.php).
 */
class TicketController extends Controller
{
    /*
     * =======================================================================
     * OWASP A01:2025 – Bojāta piekļuves kontrole
     * -----------------------------------------------------------------------
     * Saraksts tiek atlasīts caur attiecību $request->user()->tickets(),
     * t.i. SQL vaicājumā VIENMĒR ir "WHERE user_id = <mans ID>".
     * Citu lietotāju pieteikumi šeit nekad netiek ielādēti.
     * =======================================================================
     */
    public function index(Request $request): View
    {
        $tickets = $request->user()->tickets()->latest()->paginate(10);

        return view('tickets.index', compact('tickets'));
    }

    public function create(Request $request): View
    {
        return view('tickets.create', [
            'defaultEmail' => $request->user()->email,
        ]);
    }

    /*
     * =======================================================================
     * OWASP A05:2025 – Injekcija
     * OWASP A06:2025 – Nedroša arhitektūra (dizains)
     * OWASP A08:2025 – Programmatūras vai datu integritātes kļūmes
     * -----------------------------------------------------------------------
     *  - Stingra servera puses validācija (balto sarakstu pieeja):
     *    prioritāte/kategorija tikai no Ticket::PRIORITIES/CATEGORIES,
     *    tālrunis tikai pēc regulārās izteiksmes, garumu ierobežojumi.
     *  - Saglabā ar Eloquent (PDO sagatavotie vaicājumi ar parametriem) –
     *    SQL injekcija nav iespējama, jo dati netiek ielīmēti SQL tekstā.
     *  - Īpašnieks tiek piesaistīts caur $request->user()->tickets()->create(),
     *    nevis no formas lauka – lietotājs nevar izveidot pieteikumu cita vārdā.
     *  - Maršrutam ir 'throttle:tickets' (3/min, 20/dienā) – aizsardzība
     *    pret surogātpastu.
     * =======================================================================
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 ]{8,20}$/'],
            'subject' => ['required', 'string', 'min:3', 'max:120'],
            'category' => ['required', Rule::in(array_keys(Ticket::CATEGORIES))],
            'priority' => ['required', Rule::in(array_keys(Ticket::PRIORITIES))],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $ticket = $request->user()->tickets()->create($data);

        SecurityLog::info('Izveidots pieteikums', ['ticket_id' => $ticket->id]);

        return redirect()->route('tickets.show', $ticket)->with('success', 'Pieteikums iesniegts.');
    }

    /*
     * =======================================================================
     * OWASP A01:2025 – Bojāta piekļuves kontrole (IDOR)
     * -----------------------------------------------------------------------
     * Gate::authorize() izsauc TicketPolicy::view(). Ja pieteikums nepieder
     * lietotājam (un viņš nav administrators) -> 403 Forbidden.
     * Mēģinājums tiek ierakstīts drošības žurnālā (bootstrap/app.php).
     * =======================================================================
     */
    public function show(Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);

        return view('tickets.show', compact('ticket'));
    }
}
