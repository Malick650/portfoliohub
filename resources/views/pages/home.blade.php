@extends('layouts.app')
@section('title', 'Accueil')
@section('content')
<section class="card"><h1>{{ \App\Models\Setting::platformName() }}</h1><p>{{ $tagline }}</p>
@guest<a class="btn" href="{{ route('register') }}">Commencer</a> <a class="btn ghost" href="{{ route('login') }}">Connexion</a>@endguest
@auth<a class="btn" href="{{ route('dashboard') }}">Mon espace</a>@endauth</section>
<h2>Abonnements</h2>
<div class="grid">@foreach ($plans as $plan)
<article class="card"><h3>{{ $plan->nom }}</h3><p class="stat"><b>{{ number_format($plan->prix, 0, ',', ' ') }} {{ \App\Support\Paiement\Devises::nom($plan->devise) }}</b>{{ $plan->duree_jours ? $plan->duree_jours.' jours' : 'Gratuit' }}</p>
@foreach (array_filter(explode(';', (string) $plan->description)) as $line)<div class="muted">• {{ trim($line) }}</div>@endforeach</article>
@endforeach</div>
@endsection
