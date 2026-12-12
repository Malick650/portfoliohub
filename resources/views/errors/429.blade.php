@extends('layouts.auth')
@section('title','Trop de tentatives')
@section('content')<p>Trop de requêtes. Patientez quelques minutes avant de réessayer.</p><p><a href="{{ url('/') }}">Retour à l'accueil</a></p>@endsection
