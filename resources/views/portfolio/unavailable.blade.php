@extends('layouts.auth')
@section('title', $label.' non disponible')
@section('content')
<meta name="robots" content="noindex, nofollow">
@if ($reason === 'admin')
<p>Ce {{ strtolower($label) }} a été désactivé par l'administration de la plateforme.</p>
@else
<p>Ce {{ strtolower($label) }} n'est pas encore publié. Son auteur doit finaliser la publication pour le rendre visible.</p>
@endif
<p><a class="btn" href="{{ url('/') }}">Découvrir {{ \App\Models\Setting::platformName() }}</a></p>
@endsection
