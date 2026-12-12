@extends('layouts.auth')
@section('title','Configuration à finaliser')
@section('content')
<p>Le site ne parvient pas à se connecter à la base de données.</p>
<ul class="muted">
  <li>Serveur : <strong>{{ $host ?: '—' }}</strong> · Base : <strong>{{ $database ?: '—' }}</strong></li>
  <li>Identifiant renseigné : <strong>{{ $hasUser ? 'oui' : 'non' }}</strong> · Mot de passe renseigné : <strong>{{ $hasPassword ? 'oui' : 'non' }}</strong></li>
  <li>Ancien fichier <code>config/secrets.local.php</code> retrouvé automatiquement : <strong>{{ $legacyFound ? 'oui' : 'non' }}</strong></li>
</ul>
@unless ($legacyFound && $hasUser && $hasPassword)
<p>Pour terminer : ouvrez le fichier <code>.env</code> à la racine du projet et renseignez <code>DB_USERNAME</code> et <code>DB_PASSWORD</code>
(ceux de l'ancien site), ou indiquez dans <code>LEGACY_SECRETS_FILE</code> le chemin du fichier <code>secrets.local.php</code> de l'ancien site.</p>
@else
<p>Les identifiants ont été trouvés mais la connexion est refusée : vérifiez qu'ils sont toujours valides et que la base accepte les connexions de ce serveur.</p>
@endunless
<p class="muted">Rechargez cette page une fois corrigé.</p>
@endsection
