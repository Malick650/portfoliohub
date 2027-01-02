<!doctype html>
<html lang="fr"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Publier une offre — {{ \App\Models\Setting::platformName() }}</title>
<link rel="stylesheet" href="{{ asset('css/ph-typography.css') }}">
@include('opportunites.style')
</head><body>
@php(require app_path('Legacy/pub__entete.php'))
<div class="pe-place"></div>
<main class="op op-large">
    <h1>Publier une offre</h1>
    <p class="op-intro">Collez votre annonce : le formulaire se remplit tout seul. C'est gratuit et sans compte. Chaque offre est relue par notre équipe avant d'être publiée.</p>

    @if ($resultat && $resultat['ok'])
        <div class="op-ok">
            <p><strong>{{ $resultat['message'] }}</strong></p>
            <p class="op-lien"><a id="opLien" href="{{ $resultat['lien'] }}">{{ $resultat['lien'] }}</a></p>
            <p class="op-petit">Ce lien est valable 30 jours. Ne le partagez pas : il donne accès aux profils et aux demandes de votre offre.</p>
            <p class="op-actions"><button type="button" class="op-btn" data-copier="opLien">Copier le lien</button> <a class="op-btn op-btn-2" href="{{ $resultat['lien'] }}">Voir les profils</a> <a class="op-btn op-btn-2" href="{{ url('/publier-une-offre') }}">Publier une autre offre</a></p>
        </div>
    @else
        @if ($resultat && ! $resultat['ok'])<p class="op-err" role="alert">{{ $resultat['message'] }}</p>@endif
        @php($v = fn ($k) => $ancien[$k] ?? '')
        @php($err = fn ($k) => $erreurs[$k] ?? null)
        <form method="post" action="{{ url('/publier-une-offre') }}" class="op-grille" id="opForm" data-analyse="{{ url('/publier-une-offre/analyser') }}" novalidate>
            @csrf
            <div class="op-piege" aria-hidden="true"><label>Site web <input type="text" name="site_web" tabindex="-1" autocomplete="off"></label></div>
            <div class="op-form">
                <section class="op-sec">
                <h2>Votre annonce</h2>
                <p class="op-aide">Collez-la ou importez-la : le reste du formulaire se remplit tout seul.</p>
                <div class="op-fichier">
                    <label class="op-choix" for="opFichier"><i><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M12 18v-6M9 15l3-3 3 3"/></svg></i><b>Importer une affiche ou un document</b><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg></label>
                    <input type="file" id="opFichier" accept=".pdf,.docx,.txt,image/*" data-envoi="{{ url('/publier-une-offre/fichier') }}" data-lecteur="{{ asset('js/ph-lire-photo.js') }}?v={{ @filemtime(public_path('js/ph-lire-photo.js')) }}">
                    <span id="opFichierEtat" role="status" aria-live="polite">PDF, Word ou photo : le texte s’écrit tout seul.</span>
                </div>
                <label class="op-c">Texte de l’annonce
                    <textarea name="description" id="opTexte" rows="10" maxlength="8000" required placeholder="Collez ici le texte de votre annonce : message WhatsApp, e-mail, affiche…">{{ $v('description') }}</textarea>
                    @if ($err('description'))<span class="op-e">{{ $err('description') }}</span>@endif
                </label>
                <p class="op-etat-lecture" id="opLu" role="status" aria-live="polite"></p>
                </section>

                <section class="op-sec">
                <h2>Le poste</h2>
                <p class="op-aide">Ces informations apparaîtront sur votre offre.</p>
                <label class="op-c">Intitulé du poste
                    <input type="text" name="poste" maxlength="120" required value="{{ $v('poste') }}" placeholder="Comptable confirmé">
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
                    <label class="op-c">Ville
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
                    <label class="op-c">Contrat
                        <select name="type_contrat">
                            <option value="">Non précisé</option>
                            @foreach (\App\Services\Opportunites\Relation\DepotOffre::CONTRATS as $c)<option value="{{ $c }}" @selected($v('type_contrat') === $c)>{{ $c }}</option>@endforeach
                        </select>
                    </label>
                </div>
                <label class="op-case"><input type="checkbox" name="teletravail" value="1" @checked($v('teletravail'))> Télétravail possible</label>

                </section>

                <details class="op-plus op-sec" @if ($v('salaire') || $v('competences') || $v('niveau_etudes') !== '') open @endif>
                    <summary>Profil et salaire</summary>
                    <p class="op-aide">Facultatif, mais les offres précises trouvent plus vite le bon profil.</p>
                    <div class="op-ligne">
                        <label class="op-c">Niveau d'études
                            <select name="niveau_etudes">
                                <option value="">Non précisé</option>
                                @foreach (\App\Services\Opportunites\Relation\DepotOffre::NIVEAUX as $k => $l)<option value="{{ $k }}" @selected($v('niveau_etudes') !== '' && (string) $v('niveau_etudes') === (string) $k)>{{ $l }}</option>@endforeach
                            </select>
                        </label>
                        <label class="op-c">Années d'expérience
                            <input type="number" name="experience_min" min="0" max="40" value="{{ $v('experience_min') }}" placeholder="0 si débutant accepté">
                        </label>
                    </div>
                    <label class="op-c">Compétences, séparées par des virgules
                        <input type="text" name="competences" maxlength="400" value="{{ $v('competences') }}">
                    </label>
                    <label class="op-c">Salaire
                        <input type="text" name="salaire" maxlength="80" value="{{ $v('salaire') }}" placeholder="200 000 à 250 000 FCFA par mois">
                    </label>
                </details>

                <section class="op-sec">
                <h2>Pour postuler</h2>
                <p class="op-aide">Donnez au moins un moyen de vous joindre.</p>
                <div class="op-ligne">
                    <label class="op-c">E-mail
                        <input type="email" name="contact_email" maxlength="190" value="{{ $v('contact_email') }}">
                        @if ($err('contact_email'))<span class="op-e">{{ $err('contact_email') }}</span>@endif
                    </label>
                    <label class="op-c">Téléphone ou WhatsApp
                        <input type="tel" name="contact_tel" maxlength="40" value="{{ $v('contact_tel') }}">
                    </label>
                </div>
                <div class="op-ligne">
                    <label class="op-c">Lien pour postuler
                        <input type="url" name="lien" maxlength="600" value="{{ $v('lien') }}" placeholder="https://…">
                        @if ($err('lien'))<span class="op-e">{{ $err('lien') }}</span>@endif
                    </label>
                    <label class="op-c">Date limite
                        <input type="date" name="date_limite" value="{{ $v('date_limite') }}" min="{{ date('Y-m-d') }}">
                        @if ($err('date_limite'))<span class="op-e">{{ $err('date_limite') }}</span>@endif
                    </label>
                </div>
                </section>

                <div>
                <label class="op-case"><input type="checkbox" name="consentement" value="1"> J'accepte que cette offre et ses contacts soient publiés sur le site et, après relecture, sur une page ouverte à tous et visible dans Google. Aucune somme ne sera demandée aux candidats.</label>
                @if ($err('consentement'))<span class="op-e">{{ $err('consentement') }}</span>@endif
                <button type="submit" class="op-btn op-btn-g">Publier l'offre</button>
                </div>
            </div>

            <aside class="op-cote" id="opCote">
                <h2>Ce que verront les candidats</h2>
                <article class="op-apercu">
                    <h3 id="apPoste">Intitulé du poste</h3>
                    <p id="apEmp">Entreprise, ville, pays</p>
                    <p id="apTags"></p>
                    <p id="apContact"></p>
                </article>
                <p class="op-err" id="opAlerte" role="alert" hidden></p>
                <div id="opManque" hidden>
                    <h2>À compléter</h2>
                    <ul class="op-manque" id="opListe"></ul>
                </div>
            </aside>
        </form>
    @endif
</main>
@php(require_once app_path('Legacy/pub__footer_public.php'))
<script src="{{ asset('js/ph-annonce.js') }}?v={{ @filemtime(public_path('js/ph-annonce.js')) }}" defer></script>
</body></html>
