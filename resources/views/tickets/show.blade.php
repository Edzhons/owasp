@extends('layouts.app')

@section('title', 'Pieteikums #'.$ticket->id)

@section('content')
<p><a href="{{ auth()->user()->isAdmin() ? route('admin.tickets.index') : route('tickets.index') }}">&larr; Atpakaļ uz sarakstu</a></p>

<div class="card">
    <div class="page-head">
        <h1>#{{ $ticket->id }} · {{ $ticket->subject }}</h1>
        <span class="badge status-{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span>
    </div>

    <dl class="details">
        <dt>Iesniedzējs</dt>      <dd>{{ $ticket->user->username }}</dd>
        <dt>Kontakta e-pasts</dt> <dd>{{ $ticket->email }}</dd>
        {{-- Tālrunis DB ir šifrēts; šeit Laravel to automātiski atšifrē (OWASP A04). --}}
        <dt>Tālrunis</dt>         <dd>{{ $ticket->phone }}</dd>
        <dt>Kategorija</dt>       <dd>{{ $ticket->categoryLabel() }}</dd>
        <dt>Prioritāte</dt>       <dd><span class="badge prio-{{ $ticket->priority }}">{{ $ticket->priorityLabel() }}</span></dd>
        <dt>Iesniegts</dt>        <dd>{{ $ticket->created_at->format('d.m.Y H:i') }}</dd>
        <dt>Atjaunināts</dt>      <dd>{{ $ticket->updated_at->format('d.m.Y H:i') }}</dd>
    </dl>

    <h2>Ziņojums</h2>
    {{-- OWASP A05: {{ }} izvada tekstu drošā veidā. Rindu pārnesumus saglabā CSS (white-space: pre-wrap), nevis {!! !!}. --}}
    <div class="message">{{ $ticket->message }}</div>
</div>

@can('updateStatus', $ticket)
    <div class="card">
        <h2>Mainīt statusu (administrators)</h2>
        <form method="POST" action="{{ route('admin.tickets.status', $ticket) }}" class="inline-form">
            @csrf
            @method('PATCH')
            <select name="status">
                @foreach (\App\Models\Ticket::STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected($ticket->status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn">Saglabāt</button>
        </form>
        @error('status') <p class="error">{{ $message }}</p> @enderror
    </div>
@endcan
@endsection
