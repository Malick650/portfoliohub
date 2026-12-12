<!doctype html>
<html lang="fr"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>@yield('title') — {{ \App\Models\Setting::platformName() }}</title>
<meta name="robots" content="noindex">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
<link rel="stylesheet" href="{{ asset('css/ph-typography.css') }}">
</head><body>
<main class="auth"><div class="card">
<h1>@yield('title')</h1>
@if (session('status'))<p class="ok">{{ session('status') }}</p>@endif
@yield('content')
</div></main></body></html>
