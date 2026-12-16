<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

/*
 * =======================================================================
 * OWASP A01:2025 – Bojāta piekļuves kontrole (IDOR novēršana)
 * -----------------------------------------------------------------------
 * Laravel politika (Policy) – nosaka, KURŠ drīkst ko darīt ar pieteikumu.
 * Laravel to atrod automātiski pēc nosaukuma (Ticket -> TicketPolicy).
 * Izsauc kontrolieros ar Gate::authorize('view', $ticket).
 *
 * Princips "aizliegts pēc noklusējuma": ja metode atgriež false (vai
 * metodes nav vispār), Laravel atgriež 403 Forbidden.
 *
 * Piemērs: lietotājs A atver /pieteikumi/7, bet pieteikums #7 pieder
 * lietotājam B  ->  view() atgriež false  ->  403 + ieraksts drošības žurnālā.
 * =======================================================================
 */
class TicketPolicy
{
    /** Apskatīt drīkst tikai pieteikuma īpašnieks vai administrators. */
    public function view(User $user, Ticket $ticket): bool
    {
        return $user->id === $ticket->user_id || $user->isAdmin();
    }

    /** Mainīt statusu drīkst tikai administrators. */
    public function updateStatus(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }
}
