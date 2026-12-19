<!doctype html>
<html lang="fr"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Publier une offre — {{ \App\Models\Setting::platformName() }}</title>
<meta name="robots" content="noindex">
<link rel="stylesheet" href="{{ asset('css/ph-typography.css') }}">
@include('opportunites.style')
</head><body>
<main class="op">
    <a class="op-marque" href="{{ url('/') }}">{{ \App\Models\Setting::platformName() }}</a>
    <h1>Publier une offre</h1>
    <p class="op-intro">Gratuit et sans compte. Ton offre est vue par les candidats dont le profil correspond, et tu reçois un lien privé pour voir ces profils (anonymes) et leur proposer un échange.</p>

    @if ($resultat && $resultat['ok'])
        <div class="op-ok">
            <p>{{ $resultat['message'] }}</p>
            <p class="op-lien"><a href="{{ $resultat['lien'] }}">{{ $resultat['lien'] }}</a></p>
            <p class="op-petit">Ce lien est valable 30 jours. Ne le partage pas : il donne accès aux demandes de mise en relation de ton offre.</p>
            <p><a class="op-btn op-btn-2" href="{{ url('/publier-une-offre') }}">Publier une autre offre</a></p>
        </div>
    @else
        @if ($resultat && ! $resultat['ok'])<p class="op-err" role="alert">{{ $resultat['message'] }}</p>@endif
        <form method="post" action="{{ url('/publier-une-offre') }}" class="op-form" novalidate>
            @csrf
            <div class="op-piege" aria-hidden="true"><label>Site web <input type="text" name="site_web" tabindex="-1" autocomplete="off"></label></div>
            @php($v = fn ($k) => $ancien[$k] ?? '')
            @php($err = fn ($k) => $erreurs[$k] ?? null)
            <label class="op-c">Intitulé du poste
                <input type="text" name="poste" maxlength="120" required value="{{ $v('poste') }}" placeholder="Ex. Comptable confirmé">
                @if ($err('poste'))<span class="op-e">{{ $err('poste') }}</span>@endif
            </label>
            <label class="op-c">Entreprise ou organisation
                <input type="text" name="employeur" maxlength="120" required value="{{ $v('employeur') }}">
                @if ($err('employeur'))<span class="op-e">{{ $err('employeur') }}</span>@endif
            </label>
            <div class="op-ligne">
                <label class="op-c">Pays
                    <select name="pays" required>
                        <option value="">Choisir…</option>
                        @foreach ($pays as $code => $nom)<option value="{{ $code }}" @selected($v('pays') === $code)>{{ $nom }}</option>@endforeach
                    </select>
                    @if ($err('pays'))<span class="op-e">{{ $err('pays') }}</span>@endif
                </label>
                <label class="op-c">Ville <span class="op-f">(facultatif)</span>
                    <input type="text" name="ville" maxlength="80" value="{{ $v('ville') }}">
                    @if ($err('ville'))<span class="op-e">{{ $err('ville') }}</span>@endif
                </label>
            </div>
            <div class="op-ligne">
                <label class="op-c">Type
                    <select name="service">
                        @foreach (['emploi' => 'Emploi', 'stage' => 'Stage', 'bourse' => 'Bourse'] as $k => $l)<option value="{{ $k }}" @selected($v('service') === $k)>{{ $l }}</option>@endforeach
                    </select>
                </label>
                <label class="op-c">Date limite <span class="op-f">(facultatif)</span>
                    <input type="date" name="date_limite" value="{{ $v('date_limite') }}" min="{{ date('Y-m-d') }}">
                    @if ($err('date_limite'))<span class="op-e">{{ $err('date_limite') }}</span>@endif
                </label>
            </div>
            <label class="op-c">Description du poste
                <textarea name="description" rows="9" maxlength="8000" required placeholder="Missions, profil recherché, conditions, comment postuler…">{{ $v('description') }}</textarea>
                @if ($err('description'))<span class="op-e">{{ $err('description') }}</span>@endif
            </label>
            <div class="op-ligne">
                <label class="op-c">E-mail pour les candidatures
                    <input type="email" name="contact_email" maxlength="190" value="{{ $v('contact_email') }}">
                    @if ($err('contact_email'))<span class="op-e">{{ $err('contact_email') }}</span>@endif
                </label>
                <label class="op-c">Téléphone <span class="op-f">(facultatif)</span>
                    <input type="tel" name="contact_tel" maxlength="40" value="{{ $v('contact_tel') }}">
                </label>
            </div>
            <label class="op-case"><input type="checkbox" name="consentement" value="1"> J'accepte que cette offre et ses coordonnées de contact soient publiées sur la plateforme. Aucune somme ne sera demandée aux candidats.</label>
            @if ($err('consentement'))<span class="op-e">{{ $err('consentement') }}</span>@endif
            <p class="op-petit">Les offres qui demandent de l'argent aux candidats (frais de dossier, formation payante…) sont refusées.</p>
            <button type="submit" class="op-btn">Publier l'offre</button>
        </form>
    @endif
</main>
</body></html>
