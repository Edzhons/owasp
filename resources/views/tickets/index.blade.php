@extends('layouts.app')

@section('title', 'Mani pieteikumi')

@section('content')
<div class="page-head">
    <h1>Mani pieteikumi</h1>
    <a href="{{ route('tickets.create') }}" class="btn">+ Jauns pieteikums</a>
</div>

@if ($tickets->isEmpty())
    <div class="card">
        <p>Jums vēl nav neviena pieteikuma. <a href="{{ route('tickets.create') }}">Iesniegt pirmo pieteikumu</a>.</p>
    </div>
@else
    <table class="table">
        <thead>
            <tr>
                <th>Nr.</th>
                <th>Temats</th>
                <th>Kategorija</th>
                <th>Prioritāte</th>
                <th>Statuss</th>
                <th>Iesniegts</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($tickets as $ticket)
            <tr>
                <td>#{{ $ticket->id }}</td>
                {{-- {{ }} automātiski aizstāj <, >, &, " ar HTML entītijām (OWASP A05 – XSS). --}}
                <td><a href="{{ route('tickets.show', $ticket) }}">{{ $ticket->subject }}</a></td>
                <td>{{ $ticket->categoryLabel() }}</td>
                <td><span class="badge prio-{{ $ticket->priority }}">{{ $ticket->priorityLabel() }}</span></td>
                <td><span class="badge status-{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span></td>
                <td>{{ $ticket->created_at->format('d.m.Y H:i') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    @include('partials.pagination', ['paginator' => $tickets])
@endif
@endsection
