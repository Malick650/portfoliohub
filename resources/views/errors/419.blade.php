@extends('layouts.auth')
@section('title','Session expirée')
@section('content')<p>Votre session a expiré. Revenez en arrière et réessayez.</p><p><a href="{{ url('/') }}">Retour à l'accueil</a></p>@endsection
