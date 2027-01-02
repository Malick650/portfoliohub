<?php
/**
 * Recherche relancée, IA, administration des offres, saut de page, paiement (D-050, 19/12/2026).
 * Chargé par tests/cv-studio/run.php après opportunites_pays.php (mêmes tables, aucun appel réseau réel).
 */

use App\Services\Ai\AiModels;
use App\Services\Ai\AiTextService;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Orchestration\Chasse;
use App\Services\Opportunites\Recherche\Lancement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

group('Recherche relancée, IA, admin des offres, saut de page, paiement (D-050, 19/12/2026)', function () {
    Reglages::forcer([]);
    $root = dirname(__DIR__, 2);
    $lire = fn (string $f) => (string) file_get_contents($root . '/' . $f);

    // ── « Rechercher » une 2e fois : la plateforme va un palier plus loin au lieu de rejouer la même chasse ──
    Http::fake();
    DB::table('jobs')->delete();
    eq(Lancement::palierSuivant('infirmier', '', 'TG', 'emploi'), 1, 'première recherche : palier 1');
    $a = Chasse::declencher(new Contexte('TG', 'emploi', 'infirmier', userId: 501, palier: 1));
    eq(Lancement::palierSuivant('infirmier', '', 'TG', 'emploi'), 1, 'la même recherche tourne encore : on la suit (palier 1, aucune chasse en plus)');
    DB::table('chasses')->where('id', $a['id'])->update(['statut' => 'terminee', 'fin_le' => now()]);
    eq(Lancement::palierSuivant('infirmier', '', 'TG', 'emploi'), 2, 'recherche refaite après une chasse finie : palier 2 (synonymes, pays entier)');
    $b = Chasse::declencher(new Contexte('TG', 'emploi', 'infirmier', userId: 501, palier: 2));
    ok($b['id'] > 0 && $b['id'] !== $a['id'], 'le palier 2 est une nouvelle chasse, pas la reprise de la première');
    DB::table('chasses')->where('id', $b['id'])->update(['statut' => 'terminee', 'fin_le' => now()]);
    eq(Lancement::palierSuivant('infirmier', '', 'TG', 'emploi'), 3, 'troisième recherche : palier 3');
    DB::table('chasses')->where('id', $a['id'])->update(['fin_le' => now()->subDays(3)]);
    eq(Lancement::palierSuivant('infirmier', '', 'TG', 'emploi'), 1, 'chasse du palier 1 trop ancienne (cache dépassé) : on repart du palier 1');
    eq(Lancement::palierSuivant('infirmier', '', 'ALL', 'emploi'), 1, 'tous les pays : pas de palier (aucune chasse)');
    $ctl = $lire('app/Http/Controllers/User/JobSearchController.php');
    ok(str_contains($ctl, 'Lancement::palierSuivant(') && str_contains($ctl, "'deja_fouille'"), 'contrôleur : palier suivant à chaque recherche, « déjà fouillé » renvoyé à la page');

    // ── titres qui ne nomment aucun poste (recherche « infirmier » au Togo, 19/12/2026) ──
    foreach (['null', 'Recrutement Togo : CV santé', '🔥 Postulez ici 👉 https://exemple.test/recrute', '📌📌'] as $t) {
        ok(\App\Services\Opportunites\Pipeline\Pipeline::titreVide($t), "titre rejeté : « $t »");
    }
    foreach (['Vendeur en pharmacie (H/F)', 'Recrutement d\'un infirmier diplômé d\'État', 'Comptable Confirmé (H/F) - Abidjan'] as $t) {
        ok(! \App\Services\Opportunites\Pipeline\Pipeline::titreVide($t), "vraie offre gardée : « $t »");
    }

    // ── page des offres : chaque recherche demandée relance la plateforme, une seule fois ──
    $page = $lire('app/Legacy/user_offres_emploi.php');
    ok(str_contains($page, '(d.stale || explicit) && !BASEONLY') && str_contains($page, "form.addEventListener('submit', function (e) { e.preventDefault(); run(true); });"),
        'bouton « Rechercher » : la plateforme repart chercher même si la base a déjà des offres');
    ok(str_contains($page, 'lastCollect') && str_contains($page, 'Date.now() - lastCollect.t < 20000'), 'la même recherche demandée deux fois de suite ne part qu\'une fois (pas de refus « trop de demandes »)');
    ok(str_contains($page, 'r.status === 429') && str_contains($page, 'patientez une minute'), 'refus du serveur annoncé au lieu d\'un silence');
    ok(str_contains($page, 'run(!!qIn.value.trim())'), 'pays choisi sans métier : affichage des offres du pays sans lancer de chasse');
    ok(str_contains($page, 'Je cherche plus loin que la dernière fois') && str_contains($page, 'S.dejaFouille'), 'messages du palier suivant et de la recherche déjà faite à fond');
    ok(str_contains($lire('routes/web.php'), "'collect'])->middleware(['plan.droit:offres_temps_reel', 'throttle:12,1,oj-offres-collecte-post'])"), 'lancements limités à 12 par minute');

    // ── IA : raisonnement désactivé, 2e essai quand la réponse est coupée vide ──
    config(['portfoliohub.openrouter.key' => 'test', 'portfoliohub.openrouter.url' => 'https://ai.test/x']);
    Http::swap(new Illuminate\Http\Client\Factory());
    $appels = [];
    Http::fake(function ($req) use (&$appels) {
        $appels[] = $req->data();
        return count($appels) === 1
            ? Http::response(['choices' => [['message' => ['content' => ''], 'finish_reason' => 'length']]])
            : Http::response(['choices' => [['message' => ['content' => 'Bonjour'], 'finish_reason' => 'stop']]]);
    });
    $r = (new AiTextService())->complete('Système', 'Dis bonjour', 300, 0.3, 'opp_extract');
    ok(($r['success'] ?? false) && ($r['text'] ?? '') === 'Bonjour', 'réponse vide coupée (raisonnement) : 2e essai réussi ' . json_encode($r, JSON_UNESCAPED_UNICODE));
    ok(count($appels) === 2, 'deux appels exactement');
    ok(($appels[0]['reasoning'] ?? null) === ['enabled' => false], '1er essai : raisonnement désactivé (tous les jetons pour la réponse)');
    ok(($appels[1]['reasoning']['effort'] ?? '') === 'low' && ($appels[1]['max_tokens'] ?? 0) === 1100, '2e essai : raisonnement léger, 800 jetons de plus');
    Http::swap(new Illuminate\Http\Client\Factory());
    foreach (['opp_extract', 'opp_scout', 'ocr'] as $s) {
        ok(AiModels::forService($s) !== [], "service IA « $s » déclaré (modèles du moins cher au plus sûr)");
    }
    ok(str_contains($lire('app/Services/Opportunites/Pipeline/ExtracteurIA.php'), "'opp_extract'") && str_contains($lire('app/Services/Opportunites/Eclaireur/Eclaireur.php'), "'opp_scout'")
        && str_contains($lire('app/Services/Opportunites/WhatsApp/Medias.php'), "'ocr'"), 'détecteur : extraction, éclaireur et lecture des images sur leurs services propres');

    // ── administration des offres : comme le panneau utilisateur (logos, fenêtre de détail) ──
    $adm = $lire('app/Legacy/admin_offres_emploi.php');
    $admApi = $lire('app/Legacy/admin_api_admin_offres_emploi_api.php');
    ok(str_contains($admApi, "case 'offerRead'") && str_contains($admApi, 'JobSearchEngine::presenter(') && str_contains($adm, 'ao-logo--img'), 'admin : logo de l\'entreprise (initiale si l\'image manque), fiche complète lue à l\'ouverture');
    ok(! str_contains($adm, "'description' => \$o['description']") && str_contains($adm, 'template data-reste') && str_contains($adm, 'if (id && !lue) return;'), 'admin : page légère (40 offres affichées, descriptions hors de la page), jamais de formulaire vide sur une offre existante');
    ok(str_contains($adm, 'class="ao-dr"') || str_contains($adm, "'ao-dr'") || str_contains($adm, 'aside class="ao-dr'), 'admin : fenêtre de détail au clic sur une offre');
    ok(str_contains($adm, 'document.body.appendChild(ov)'), 'fenêtre posée sur <body> (une transformation de la mise en page cassait position:fixed)');
    $det = $lire('public/js/admin-detecteur.js');
    ok(str_contains($adm, 'js/admin-detecteur.js') && str_contains($det, "var vue = 'accueil'") && str_contains($det, 'if (VUES.some(function (v) { return v[0] === v0; })) vue = v0;'), 'détecteur : section mémorisée reprise seulement si elle existe, sinon le tableau de bord');
    ok(str_contains($det, 'dx-field') && str_contains($det, '<label for="') && str_contains($det, 'serp_par_chasse:[') && str_contains($det, 'var SECRETS = {'), 'détecteur : champs étiquetés, réglages en français, secrets WhatsApp nommés');

    // ── saut de page dans l'aperçu : deux feuilles séparées, comme cv.fr ──
    $bridge = $lire('public/js/cv-studio/preview-bridge.js');
    $pcss = $lire('public/css/cv-studio-preview.css');
    ok(str_contains($bridge, "d.type === 'cv-studio:gap'") && str_contains($lire('public/js/cv-studio/studio.preview.js'), "type: 'cv-studio:gap'"), 'l\'espace entre deux pages prend la couleur du fond de l\'aperçu');
    ok(! str_contains($pcss, 'dashed #b8bfcc') && str_contains($pcss, 'var(--cvs-gap'), 'plus de trait pointillé : une bande entre deux feuilles');
    ok(str_contains($bridge, 'function cvRoot()') && str_contains($bridge, "root.style.setProperty('min-height', t + 'px')"), 'chaque feuille est pleine (fond et colonne latérale jusqu\'en bas)');
    ok(str_contains($bridge, '(rest + m)') && str_contains($lire('app/Support/Cv/CvSectionRender.php'), '@media print{.cvx-break{height:10mm}}'), 'marge de 10 mm en haut de la page qui suit un saut (aperçu et impression)');

    // ── paiement : récapitulatif sobre, aucune passerelle affichée ──
    foreach (['paiement', 'payer', 'payer-cv'] as $v) {
        $h = $lire("resources/views/user/$v.php");
        ok(! str_contains($h, 'Passerelle : <strong>') && ! str_contains($h, "sécurisé via <?= htmlspecialchars(\$activeMoyen") && ! str_contains($h, '>Moyen de paiement<'),
            "paiement ($v) : ni nom de passerelle ni mode Live / Sandbox affichés");
        ok(! str_contains($h, 'text-transform:uppercase'), "paiement ($v) : aucune majuscule forcée");
    }
    $p = $lire('resources/views/user/paiement.php');
    ok(str_contains($p, 'class="recap"') && str_contains($p, 'Total à payer') && str_contains($p, 'MB_CASE_TITLE'), 'récapitulatif : formule en minuscules, avantages en liste, total');
});
