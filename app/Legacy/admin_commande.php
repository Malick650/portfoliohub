<?php
/*
 * Centre de commandement (D-095) : tout le site sur une page, en direct. Droit « Centre de commandement » (il montre les ventes, les adresses et la sécurité).
 * Calculs : App\Services\Commande\*. La page interroge cette même adresse en POST JSON ; rien ne se recharge (D-009).
 */

use App\Services\Commande\AdressesBloquees;
use App\Services\Commande\Chiffres;
use App\Services\Commande\Controles;
use App\Services\Commande\Installations;
use App\Services\Commande\Lecture;
use App\Services\Commande\Mesures;
use App\Services\Commande\Parcours;
use App\Services\Commande\Recherches;
use App\Services\Commande\Sante;
use App\Services\Commande\Securite;
use App\Services\Commande\Suivi;
use App\Services\Commande\Trafic;

$pageTitle  = 'Centre de commandement';
$activePage = 'commande';
require_once app_path('Legacy/admin_layout.php');
requireAdminPerm('commande');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ph_header('Content-Type: application/json');
    ph_header('Cache-Control: no-store');
    $in = json_decode((string) file_get_contents('php://input'), true);
    $in = is_array($in) ? array_filter($in, 'is_scalar') : [];
    $mode = ($in['mode'] ?? '') === 'sandbox' ? 'sandbox' : 'live';
    $chiffres = static function () use ($in, $mode): array {
        $c = Chiffres::calculer(Chiffres::periode((string) ($in['periode'] ?? '30j'), (string) ($in['du'] ?? ''), (string) ($in['au'] ?? '')), $mode);

        return $c + ['phrases' => Lecture::phrases($c)];
    };
    $entre = static fn (): array => Chiffres::periode((string) ($in['periode'] ?? '30j'), (string) ($in['du'] ?? ''), (string) ($in['au'] ?? ''));
    $out = match ((string) ($in['action'] ?? '')) {
        'pouls' => ['success' => true, 'alertes' => Securite::alertesEnBref()],
        'direct' => ['success' => true, 'heure' => \App\Support\Heure::date('H:i:s'), 'alertes' => Securite::alertes(), 'enligne' => Trafic::enLigne(), 'fil' => Securite::fil(), 'suspects' => Securite::suspects(), 'cibles' => Securite::cibles(),
            'connexions' => Securite::connexions(), 'essais' => \App\Services\Commande\EssaisConnexion::bilan(), 'bloquees' => AdressesBloquees::liste(), 'sante' => Sante::etat(), 'mon_ip' => (string) request()->ip()],
        'chiffres' => ['success' => true, 'chiffres' => $chiffres()],
        'ia' => ['success' => true, 'ia' => Mesures::lectureIa($entre()['du'], $entre()['au'])],
        'parcours' => ['success' => true, 'parcours' => Parcours::lire($entre(), $mode)],
        'recherches' => ['success' => true, 'recherches' => Recherches::lire($entre()['du'], $entre()['au'])],
        'chercher' => ['success' => true, 'personnes' => Suivi::chercher((string) ($in['q'] ?? ''))],
        'suivre' => ($suivi = Suivi::lire((int) ($in['id'] ?? 0), $mode)) ? ['success' => true, 'suivi' => $suivi] : ['success' => false, 'message' => 'Ce compte n’existe plus.'],
        'pages' => ['success' => true, 'pages' => Mesures::lecturePages($entre()['du'], $entre()['au'])],
        'application' => ['success' => true, 'application' => Installations::lire()],
        'controles' => ['success' => true, 'heure' => \App\Support\Heure::date('H:i:s'), 'mode' => $mode, 'controles' => Controles::tout($mode, ! empty($in['frais']))],
        'reconnaitre' => \App\Support\Admin\Droits::estSuper() ? Controles::reconnaitre((int) ($in['id'] ?? 0)) : ['success' => false, 'message' => 'Réservé au super administrateur.'],
        'corrigee' => ['success' => \Illuminate\Support\Facades\DB::table('erreurs_site')->where('id', (int) ($in['id'] ?? 0))->update(['corrigee_le' => now()]) > 0, 'message' => 'Erreur classée. Elle reviendra ici si elle se reproduit.'],
        'analyse' => Lecture::parIa($chiffres()),
        'bloquer' => AdressesBloquees::bloquer(trim((string) ($in['ip'] ?? '')), (int) ($in['heures'] ?? 24), $adminId, (string) request()->ip(), 'Centre de commandement'),
        'debloquer' => AdressesBloquees::debloquer(trim((string) ($in['ip'] ?? '')), $adminId),
        default => ['success' => false, 'message' => 'Action inconnue.'],
    };
    if (! $out['success']) {
        ph_status(422);
    }
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    ph_exit();
}
$v = static fn (string $f) => BASE_PATH . '/' . $f . '?v=' . (int) @filemtime(public_path($f));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Centre de commandement — <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<?php adminCSS(); ?>
<link rel="stylesheet" href="<?= $v('css/ph-commande.css') ?>">
</head>
<body>
<?php adminSidebar($activePage, $navItems ?? [], $adminInitials, $adminAvatar, $adminName, $adminEmail, $adminId, $totalNotifs); ?>
<div class="main">
<?php adminTopbar('Centre de commandement', '', $totalNotifs, $adminInitials, $adminAvatar, $adminName); ?>
<div class="content cc" id="cc">

    <section class="cc-etat" id="ccEtat" aria-live="polite"><div class="cc-etat-tete"><span class="cc-voyant"></span><div><h1 id="ccPhrase">Lecture du site…</h1><p id="ccSous"></p></div></div><div id="ccAlertes"></div></section>

    <nav class="cc-nav" role="tablist" aria-label="Parties du centre"><button type="button" role="tab" id="o-ensemble" data-o="ensemble" aria-controls="p-ensemble">Vue d’ensemble</button><button type="button" role="tab" id="o-direct" data-o="direct" aria-controls="p-direct">En direct</button><button type="button" role="tab" id="o-ventes" data-o="ventes" aria-controls="p-ventes">Ventes</button><button type="button" role="tab" id="o-parcours" data-o="parcours" aria-controls="p-parcours">Parcours</button><button type="button" role="tab" id="o-visiteurs" data-o="visiteurs" aria-controls="p-visiteurs">Visiteurs</button><button type="button" role="tab" id="o-application" data-o="application" aria-controls="p-application">Application</button><button type="button" role="tab" id="o-recherches" data-o="recherches" aria-controls="p-recherches">Recherches d’offres</button><button type="button" role="tab" id="o-performances" data-o="performances" aria-controls="p-performances">Performances</button><button type="button" role="tab" id="o-ia" data-o="ia" aria-controls="p-ia">Intelligence artificielle</button><button type="button" role="tab" id="o-securite" data-o="securite" aria-controls="p-securite">Sécurité</button><button type="button" role="tab" id="o-controles" data-o="controles" aria-controls="p-controles">Contrôles</button><button type="button" role="tab" id="o-etat" data-o="etat" aria-controls="p-etat">État du site</button></nav>

    <div class="cc-barre" id="ccBarre" hidden>
        <div class="cc-puces" id="ccPeriodes" role="group" aria-label="Période"><button type="button" data-p="jour">Aujourd’hui</button><button type="button" data-p="7j">7 jours</button><button type="button" data-p="30j" aria-pressed="true">30 jours</button><button type="button" data-p="90j">90 jours</button><button type="button" data-p="12m">12 mois</button><button type="button" data-p="dates">Dates…</button></div>
        <form class="cc-dates" id="ccDates" hidden><label>Du <input type="date" name="du" required max="<?= \App\Support\Heure::date('Y-m-d') ?>"></label><label>au <input type="date" name="au" required max="<?= \App\Support\Heure::date('Y-m-d') ?>"></label><button type="submit" class="cc-btn">Afficher</button></form>
        <div class="cc-puces" id="ccModes" role="group" aria-label="Paiements"><button type="button" data-m="live" aria-pressed="true">Paiements réels</button><button type="button" data-m="sandbox">Paiements d’essai</button></div>
    </div>

    <div class="cc-page" role="tabpanel" id="p-ensemble" aria-labelledby="o-ensemble" hidden>
        <section class="cc-bloc"><header><h2>Le site en cinq chiffres</h2><span class="cc-info" id="ccPeriodeNom"></span></header>
            <div class="cc-tuiles" id="ccTuiles" role="group" aria-label="Courbe affichée"></div>
            <figure class="cc-graphe" id="ccGraphe"></figure></section>
        <section class="cc-bloc cc-lecture"><header><h2>Ce que disent ces chiffres</h2><button type="button" class="cc-btn cc-btn--plein" id="ccAnalyser">Analyser avec l’IA</button></header><ul id="ccPhrases"></ul><div id="ccIa" hidden></div></section>
    </div>

    <div class="cc-page" role="tabpanel" id="p-direct" aria-labelledby="o-direct" hidden>
        <div class="cc-deux">
            <section class="cc-bloc"><header><h2>Sur le site en ce moment</h2><span class="cc-info" id="ccNbEnLigne"></span></header><div class="cc-defile" id="ccEnLigne"></div></section>
            <section class="cc-bloc"><header><h2>Ce qui se passe</h2></header><div class="cc-puces" id="ccFiltres" role="group" aria-label="Filtrer les événements"><button type="button" data-f="" aria-pressed="true">Tout</button><button type="button" data-f="attaque">Attaques</button><button type="button" data-f="connexion">Connexions</button><button type="button" data-f="vente">Ventes</button><button type="button" data-f="contenu">Documents</button><button type="button" data-f="compte">Comptes</button></div><div class="cc-defile" id="ccFil"></div></section>
        </div>
    </div>

    <div class="cc-page" role="tabpanel" id="p-ventes" aria-labelledby="o-ventes" hidden>
        <div class="cc-gros" id="ccVentes"></div>
        <div class="cc-deux">
        <section class="cc-bloc "><header><h2>Formules vendues</h2></header><div id="ccFormules"></div></section>
        <section class="cc-bloc "><header><h2>Ce qui se vend</h2></header><div id="ccTypes"></div></section>
        <section class="cc-bloc "><header><h2>Moyens de paiement</h2></header><div id="ccMoyens"></div></section>
        <section class="cc-bloc "><header><h2>Abonnés</h2><span class="cc-info">en ce moment</span></header><div id="ccAbonnes"></div></section>
        </div>
    </div>

    <!-- D-159 : ce que deviennent les inscrits -->
    <div class="cc-page" role="tabpanel" id="p-parcours" aria-labelledby="o-parcours" hidden>
        <section class="cc-bloc"><header><h2>Suivre une personne</h2><span class="cc-info">pages, recherches, analyses, paiements, dans l’ordre</span></header>
            <input type="search" class="cc-chercher" id="ccQui" placeholder="Nom ou e-mail" aria-label="Nom ou e-mail de la personne" autocomplete="off"><div id="ccQuiListe"></div><div id="ccSuivi" aria-live="polite"></div></section>
        <div class="cc-gros" id="ccPaGros"></div>
        <div class="cc-deux">
        <section class="cc-bloc"><header><h2>Jusqu’où vont les inscrits</h2></header><div id="ccPaEtapes"></div></section>
        <section class="cc-bloc"><header><h2>Derniers inscrits</h2></header><div class="cc-defile" id="ccPaDerniers"></div></section>
        <section class="cc-bloc"><header><h2>Paiements abandonnés</h2></header><div class="cc-defile cc-defile--haut" id="ccPaAbandons"></div></section>
        <section class="cc-bloc"><header><h2>Documents laissés en chemin</h2></header><div class="cc-defile cc-defile--haut" id="ccPaLaisses"></div></section>
        </div>
    </div>

    <div class="cc-page" role="tabpanel" id="p-visiteurs" aria-labelledby="o-visiteurs" hidden>
        <div class="cc-gros" id="ccVisites"></div>
        <div class="cc-deux">
        <section class="cc-bloc "><header><h2>D’où viennent les visiteurs</h2></header><div id="ccSources"></div></section>
        <section class="cc-bloc "><header><h2>Pays</h2></header><div id="ccPays"></div></section>
        <section class="cc-bloc "><header><h2>Première page ouverte</h2></header><div id="ccEntrees"></div></section>
        <section class="cc-bloc "><header><h2>Appareils</h2></header><div id="ccAppareils"></div></section>
        <section class="cc-bloc "><header><h2>Documents créés</h2></header><div id="ccDocs"></div></section>
        </div>
    </div>

    <div class="cc-page" role="tabpanel" id="p-application" aria-labelledby="o-application" hidden>
        <div class="cc-gros" id="ccAppGros"></div>
        <section class="cc-bloc "><header><h2>Appareils par système</h2></header><div id="ccAppSys"></div></section>
        <section class="cc-bloc "><header><h2>Qui a installé l’application</h2></header><div id="ccAppListe"></div>
            <p class="cc-info">Compté seulement quand le navigateur confirme l’installation ou quand l’application est ouverte, jamais sur un clic. Sur iPhone, l’installation apparaît à la première ouverture, et une suppression n’est pas signalée : regardez la dernière ouverture.</p></section>
    </div>

    <!-- D-163 : ce que la recherche d'offres donne vraiment -->
    <div class="cc-page" role="tabpanel" id="p-recherches" aria-labelledby="o-recherches" hidden>
        <div class="cc-gros" id="ccReGros"></div>
        <div class="cc-deux">
        <section class="cc-bloc"><header><h2>Ce que chaque réseau rapporte</h2></header><div id="ccReReseaux"></div></section>
        <section class="cc-bloc"><header><h2>Recherches mal servies</h2><span class="cc-info">sans résultat ou relancées</span></header><div id="ccReFaibles"></div></section>
        <section class="cc-bloc"><header><h2>La recherche automatique</h2><span class="cc-info">sans personne devant l’écran</span></header><div id="ccReCron"></div><div class="cc-defile cc-defile--haut" id="ccReDerniers"></div></section>
        </div>
    </div>

    <div class="cc-page" role="tabpanel" id="p-performances" aria-labelledby="o-performances" hidden>
        <div class="cc-gros" id="ccVitesse"></div>
        <section class="cc-bloc "><header><h2>Les pages les plus lentes</h2><span class="cc-info">à corriger en premier, en haut</span></header><div id="ccLentes"></div></section>
        <section class="cc-bloc "><header><h2>Erreurs à corriger</h2><span class="cc-info">regroupées, la plus récente en haut</span></header><div id="ccFautes"></div></section>
    </div>

    <div class="cc-page" role="tabpanel" id="p-ia" aria-labelledby="o-ia" hidden>
        <div class="cc-gros" id="ccIaGros"></div>
        <section class="cc-bloc "><header><h2>Réussite vue par les utilisateurs</h2><span class="cc-info">une demande compte une fois, même si plusieurs modèles ont été essayés</span></header><div id="ccIaActions"></div></section>
        <div class="cc-deux">
        <section class="cc-bloc "><header><h2>Par usage</h2></header><div id="ccIaServices"></div></section>
        <section class="cc-bloc "><header><h2>Par modèle</h2></header><div id="ccIaModeles"></div></section>
        <section class="cc-bloc "><header><h2>Pourquoi une analyse échoue</h2></header><div id="ccIaRaisons"></div></section>
        <section class="cc-bloc "><header><h2>Par clé</h2></header><div id="ccIaCles"></div></section>
        <section class="cc-bloc "><header><h2>Qui s’en sert le plus</h2></header><div id="ccIaGens"></div></section>
        </div>
        <section class="cc-bloc "><header><h2>Dernières analyses</h2></header><div id="ccIaDernier"></div></section>
    </div>

    <div class="cc-page" role="tabpanel" id="p-securite" aria-labelledby="o-securite" hidden>
        <section class="cc-bloc "><header><h2>Adresses suspectes</h2><span class="cc-info">24 dernières heures</span></header><div id="ccSuspects"></div></section>
        <div class="cc-deux">
        <section class="cc-bloc "><header><h2>Ce que les robots cherchent</h2><span class="cc-info">7 derniers jours</span></header><div id="ccCibles"></div></section>
        <section class="cc-bloc "><header><h2>Adresses bloquées</h2></header><div id="ccBloquees"></div></section>
        </div>
        <div class="cc-deux">
        <section class="cc-bloc"><header><h2>Essais par adresse</h2><span class="cc-info">24 dernières heures</span></header><div id="ccEssaisIp"></div></section>
        <section class="cc-bloc"><header><h2>Essais par e-mail visé</h2><span class="cc-info">24 dernières heures</span></header><div id="ccEssaisCible"></div></section>
        </div>
        <section class="cc-bloc"><header><h2>Dernières connexions</h2></header><div class="cc-defile cc-defile--haut" id="ccConnexions"></div></section>
    </div>

    <div class="cc-page" role="tabpanel" id="p-controles" aria-labelledby="o-controles" hidden>
        <section class="cc-bloc"><header><h2>Rien n’est falsifié ?</h2><button type="button" class="cc-btn" id="ccRecontroler">Contrôler maintenant</button></header><p class="cc-info" id="ccControlesHeure"></p><div id="ccControles"></div></section>
    </div>

    <div class="cc-page" role="tabpanel" id="p-etat" aria-labelledby="o-etat" hidden>
        <section class="cc-bloc"><header><h2>État du site</h2></header><div class="cc-sante" id="ccSante"></div></section>
    </div>
</div>
</div>
<script src="<?= $v('js/ph-commande.js') ?>" defer></script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
<?php adminFooterScripts(); ?>
</body>
</html>
