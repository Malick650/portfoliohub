<!doctype html>
<html lang="fr"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Mon offre — {{ \App\Models\Setting::platformName() }}</title>
<meta name="robots" content="noindex">
<link rel="stylesheet" href="{{ asset('css/ph-typography.css') }}">
@include('opportunites.style')
</head><body>
@php(require app_path('Legacy/pub__entete.php'))
<div class="pe-place"></div>
<main class="op">
    @if (! $depot || ! $tableau || ! $tableau['offre'])
        <h1>Lien expiré</h1>
        <p class="op-intro">Ce lien n'est plus valable (il dure 30 jours). Vous pouvez <a href="{{ url('/publier-une-offre') }}">publier une nouvelle offre</a>.</p>
    @else
        @php($o = $tableau['offre'])
        <h1>{{ $o->titre }}</h1>
        <p class="op-intro">{{ $o->employeur }}@if ($o->lieu) · {{ $o->lieu }}@endif
            · @if ($o->statut === 'actif') publiée @elseif ($o->statut === 'a_verifier') en cours de relecture par l'équipe @else non publiée @endif
            · lien valable jusqu'au {{ \App\Support\Heure::date('d/m/Y', strtotime((string) $depot->expire_le)) }}</p>
        @php($page = \App\Services\Seo\OffrePublique::trouver((int) $o->id))
        @if ($page)<p class="op-petit">Page publique de votre offre, à partager : <a href="{{ url('/' . \App\Services\Seo\OffrePublique::chemin((int) $o->id, (string) $o->titre)) }}">voir la page</a></p>@endif
        @if (in_array($o->statut, ['actif', 'a_verifier'], true))
            <form method="post" action="{{ url('/recruteur/' . $jeton . '/retirer') }}" onsubmit="return confirm('Retirer cette offre ? Les candidats ne la verront plus.')">@csrf<button type="submit" class="op-btn op-btn-2">Poste pourvu, retirer l'offre</button></form>
        @endif
        @if (session('status'))<p class="op-ok">{{ session('status') }}</p>@endif

        <h2>{{ $tableau['total'] }} profil{{ $tableau['total'] > 1 ? 's' : '' }} correspondant{{ $tableau['total'] > 1 ? 's' : '' }}</h2>
        @if ($o->statut !== 'actif')
            <p class="op-petit">Les profils apparaîtront dès que l'offre sera publiée.</p>
        @elseif (! $tableau['fiches'])
            <p class="op-petit">Aucun profil ne correspond encore. Les candidats dont le profil correspond reçoivent une alerte : revenez dans quelques jours.</p>
        @else
            <p class="op-petit">Fiches anonymes : aucun nom ni contact. Si vous proposez un échange, le candidat choisit d'accepter ; ses coordonnées s'affichent ici seulement s'il accepte.</p>
            <div class="op-fiches">
                @foreach ($tableau['fiches'] as $f)
                    <div class="op-fiche">
                        <h3>{{ implode(' · ', $f['metiers']) ?: 'Profil' }}</h3>
                        @if ($f['ville'] || $f['niveau'])<p>{{ implode(' · ', array_filter([$f['ville'], $f['niveau']])) }}</p>@endif
                        @if ($f['competences'])<p>@foreach ($f['competences'] as $c)<span class="op-tag">{{ $c }}</span>@endforeach</p>@endif
                        @if ($f['contact'])
                            <p class="op-etat">A accepté l'échange</p>
                            <p>{{ $f['contact']['nom'] }}<br>@if ($f['contact']['email'])<a href="mailto:{{ $f['contact']['email'] }}">{{ $f['contact']['email'] }}</a>@endif
                                @if ($f['contact']['tel'])<br>{{ $f['contact']['tel'] }}@endif</p>
                        @elseif ($f['statut'] === 'demandee')
                            <p class="op-etat">Demande envoyée, en attente de réponse</p>
                        @elseif ($f['statut'] === 'refusee')
                            <p class="op-petit">Le candidat a décliné.</p>
                        @else
                            <form method="post" action="{{ url('/recruteur/' . $jeton . '/relation') }}">@csrf<input type="hidden" name="ref" value="{{ $f['ref'] }}">
                                <button type="submit" class="op-btn op-btn-2">Proposer un échange</button></form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</main>
@php(require_once app_path('Legacy/pub__footer_public.php'))
</body></html>
