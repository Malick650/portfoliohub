<!doctype html>
<html lang="fr"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>@yield('title') — {{ \App\Models\Setting::platformName() }}</title>
<meta name="robots" content="noindex">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
<link rel="stylesheet" href="{{ asset('css/ph-typography.css') }}">
</head><body>
<nav class="nav">
  <strong>{{ \App\Models\Setting::platformName() }}</strong>
  @auth
    @if (auth()->user()->isAdmin())
      <a href="{{ url('/admin/dashboard') }}">Administration</a>
    @else
      <a href="{{ route('dashboard') }}">Accueil</a><a href="{{ route('settings') }}">Paramètres</a>
    @endif
    <span class="sp"></span>
    <form method="POST" action="{{ route('logout') }}"><?= csrf_field() ?>@csrf<button class="btn ghost" type="submit">Déconnexion</button></form>
  @endauth
</nav>
<main class="wrap">
@if (session('status'))<p class="ok">{{ session('status') }}</p>@endif
@if ($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
@yield('content')
</main></body></html>
