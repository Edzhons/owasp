@extends('layouts.app')

@section('title', 'Profils')

@section('content')
<h1>Profils</h1>
<p class="muted">Lietotājvārds: <strong>{{ $user->username }}</strong> · E-pasts: {{ $user->email }} · Reģistrēts: {{ $user->created_at->format('d.m.Y') }}</p>

<div class="grid-2">
    {{-- Lietotājvārda maiņa --}}
    <section class="card">
        <h2>Mainīt lietotājvārdu</h2>
        <form method="POST" action="{{ route('profile.username') }}">
            @csrf
            @method('PUT')

            <label for="username">Jaunais lietotājvārds</label>
            <input id="username" name="username" type="text" value="{{ old('username', $user->username) }}" maxlength="30" required>
            @error('username', 'username') <p class="error">{{ $message }}</p> @enderror

            <button type="submit" class="btn">Saglabāt</button>
        </form>
    </section>

    {{-- Paroles maiņa (OWASP A07: jāievada pašreizējā parole) --}}
    <section class="card">
        <h2>Mainīt paroli</h2>
        <form method="POST" action="{{ route('profile.password') }}">
            @csrf
            @method('PUT')

            <label for="current_password">Pašreizējā parole</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
            @error('current_password', 'password') <p class="error">{{ $message }}</p> @enderror

            <label for="password">Jaunā parole</label>
            <input id="password" name="password" type="password" maxlength="128" required autocomplete="new-password">
            <small>Vismaz 10 simboli, lielie un mazie burti, cipars un simbols.</small>
            @error('password', 'password') <p class="error">{{ $message }}</p> @enderror

            <label for="password_confirmation">Jaunā parole vēlreiz</label>
            <input id="password_confirmation" name="password_confirmation" type="password" maxlength="128" required autocomplete="new-password">

            <button type="submit" class="btn">Mainīt paroli</button>
        </form>
    </section>
</div>

{{-- Konta dzēšana (OWASP A07: jāapstiprina ar paroli) --}}
<section class="card danger-zone">
    <h2>Dzēst kontu</h2>
    <p>Konts un <strong>visi jūsu pieteikumi</strong> tiks neatgriezeniski dzēsti. Lai apstiprinātu, ievadiet savu paroli.</p>
    <form method="POST" action="{{ route('profile.destroy') }}">
        @csrf
        @method('DELETE')

        <label for="delete_password">Parole</label>
        <input id="delete_password" name="current_password" type="password" required autocomplete="current-password">
        @error('current_password', 'delete') <p class="error">{{ $message }}</p> @enderror

        <button type="submit" class="btn btn-danger">Dzēst kontu neatgriezeniski</button>
    </form>
</section>
@endsection
