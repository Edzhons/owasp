{{--
    Kļūdu lapu izkārtojums. OWASP A10:2025 – lietotājs redz tikai īsu,
    saprotamu paziņojumu latviski, bez tehniskām detaļām.
--}}
<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') – Pieteikumu sistēma</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<main class="container error-page">
    <div class="card">
        <p class="error-code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <p><a href="{{ url('/') }}" class="btn">Uz sākumlapu</a></p>
    </div>
</main>
</body>
</html>
