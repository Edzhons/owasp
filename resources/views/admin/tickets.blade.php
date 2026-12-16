@extends('layouts.app')

@section('title', 'Visi pieteikumi')

@section('content')
<div class="page-head">
    <h1>Visi pieteikumi</h1>
    <form method="GET" action="{{ route('admin.tickets.index') }}" class="inline-form">
        <select name="statuss">
            <option value="">Visi statusi</option>
            @foreach (\App\Models\Ticket::STATUSES as $value => $label)
                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">Filtrēt</button>
    </form>
</div>

<p class="muted">Šī sadaļa pieejama tikai administratoram (middleware <code>admin</code>).</p>

@if ($tickets->isEmpty())
    <div class="card"><p>Pieteikumu nav.</p></div>
@else
    <table class="table">
        <thead>
            <tr>
                <th>Nr.</th>
                <th>Lietotājs</th>
                <th>Temats</th>
                <th>Prioritāte</th>
                <th>Statuss</th>
                <th>Iesniegts</th>
                <th>Mainīt statusu</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($tickets as $ticket)
            <tr>
                <td>#{{ $ticket->id }}</td>
                <td>{{ $ticket->user->username }}</td>
                <td><a href="{{ route('tickets.show', $ticket) }}">{{ $ticket->subject }}</a></td>
                <td><span class="badge prio-{{ $ticket->priority }}">{{ $ticket->priorityLabel() }}</span></td>
                <td><span class="badge status-{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span></td>
                <td>{{ $ticket->created_at->format('d.m.Y H:i') }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.tickets.status', $ticket) }}" class="inline-form">
                        @csrf
                        @method('PATCH')
                        <select name="status">
                            @foreach (\App\Models\Ticket::STATUSES as $value => $label)
                                <option value="{{ $value }}" @selected($ticket->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-small">OK</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>

    @include('partials.pagination', ['paginator' => $tickets])
@endif
@endsection
