@extends('layouts.app')

@section('title', 'Reģistrēties')

@section('content')
<div class="card narrow">
    <h1>Reģistrēties</h1>

    {{-- @csrf ievieto slēptu CSRF marķieri (OWASP A01). --}}
    <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf

        <label for="username">Lietotājvārds</label>
        <input id="username" name="username" type="text" value="{{ old('username') }}" maxlength="30" required autofocus autocomplete="username">
        <small>3–30 simboli: latīņu burti, cipari, "-" un "_".</small>
        @error('username') <p class="error">{{ $message }}</p> @enderror

        <label for="email">E-pasts</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" required autocomplete="email">
        @error('email') <p class="error">{{ $message }}</p> @enderror

        <label for="password">Parole</label>
        <input id="password" name="password" type="password" maxlength="128" required autocomplete="new-password">
        <small>Vismaz 10 simboli, lielie un mazie burti, cipars un simbols. Parole nedrīkst būt atrodama zināmās datu noplūdēs.</small>
        @error('password') <p class="error">{{ $message }}</p> @enderror

        <label for="password_confirmation">Parole vēlreiz</label>
        <input id="password_confirmation" name="password_confirmation" type="password" maxlength="128" required autocomplete="new-password">

        <button type="submit" class="btn">Izveidot kontu</button>
    </form>

    <p class="muted">Jau ir konts? <a href="{{ route('login') }}">Pieteikties</a></p>
</div>
@endsection
