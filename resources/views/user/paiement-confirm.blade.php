@extends('layouts.auth')
@section('title', 'Activer le plan '.$plan['nom'])
@section('content')
<p>Vous allez passer au plan <strong>{{ $plan['nom'] }}</strong> (gratuit).</p>
<form method="POST" action="{{ url('/utilisateur/paiement') }}"><?= csrf_field() ?>@csrf
<input type="hidden" name="plan_id" value="{{ (int) $plan['id'] }}">
<button class="btn block" type="submit">Confirmer l'activation</button></form>
<p><a href="{{ url('/utilisateur/abonnement') }}">Annuler</a></p>
@endsection
