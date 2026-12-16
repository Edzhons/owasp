{{--
    Galvenais izkārtojums (layout). Visas lapas to paplašina ar @extends('layouts.app').

    OWASP A02/A05:2025 – lapā NAV iebūvētu <script> vai style="" atribūtu,
    tikai ārējs /css/app.css no mūsu servera. Tas ļauj izmantot stingru
    Content-Security-Policy (sk. app/Http/Middleware/SecurityHeaders.php).
    Nav arī ārēju CDN (A03 – piegādes ķēde).
--}}
<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sākums') – Pieteikumu sistēma</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a href="{{ route('home') }}" class="brand">Pieteikumu sistēma</a>

        <nav class="menu">
            <a href="{{ route('home') }}" @class(['active' => request()->routeIs('home')])>Sākumlapa</a>

            @auth
                <a href="{{ route('tickets.index') }}" @class(['active' => request()->routeIs('tickets.index', 'tickets.show')])>Mani pieteikumi</a>
                <a href="{{ route('tickets.create') }}" @class(['active' => request()->routeIs('tickets.create')])>Jauns pieteikums</a>
                <a href="{{ route('profile.show') }}" @class(['active' => request()->routeIs('profile.*')])>Profils</a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.tickets.index') }}" @class(['active' => request()->routeIs('admin.*')])>Visi pieteikumi (admin)</a>
                @endif
            @endauth

            @guest
                <a href="{{ route('login') }}" @class(['active' => request()->routeIs('login')])>Pieteikties</a>
                <a href="{{ route('register') }}" @class(['active' => request()->routeIs('register')])>Reģistrēties</a>
            @endguest

            <a href="{{ route('security') }}" @class(['active' => request()->routeIs('security')])>Drošības pārskats</a>

            @auth
                {{-- Iziešana ir POST forma ar CSRF marķieri, nevis vienkārša saite (A01). --}}
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="link-button">Iziet ({{ auth()->user()->username }})</button>
                </form>
            @endauth
        </nav>
    </div>
</header>

<main class="container">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @yield('content')
</main>

<footer class="footer">
    <div class="container">Praktiskais darbs "Droša tīmekļa lietotne" · Laravel {{ app()->version() }}</div>
</footer>
</body>
</html>
