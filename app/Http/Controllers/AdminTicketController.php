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
 * Administratora sadaļa: visi pieteikumi un statusa maiņa.
 *
 * OWASP A01:2025 – maršruti aizsargāti ar middleware 'auth' + 'admin'
 * (App\Http\Middleware\EnsureUserIsAdmin), statusa maiņa papildus ar
 * TicketPolicy::updateStatus (aizsardzība vairākos slāņos).
 */
class AdminTicketController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('statuss');

        $tickets = Ticket::with('user')
            // Filtra vērtību pārbaudām pret balto sarakstu, pirms lietojam vaicājumā.
            ->when(array_key_exists((string) $status, Ticket::STATUSES), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.tickets', compact('tickets', 'status'));
    }

    public function updateStatus(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('updateStatus', $ticket);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Ticket::STATUSES))],
        ]);

        $old = $ticket->status;
        $ticket->status = $data['status'];  // status nav $fillable – iestatām apzināti
        $ticket->save();

        SecurityLog::info('Administrators mainīja pieteikuma statusu', [
            'ticket_id' => $ticket->id,
            'from' => $old,
            'to' => $ticket->status,
        ]);

        return back()->with('success', "Pieteikuma #{$ticket->id} statuss nomainīts.");
    }
}
