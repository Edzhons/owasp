@extends('layouts.app')

@section('title', 'Pieteikties')

@section('content')
<div class="card narrow">
    <h1>Pieteikties</h1>

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf

        <label for="username">Lietotājvārds</label>
        <input id="username" name="username" type="text" value="{{ old('username') }}" maxlength="30" required autofocus autocomplete="username">
        @error('username') <p class="error">{{ $message }}</p> @enderror

        <label for="password">Parole</label>
        <input id="password" name="password" type="password" maxlength="128" required autocomplete="current-password">
        @error('password') <p class="error">{{ $message }}</p> @enderror

        <button type="submit" class="btn">Pieteikties</button>
    </form>

    <p class="muted">Nav konta? <a href="{{ route('register') }}">Reģistrēties</a></p>
</div>
@endsection
