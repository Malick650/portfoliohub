<?php

use App\Http\Controllers\AccueilDemoController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OAuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PublicFormsController;
use App\Http\Controllers\PublicPagesController;
use App\Http\Controllers\MonerooWebhookController;
use App\Http\Controllers\PublicCvController;
use App\Http\Controllers\PublicPortfolioController;
use App\Http\Controllers\User;
use Illuminate\Support\Facades\Route;

// Temps d'affichage et erreurs vus par le navigateur (D-095) : aucune donnée personnelle, même site seulement
// Le site s'interroge lui-même pour savoir où lire l'adresse des visiteurs (D-096) ; 404 sans son jeton à usage unique.
Route::get('/api/relais', fn (\Illuminate\Http\Request $r) => ($x = \App\Services\Commande\Relais::repondre($r)) ? response()->json($x) : abort(404))->withoutMiddleware('web')->middleware('throttle:30,1');
Route::post('/api/mesure', function (\Illuminate\Http\Request $r) {
    if (in_array($r->headers->get('Sec-Fetch-Site'), [null, 'same-origin'], true)) {
        \App\Services\Commande\Mesures::navigateur($r);
    }

    return response()->noContent();
})->middleware('throttle:40,1');

// Application réellement installée, ouverte ou retirée (D-096)
Route::post('/api/application', function (\Illuminate\Http\Request $r) {
    $ici = in_array($r->headers->get('Sec-Fetch-Site'), [null, 'same-origin'], true);

    return response()->json($ici ? \App\Services\Commande\Installations::signal($r) : ['installee' => false]);
})->middleware('throttle:12,1,oj-application');

// Vrais modèles des cartes (D-105) : une page en affiche beaucoup, leur limite est à part pour ne pas bloquer le reste du site.
Route::get('/modeles/vrai/{type}/{modele}', [\App\Http\Controllers\SeoController::class, 'vrai'])->whereIn('type', ['cv', 'lettre'])->where('modele', '[a-z0-9]+')->middleware('throttle:600,1,modeles');

// Miniatures des vidéos (D-128) : adresse signée par le serveur, limite à part (une page en montre plusieurs).
Route::get('/miniature-video', [\App\Http\Controllers\ImageController::class, 'video'])->withoutMiddleware('web')->middleware('throttle:120,1,mini-video');

// Référencement (D-097) : fichiers des moteurs de recherche et des assistants IA, pages de guide et exemples par métier
Route::middleware('throttle:global')->group(function () {
    Route::get('/robots.txt', [\App\Http\Controllers\SeoController::class, 'robots']);
    Route::get('/sitemap.xml', [\App\Http\Controllers\SeoController::class, 'plan']);
    Route::get('/llms.txt', [\App\Http\Controllers\SeoController::class, 'llms']);
    Route::get('/indexnow.txt', [\App\Http\Controllers\SeoController::class, 'indexnow']);
    Route::get('/exemple-cv/{metier}', [\App\Http\Controllers\SeoController::class, 'metier'])->where('metier', '[a-z-]+');
    Route::get('/offre/{id}-{suite}', [\App\Http\Controllers\SeoController::class, 'offre'])->where(['id' => '[0-9]{1,9}', 'suite' => '[a-z0-9-]*'])->name('offre.publique');
    Route::get('/emploi/{id}-{suite}', [\App\Http\Controllers\SeoController::class, 'offrePartagee'])->where(['id' => '[0-9]{1,9}', 'suite' => '[a-z0-9-]*'])->name('offre.partagee');   // lien « Partager » (D-174)
    Route::get('/telecharger/cv-{metier}-{style}.docx', fn (string $metier, string $style) => app(\App\Http\Controllers\SeoController::class)->word('cv', $metier, $style))
        ->where('metier', '[a-z-]+')->whereIn('style', array_keys(\App\Services\Seo\ModeleWord::STYLES));
    Route::get('/telecharger/lettre-{metier}.docx', fn (string $metier) => app(\App\Http\Controllers\SeoController::class)->word('lettre', $metier))->where('metier', '[a-z-]+');
    Route::get('/modeles', [\App\Http\Controllers\SeoController::class, 'modeles']);
    Route::get('/portfolios', [\App\Http\Controllers\SeoController::class, 'portfolios'])->name('portfolios.publics');
    Route::get('/{cle}', [\App\Http\Controllers\SeoController::class, 'guide'])->whereIn('cle', \App\Services\Seo\Guides::CLES);
    Route::get('/offres-d-emploi/{pays}', [\App\Http\Controllers\SeoController::class, 'pays'])->whereIn('pays', \App\Services\Seo\PaysEmploi::cles());
    Route::get('/guide', fn () => response()->view('public.guide-utilisation', ['cle' => 'guide']));
    Route::get('/guides', [\App\Http\Controllers\SeoController::class, 'sommaire']);
    // Adresses que l'on tape de mémoire
    foreach (['connexion' => 'login', 'inscription' => 'register', 'mot-de-passe-oublie' => 'forgot-password',
        'creation-cv' => 'creer-un-cv', 'creation-de-cv' => 'creer-un-cv', 'creer-cv' => 'creer-un-cv', 'creation-portfolio' => 'creer-un-portfolio', 'creation-de-portfolio' => 'creer-un-portfolio', 'creer-portfolio' => 'creer-un-portfolio',
        'creation-site' => 'creer-un-site-web', 'creation-de-site' => 'creer-un-site-web', 'creer-un-site' => 'creer-un-site-web', 'creer-site' => 'creer-un-site-web', 'creation-lettre-de-motivation' => 'lettre-de-motivation', 'creer-une-lettre-de-motivation' => 'lettre-de-motivation',
        'offre-d-emploi' => 'offres-d-emploi', 'offres-emploi' => 'offres-d-emploi', 'emploi' => 'offres-d-emploi'] as $fr => $vers) {
        Route::permanentRedirect('/' . $fr, '/' . $vers);
    }
});

Route::middleware('throttle:global')->group(function () {
    Route::get('/', [PublicPagesController::class, 'page'])->defaults('script', 'pub_accueil')->name('home');
    Route::get('/bloque', [PublicPagesController::class, 'page'])->defaults('script', 'pub_bloque')->name('blocked');
    Route::get('/cgu', [PublicPagesController::class, 'page'])->defaults('script', 'pub_cgu');
    Route::get('/confidentialite', [PublicPagesController::class, 'page'])->defaults('script', 'pub_confidentialite');
    Route::get('/mentions-legales', [PublicPagesController::class, 'page'])->defaults('script', 'pub_mentions_legales');
    Route::get('/support', fn () => redirect('/utilisateur/support'));
    Route::get('/template/{template}', [PublicPagesController::class, 'page'])->defaults('script', 'pub_template_preview')->where('template', '[0-9A-Za-z%_\\-]+');
    Route::get('/template/{template}/demo', [PublicPagesController::class, 'page'])->defaults('script', 'pub_template_preview')->defaults('demo', '1')->where('template', '[0-9A-Za-z%_\\-]+');
    Route::get('/modeles/cv/apercu/{slug}', [PublicPagesController::class, 'page'])->defaults('script', 'pub_cv_template_public_preview')->where('slug', '[0-9A-Za-z%_\\-]+');
    // Démonstrations de la page d'accueil (D-058) : vrais écrans isolés, montrés dans des iframes
    Route::get('/accueil/demo/cv/apercu/{slug}', [AccueilDemoController::class, 'cvApercu'])->where('slug', '[0-9A-Za-z_\\-]+');
    Route::get('/accueil/demo/cv/style/{cle}', [AccueilDemoController::class, 'cvStyle'])->where('cle', '[0-9a-z_]+');
    Route::get('/accueil/demo/lettre/apercu', [AccueilDemoController::class, 'lettreApercu']);
    Route::get('/accueil/demo/{ecran}', [AccueilDemoController::class, 'ecran'])->whereIn('ecran', \App\Services\Accueil\Ecrans::LISTE);
});

// ── Pages publiques des portfolios ─────────────────────────────────────────────────────────────
Route::middleware('throttle:global')->group(function () {
    Route::get('/portfolio/{slug}', [PublicPortfolioController::class, 'show'])->where('slug', '[A-Za-z0-9_\-]+')->name('portfolio.public');
    Route::get('/cv/{slug}', [PublicCvController::class, 'show'])->where('slug', '[A-Za-z0-9_\-]+')->name('cv.public');
    Route::get('/portfolio-preview/{slug}', [PublicPortfolioController::class, 'show'])->where('slug', '[A-Za-z0-9_\-]+');
});

// Mise à jour en direct des liens publics (CV / portfolio) : ouverte aux visiteurs, limite de débit à part
// (le « throttle:global » des pages ne doit pas être consommé par la surveillance toutes les quelques secondes).
Route::get('/api/live/version', [PublicPagesController::class, 'api'])->defaults('script', 'pub_api_live_version')->middleware('throttle:240,1');

// Formulaires publics des portfolios (pas de session visiteur : pas de CSRF, mais limitation de débit stricte)
Route::post('/api/portfolio/contact', [PublicFormsController::class, 'contact'])->middleware(['throttle:public-forms', 'anti.doublon:10', \App\Http\Middleware\LimitRequestSize::class.':64']);
Route::post('/api/portfolio/newsletter', [PublicFormsController::class, 'newsletter'])->middleware(['throttle:public-forms', 'anti.doublon:10', \App\Http\Middleware\LimitRequestSize::class.':64']);

// Webhook Moneroo (signature HMAC vérifiée, pas de CSRF)
Route::post('/webhooks/moneroo', MonerooWebhookController::class)->middleware(['throttle:120,1', \App\Http\Middleware\LimitRequestSize::class.':512'])->name('webhooks.moneroo');
Route::post('/webhooks/fedapay', \App\Http\Controllers\FedapayWebhookController::class)->middleware(['throttle:120,1', \App\Http\Middleware\LimitRequestSize::class.':512'])->name('webhooks.fedapay');

// Application installable (PWA) : description lue par le navigateur ; programme d'arrière-plan et icônes = fichiers de public/.
// Retour de Moneroo vers l'application installée : sans connexion (le téléphone peut l'ouvrir dans son navigateur), page neutre (D-071).
Route::get('/paiement/retour-application', [User\PaymentPagesController::class, 'retourApplication'])->middleware('throttle:60,1')->name('paiement.retour-app');
// Photos envoyées (D-081) : version légère, fabriquée à la première demande ; ensuite le serveur web la donne sans passer par ici.
Route::get('/uploads/{fichier}', [\App\Http\Controllers\ImageController::class, 'afficher'])->where('fichier', '.+\.(?:jpe?g|png|JPE?G|PNG)')->withoutMiddleware('web')->name('image.legere');
Route::get('/favicon.ico', [\App\Http\Controllers\ApplicationController::class, 'favicon'])->withoutMiddleware('web')->middleware('throttle:240,1')->name('application.favicon');
Route::get('/marque/{fichier}', [\App\Http\Controllers\ApplicationController::class, 'marque'])->where('fichier', '[a-z0-9\-]+\.(?:png|jpg)')->withoutMiddleware('web')->middleware('throttle:240,1')->name('application.marque');
Route::get('/manifest.webmanifest', [\App\Http\Controllers\ApplicationController::class, 'manifeste'])->middleware('throttle:120,1')->name('application.manifeste');

// Détecteur d'opportunités, lot 6 (§ 12) : dépôt d'offres par les recruteurs (sans compte) et réception WhatsApp de l'administrateur
Route::middleware('throttle:global')->group(function () {
    Route::get('/publier-une-offre', [\App\Http\Controllers\DepotOffreController::class, 'formulaire']);
    Route::post('/publier-une-offre', [\App\Http\Controllers\DepotOffreController::class, 'deposer'])->middleware('throttle:10,1');   // envoi répété : même réponse, voir le contrôleur
    Route::post('/publier-une-offre/fichier', [\App\Http\Controllers\DepotOffreController::class, 'fichier'])->middleware(['throttle:10,1', \App\Http\Middleware\LimitRequestSize::class.':10752']);
    Route::post('/publier-une-offre/analyser', [\App\Http\Controllers\DepotOffreController::class, 'analyser'])->middleware('throttle:60,1');
    Route::get('/recruteur/{jeton}', [\App\Http\Controllers\DepotOffreController::class, 'recruteur'])->where('jeton', '[A-Za-z0-9]{32}');
    Route::post('/recruteur/{jeton}/retirer', [\App\Http\Controllers\DepotOffreController::class, 'retirer'])->where('jeton', '[A-Za-z0-9]{32}')->middleware('throttle:30,1');
    Route::post('/recruteur/{jeton}/relation', [\App\Http\Controllers\DepotOffreController::class, 'demander'])->where('jeton', '[A-Za-z0-9]{32}')->middleware('throttle:30,1');
});
Route::get('/webhooks/whatsapp', [\App\Http\Controllers\WhatsAppController::class, 'cloudVerifier'])->middleware('throttle:60,1');
Route::post('/webhooks/whatsapp', [\App\Http\Controllers\WhatsAppController::class, 'cloudRecevoir'])->middleware('throttle:240,1');
Route::post('/interne/whatsapp/message', [\App\Http\Controllers\WhatsAppController::class, 'pontMessage'])->middleware('throttle:240,1');
// La page des offres fait avancer la file des recherches (D-086) : adresse signée, sans session.
Route::post('/interne/opportunites/avancer', fn () => response()->json(['ok' => \App\Services\Opportunites\Orchestration\Chasse::avancer()])->header('Cache-Control', 'no-store'))
    ->withoutMiddleware('web')->middleware(['signed:relative', 'throttle:40,1'])->name('opportunites.avancer');
Route::post('/interne/whatsapp/etat', [\App\Http\Controllers\WhatsAppController::class, 'pontEtat'])->middleware('throttle:240,1');

// ── Invités ────────────────────────────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware(['throttle:login', 'anti.robot'])->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware(['throttle:register', 'anti.robot', 'anti.doublon:10', \App\Http\Middleware\LimitRequestSize::class.':64'])->name('register.store');
    Route::get('/verify-email', [RegisterController::class, 'verifyForm'])->name('register.verify');
    Route::post('/verify-email', [RegisterController::class, 'verify'])->middleware(['une.a.la.fois:code', 'throttle:otp'])->name('register.verify.store');
    Route::post('/verify-email/resend', [RegisterController::class, 'resend'])->middleware('throttle:forgot')->name('register.resend');

    Route::get('/forgot-password', [PasswordResetController::class, 'forgotForm'])->name('password.forgot');
    Route::post('/forgot-password', [PasswordResetController::class, 'forgot'])->middleware(['throttle:forgot', 'anti.robot'])->name('password.forgot.store');
    Route::get('/verify-reset', [PasswordResetController::class, 'verifyForm'])->name('password.verify');
    Route::post('/verify-reset', [PasswordResetController::class, 'verify'])->middleware(['une.a.la.fois:code', 'throttle:otp'])->name('password.verify.store');
    Route::get('/reset-password', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware(['une.a.la.fois:code', 'throttle:otp'])->name('password.reset.store');

    // Limites : un robot ne peut pas enchaîner les essais de connexion Google / Facebook (audit du 20/12/2026).
    // Case « Je ne suis pas un robot » d'abord (D-167) : la page envoie sa réponse en POST ; un lien ouvert directement y renvoie.
    Route::get('/auth/{provider}', [OAuthController::class, 'redirect'])->where('provider', 'google|facebook')->middleware(['throttle:20,1', 'anti.robot'])->name('oauth.redirect');
    Route::post('/auth/{provider}', [OAuthController::class, 'redirect'])->where('provider', 'google|facebook')->middleware(['throttle:20,1', 'anti.robot'])->name('oauth.demarrer');
    Route::get('/auth/{provider}/callback', [OAuthController::class, 'callback'])->where('provider', 'google|facebook')->middleware('throttle:20,1')->name('oauth.callback');
    // Confirmation avant de créer un compte (ou de relier un compte existant) avec Google / Facebook.
    Route::get('/auth/confirmer', [OAuthController::class, 'confirmer'])->middleware('throttle:60,1')->name('oauth.confirmer');
    Route::post('/auth/confirmer', [OAuthController::class, 'valider'])->middleware(['throttle:register', 'anti.doublon:10', \App\Http\Middleware\LimitRequestSize::class.':16'])->name('oauth.valider');
});

// La déconnexion est en POST + CSRF (l'ancien GET /logout permettait de déconnecter quelqu'un via une simple image).
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
// Deuxième vérification des administrateurs (D-188) : 404 pour tout autre compte.
Route::middleware(['auth', 'throttle:30,1'])->prefix('admin-verification')->controller(\App\Http\Controllers\Auth\DoubleAdminController::class)->group(function () {
    Route::get('/', 'page')->name('admin.double');
    Route::post('/envoyer', 'envoyer')->middleware('une.a.la.fois:code');
    Route::post('/entrer', 'entrer')->middleware('une.a.la.fois:code');
    Route::post('/defi', 'defi');
    Route::post('/ajouter', 'ajouter');
    Route::post('/retirer', 'retirer');
    Route::post('/secours', 'secours');
    Route::post('/plus-tard', 'plusTard');
});
// Un lien ou un favori « /logout » (GET) ne déconnecte pas (protection CSRF) mais n'affiche plus d'erreur 405.
Route::get('/logout', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));
// « /admin » seul : tableau de bord de l'administration (administrateur), page de connexion (visiteur, retour ici ensuite) ; reste caché (404) pour les autres comptes.
Route::get('/admin', function () {
    if (! auth()->check()) {
        return redirect()->guest(route('login'));
    }
    abort_unless(auth()->user()->isAdmin(), 404);

    return redirect()->route('admin.dashboard');
});

// ── Espace utilisateur ─────────────────────────────────────────────────────────────────────────
// « visiteur » : sans compte, les pages CV / portfolio / lettres / offres ouvrent un compte visiteur (D-040) ;
// « visiteur.limites » : un compte visiteur n'a accès qu'à App\Support\Visiteur::ALLOWED, le reste demande un vrai compte.
Route::middleware(['visiteur', 'auth', 'visiteur.limites', 'throttle:api'])->group(function () {
    Route::get('/utilisateur/dashboard', User\DashboardController::class)->name('dashboard');
    Route::get('/dashboard', fn () => redirect()->route('dashboard'));

    Route::get('/utilisateur/portfolios', [User\PortfolioController::class, 'index'])->name('portfolios');
    Route::get('/utilisateur/portfolios/{id}/edit', [User\PortfolioController::class, 'index'])->whereNumber('id')->name('portfolios.edit');
    Route::post('/api/utilisateur/portfolio/save', [User\PortfolioApiController::class, 'save'])->middleware(['une.a.la.fois:portfolio', 'throttle:60,1']);
    Route::post('/api/utilisateur/portfolio/ai/suggest', [User\PortfolioAiController::class, 'suggest'])->middleware(['plan.droit:texte_ia', 'throttle:15,10', \App\Http\Middleware\LimitRequestSize::class.':64']);
    Route::get('/api/utilisateur/portfolio/check-slug', [User\PortfolioApiController::class, 'checkSlug']);
    Route::post('/api/utilisateur/portfolio/rename', [User\PortfolioApiController::class, 'rename'])->middleware(['throttle:60,1', \App\Http\Middleware\LimitRequestSize::class.':16']);
    Route::post('/api/utilisateur/portfolio/delete', [User\PortfolioApiController::class, 'delete'])->middleware(['throttle:20,1', \App\Http\Middleware\LimitRequestSize::class.':16']);
    Route::post('/api/utilisateur/portfolio/upload-media', [User\PortfolioApiController::class, 'uploadMedia'])->middleware('throttle:uploads');

    Route::get('/utilisateur/cv', [User\CvController::class, 'index'])->name('cv');
    Route::get('/utilisateur/cv/{id}/edit', [User\CvController::class, 'index'])->whereNumber('id')->name('cv.edit');
    Route::post('/api/utilisateur/cv/save', [User\CvApiController::class, 'save'])->middleware(['une.a.la.fois:cv', 'throttle:120,1']);   // enregistrement automatique (D-036)
    // CV Studio (v54) : aperçu en direct du vrai modèle, renommer, dupliquer.
    Route::post('/api/utilisateur/cv/preview', [User\CvApiController::class, 'preview'])->middleware(['throttle:600,1', \App\Http\Middleware\LimitRequestSize::class.':1536']);
    Route::post('/api/utilisateur/cv/rename', [User\CvApiController::class, 'rename'])->middleware(['throttle:60,1', \App\Http\Middleware\LimitRequestSize::class.':16']);
    Route::post('/api/utilisateur/cv/delete', [User\CvApiController::class, 'delete'])->middleware(['throttle:20,1', \App\Http\Middleware\LimitRequestSize::class.':16']);
    Route::post('/api/utilisateur/cv/duplicate', [User\CvApiController::class, 'duplicate'])->middleware(['une.a.la.fois:cv', 'throttle:20,1', 'anti.doublon', \App\Http\Middleware\LimitRequestSize::class.':16']);
    // Lot B (D-036) : enregistrement automatique ; les contrôles d'abonnement ont lieu au téléchargement.
    Route::post('/api/utilisateur/cv/download', [User\CvApiController::class, 'download'])->middleware(['une.a.la.fois:cv', 'throttle:30,1', \App\Http\Middleware\LimitRequestSize::class.':16']);
    // Assistant IA de l'éditeur : traduction du texte et suggestions de rédaction (limites strictes : appels payants côté fournisseur).
    Route::post('/api/utilisateur/cv/ai/translate', [User\CvAiController::class, 'translate'])->middleware(['plan.droit:traduction', 'throttle:6,10', \App\Http\Middleware\LimitRequestSize::class.':512']);
    Route::get('/api/utilisateur/cv/ui/{lang}', [User\CvAiController::class, 'ui'])->where('lang', '[a-z]{2}')->middleware('throttle:20,10');
    Route::get('/api/utilisateur/cv/choix', [User\CvAiController::class, 'choix'])->middleware('throttle:60,1');
    Route::get('/api/utilisateur/cv/offres', [User\CvAiController::class, 'offres'])->middleware('throttle:60,1');
    Route::post('/api/utilisateur/cv/offre-import', [User\CvAiController::class, 'offreImport'])->middleware(['plan.droit:extraction', 'throttle:20,10', \App\Http\Middleware\LimitRequestSize::class.':10752']);
    Route::post('/api/utilisateur/cv/ai/adapt', [User\CvAiController::class, 'adapt'])->middleware(['plan.droit:adaptation', 'throttle:8,10', \App\Http\Middleware\LimitRequestSize::class.':512']);
    Route::get('/api/utilisateur/assistant', User\AssistantController::class)->middleware('throttle:60,1');
    Route::post('/api/utilisateur/assistant', User\AssistantController::class)->middleware(['throttle:12,1', \App\Http\Middleware\LimitRequestSize::class.':12']);
    Route::get('/api/utilisateur/suggestions-metier', User\SuggestionController::class)->middleware('throttle:60,1');
    Route::post('/api/utilisateur/suggestions-metier', User\SuggestionController::class)->middleware(['plan.droit:texte_ia', 'throttle:10,10', \App\Http\Middleware\LimitRequestSize::class.':4']);
    Route::post('/api/utilisateur/cv/ai/suggest', [User\CvAiController::class, 'suggest'])->middleware(['plan.droit:texte_ia', 'throttle:15,10', \App\Http\Middleware\LimitRequestSize::class.':512']);

    Route::post('/api/utilisateur/collaborateurs/add', [User\CollaboratorController::class, 'add'])->middleware(['throttle:30,1', 'anti.doublon']);
    Route::get('/api/utilisateur/collaborateurs/list', [User\CollaboratorController::class, 'list']);
    Route::post('/api/utilisateur/collaborateurs/remove', [User\CollaboratorController::class, 'remove']);
    Route::post('/api/utilisateur/collaborateurs/update', [User\CollaboratorController::class, 'update']);

    // Lettres de motivation : pages, enregistrement, aperçu en direct, assistant IA (docs/LETTRES.md).
    Route::get('/utilisateur/lettres', [User\LetterController::class, 'index'])->name('lettres');
    Route::get('/utilisateur/lettres/modele/{key}', [User\LetterController::class, 'template'])->where('key', '[a-z]+')->middleware('throttle:120,1')->name('lettres.modele');
    Route::get('/utilisateur/lettres/{id}/edit', [User\LetterController::class, 'edit'])->whereNumber('id')->name('lettres.edit');
    Route::get('/utilisateur/lettres/{id}/preview', [User\LetterController::class, 'preview'])->whereNumber('id')->name('lettres.preview');
    Route::get('/utilisateur/lettres/{id}/print', [User\LetterController::class, 'print'])->whereNumber('id')->name('lettres.print');
    Route::post('/api/utilisateur/lettres/create', [User\LetterApiController::class, 'create'])->middleware(['une.a.la.fois:lettre', 'plan.droit:lettre_creation', 'throttle:20,1', 'anti.doublon', \App\Http\Middleware\LimitRequestSize::class.':16']);
    Route::post('/api/utilisateur/lettres/preview', [User\LetterApiController::class, 'preview'])->middleware(['throttle:600,1', \App\Http\Middleware\LimitRequestSize::class.':384']);
    // Moteur de recherche d'offres (base locale immédiate, puis collecte SerpApi limitée par utilisateur)
    Route::post('/api/utilisateur/offres/alerte', [User\JobSearchController::class, 'accepterAlerte'])->middleware('throttle:10,1,oj-offres-alerte-post');
    Route::get('/api/utilisateur/offres/recherche', [User\JobSearchController::class, 'search'])->middleware('throttle:60,1,oj-offres-recherche-get');
    Route::post('/api/utilisateur/offres/collecte', [User\JobSearchController::class, 'collect'])->middleware(['plan.droit:offres_temps_reel', 'throttle:12,1,oj-offres-collecte-post']);
    Route::get('/api/utilisateur/offres/enregistrees', [User\JobSearchController::class, 'saved'])->middleware('throttle:60,1,oj-offres-enregistrees-get');
    Route::get('/api/utilisateur/offres/recommandees', [User\JobSearchController::class, 'recommended'])->middleware('throttle:30,1,oj-offres-recommandees-get');
    Route::get('/api/utilisateur/offres/compatibilite/{id}', [User\JobSearchController::class, 'compatibilite'])->whereNumber('id')->middleware('throttle:120,1,oj-offres-compat-get');
    Route::get('/api/utilisateur/offres/detail/{id}', [User\JobSearchController::class, 'detail'])->whereNumber('id')->middleware('throttle:120,1,oj-offres-detail-get');
    // Détecteur d'opportunités (§ 13.1) : état des chasses, « Chercher plus loin », historique des recherches
    Route::get('/api/utilisateur/opportunites/chasse/{id}', [User\OpportunitesController::class, 'etat'])->where('id', '[0-9A-Za-z]{26}')->middleware('throttle:150,1,oj-opportunites-chasse-get');
    Route::post('/api/utilisateur/opportunites/plus', [User\OpportunitesController::class, 'plus'])->middleware(['plan.droit:offres_temps_reel', 'throttle:6,1,oj-opportunites-plus-post']);
    Route::get('/api/utilisateur/opportunites/historique', [User\OpportunitesController::class, 'historique'])->middleware('throttle:30,1,oj-opportunites-historique-get');
    Route::delete('/api/utilisateur/opportunites/historique', [User\OpportunitesController::class, 'viderHistorique'])->middleware('throttle:40,1,oj-opportunites-historique-delete');
    Route::get('/api/utilisateur/opportunites/profil', [User\OpportunitesController::class, 'profil'])->middleware('throttle:30,1,oj-opportunites-profil-get');
    Route::put('/api/utilisateur/opportunites/profil', [User\OpportunitesController::class, 'modifierProfil'])->middleware('throttle:20,1,oj-opportunites-profil-put');
    Route::delete('/api/utilisateur/opportunites/profil', [User\OpportunitesController::class, 'viderProfil'])->middleware('throttle:10,1,oj-opportunites-profil-delete');
    Route::post('/api/utilisateur/opportunites/suggestion/masquer', [User\OpportunitesController::class, 'masquerSuggestion'])->middleware('throttle:20,1,oj-opportunites-suggestion-masquer-post');
    Route::get('/api/utilisateur/opportunites/alertes', [User\OpportunitesController::class, 'alertes'])->middleware('throttle:30,1,oj-opportunites-alertes-get');
    Route::post('/api/utilisateur/opportunites/alertes/lues', [User\OpportunitesController::class, 'alertesLues'])->middleware('throttle:30,1,oj-opportunites-alertes-lues-post');
    Route::get('/api/utilisateur/opportunites/relations', [User\OpportunitesController::class, 'relations'])->middleware('throttle:30,1,oj-opportunites-relations-get');
    Route::post('/api/utilisateur/opportunites/relations/{id}', [User\OpportunitesController::class, 'repondreRelation'])->whereNumber('id')->middleware('throttle:20,1,oj-opportunites-relations-post');
    Route::post('/api/utilisateur/lettres/ai/rewrite', [User\LetterApiController::class, 'rewrite'])->middleware(['plan.droit:lettre_ia', 'throttle:30,10', \App\Http\Middleware\LimitRequestSize::class.':32']);
    Route::post('/api/utilisateur/lettres/ai/translate', [User\LetterApiController::class, 'translate'])->middleware(['plan.droit:traduction', 'throttle:6,10', \App\Http\Middleware\LimitRequestSize::class.':64']);
    Route::post('/api/utilisateur/lettres/ai/generate', [User\LetterApiController::class, 'generate'])->middleware(['plan.droit:lettre_ia', 'throttle:15,10', \App\Http\Middleware\LimitRequestSize::class.':128']);
    Route::post('/api/utilisateur/lettres/cv-import', [User\LetterApiController::class, 'cvImport'])->middleware(['throttle:20,1', \App\Http\Middleware\LimitRequestSize::class.':10752']);
Route::post('/api/utilisateur/lettres/photo', [User\LetterApiController::class, 'photo'])->middleware(['throttle:20,1', \App\Http\Middleware\LimitRequestSize::class.':1024']);
    Route::get('/api/utilisateur/lettres/offres', [User\LetterApiController::class, 'offers'])->middleware('throttle:60,1');
    Route::get('/api/utilisateur/lettres/offres/{id}', [User\LetterApiController::class, 'offer'])->whereNumber('id')->middleware('throttle:60,1');
    Route::get('/api/utilisateur/lettres/cv/{id}', [User\LetterApiController::class, 'cv'])->whereNumber('id')->middleware('throttle:60,1');
    Route::post('/api/utilisateur/lettres/{id}/save', [User\LetterApiController::class, 'save'])->whereNumber('id')->middleware(['throttle:120,1', \App\Http\Middleware\LimitRequestSize::class.':384']);
    Route::post('/api/utilisateur/lettres/{id}/rename', [User\LetterApiController::class, 'rename'])->whereNumber('id')->middleware(['throttle:60,1', \App\Http\Middleware\LimitRequestSize::class.':16']);
    Route::post('/api/utilisateur/lettres/{id}/duplicate', [User\LetterApiController::class, 'duplicate'])->whereNumber('id')->middleware(['une.a.la.fois:lettre', 'throttle:20,1', 'anti.doublon', \App\Http\Middleware\LimitRequestSize::class.':16']);
    Route::post('/api/utilisateur/lettres/{id}/delete', [User\LetterApiController::class, 'destroy'])->whereNumber('id')->middleware(['throttle:30,1', \App\Http\Middleware\LimitRequestSize::class.':16']);

    Route::middleware(['throttle:payments', 'anti.doublon'])->group(function () {
        Route::post('/utilisateur/paiement/init', [User\PaymentController::class, 'initSubscription']);
        Route::post('/api/utilisateur/payer/init', [User\PaymentController::class, 'initPortfolio']);
        Route::post('/api/utilisateur/payer_cv/init', [User\PaymentController::class, 'initCv']);
        Route::post('/api/utilisateur/service/init', [User\PaymentController::class, 'initService']);   // vérification et abandon : ceux de payer_cv (même table)
    });
    // D-059 : vérifications du suivi séparées des lancements (le suivi seul dépasserait 10 requêtes par minute).
    Route::middleware('throttle:payments-verify')->group(function () {
        Route::post('/utilisateur/paiement/verify', [User\PaymentController::class, 'verifySubscription']);
        Route::post('/utilisateur/paiement/abandon', [User\PaymentController::class, 'abandonSubscription']);
        Route::post('/api/utilisateur/payer/verify', [User\PaymentController::class, 'verifyPortfolio']);
        Route::post('/api/utilisateur/payer/abandon', [User\PaymentController::class, 'abandonPortfolio']);
        Route::post('/api/utilisateur/payer_cv/verify', [User\PaymentController::class, 'verifyCv']);
        Route::post('/api/utilisateur/payer_cv/abandon', [User\PaymentController::class, 'abandonCv']);
    });


    // Paramètres du compte, offres d'emploi, aperçus et impression des CV (logique portée de l'ancien site)
    Route::get('/utilisateur/parametres', [PublicPagesController::class, 'page'])->defaults('script', 'user_parametres')->name('settings');
    Route::middleware('throttle:20,1')->group(function () {
        Route::post('/api/utilisateur/parametres/update-profile', [PublicPagesController::class, 'api'])->defaults('script', 'user_api_update_profile');
        Route::post('/api/utilisateur/parametres/update-password', [PublicPagesController::class, 'api'])->defaults('script', 'user_api_update_password');
        Route::post('/api/utilisateur/parametres/upload-avatar', [PublicPagesController::class, 'api'])->defaults('script', 'user_api_upload_avatar');
        Route::post('/api/utilisateur/parametres/remove-avatar', [PublicPagesController::class, 'api'])->defaults('script', 'user_api_remove_avatar');
        Route::post('/api/utilisateur/parametres/delete-account', [PublicPagesController::class, 'api'])->defaults('script', 'user_api_delete_account');
    });
    Route::get('/utilisateur/offres-emploi', [PublicPagesController::class, 'page'])->defaults('script', 'user_offres_emploi')->name('offres');
    Route::post('/api/utilisateur/offres-emploi/{action}', [PublicPagesController::class, 'api'])->defaults('script', 'user_api_offres')->where('action', '[a-z\\-_]+')->middleware('throttle:60,1');
    Route::get('/utilisateur/cv/{cv_id}/preview', [PublicPagesController::class, 'page'])->defaults('script', 'user_cv_preview')->whereNumber('cv_id');
    Route::get('/utilisateur/cv/preview-template/{slug}', [PublicPagesController::class, 'page'])->defaults('script', 'user_cv_template_preview')->where('slug', '[0-9A-Za-z%_\\-]+');

    Route::get('/utilisateur/abonnement', [User\BillingPagesController::class, 'subscription'])->name('subscription');
    Route::get('/utilisateur/transactions', [User\BillingPagesController::class, 'transactions'])->name('transactions');

    Route::get('/utilisateur/paiement', [User\PaymentPagesController::class, 'subscription']);
    Route::post('/utilisateur/paiement', [User\PaymentPagesController::class, 'activateFree']);
    Route::get('/utilisateur/paiement/retour', [User\PaymentPagesController::class, 'subscription'])->name('subscription.retour');
    // D-059 : adresse de retour donnée à Moneroo (fenêtre d'ordinateur ou onglet de téléphone) ; ne décide jamais du statut.
    Route::get('/utilisateur/paiement/fin/{mode}', [User\PaymentPagesController::class, 'fin'])->where('mode', 'fenetre|onglet')->name('paiement.fin');
    Route::get('/utilisateur/paiement/{id}', [User\PaymentPagesController::class, 'subscription'])->whereNumber('id');
    // D-098 : plan conseillé avant un paiement à l'unité (réponse de la personne, puis retour une fois l'abonnement payé).
    Route::post('/api/utilisateur/conseil-abonnement', [User\PaymentPagesController::class, 'conseil'])->middleware(['throttle:60,1,oj-conseil', \App\Http\Middleware\LimitRequestSize::class.':4']);
    Route::get('/utilisateur/apres-abonnement/{type}/{id}', [User\PaymentPagesController::class, 'apresAbonnement'])->where('type', 'cv|portfolio')->whereNumber('id');
    Route::get('/utilisateur/payer/{slug}', [User\PaymentPagesController::class, 'portfolio'])->where('slug', '[A-Za-z0-9_\-%]+')->name('payer');
    Route::get('/utilisateur/payer/{slug}/retour', [User\PaymentPagesController::class, 'portfolio'])->where('slug', '[A-Za-z0-9_\-%]+')->name('payer.retour');
    Route::get('/utilisateur/service/{code}', [User\PaymentPagesController::class, 'service'])->where('code', '[a-z]{3,20}')->name('service');
    Route::get('/utilisateur/payer_cv/{slug}', [User\PaymentPagesController::class, 'cv'])->where('slug', '[A-Za-z0-9_\-%]+')->name('payer_cv');
    Route::get('/utilisateur/payer_cv/{slug}/retour', [User\PaymentPagesController::class, 'cv'])->where('slug', '[A-Za-z0-9_\-%]+')->name('payer_cv.retour');

    Route::get('/utilisateur/notifications', [User\NotificationController::class, 'index'])->name('notifications');
    Route::get('/api/utilisateur/live/summary', [User\LiveController::class, 'summary'])->withoutMiddleware('throttle:api')->middleware('throttle:direct');
    Route::get('/api/utilisateur/notifications/count', [User\NotificationController::class, 'count'])->withoutMiddleware('throttle:api')->middleware('throttle:direct');
    Route::post('/api/utilisateur/notifications/preferences', [User\NotificationController::class, 'preference']);
    Route::post('/api/utilisateur/notifications/mark-read', [User\NotificationController::class, 'markRead']);
    Route::post('/api/utilisateur/notifications/paiement/masquer', [User\NotificationController::class, 'hidePayment']);
    Route::get('/utilisateur/support', [User\SupportController::class, 'index'])->name('support');
    Route::get('/api/utilisateur/support/messages', [User\SupportController::class, 'messages'])->withoutMiddleware('throttle:api')->middleware('throttle:direct');
    Route::post('/api/utilisateur/support/send', [User\SupportController::class, 'send'])->middleware(['throttle:20,1', 'anti.doublon']);
    Route::get('/utilisateur/support/fichier/{id}/{index}', [User\SupportController::class, 'file'])->where(['id' => '[0-9]+', 'index' => '[0-9]+'])->middleware('throttle:120,1')->name('support.file');

    Route::get('/utilisateur/stats', [User\StatsController::class, 'page'])->name('stats');
    Route::get('/utilisateur/stats-ajax', [User\StatsController::class, 'ajax'])->middleware('throttle:60,1,oj-stats');
    Route::get('/api/utilisateur/dashboard-stats', [User\StatsController::class, 'dashboardStats']);
    Route::get('/utilisateur/social', [User\StatsController::class, 'social'])->name('social');
    Route::post('/api/utilisateur/portfolio/like', [User\StatsController::class, 'like'])->middleware('throttle:60,1');

    Route::get('/template/{template}/preview/{portfolio_id}', [PublicPagesController::class, 'page'])->defaults('script', 'pub_template_preview')->defaults('preview', '1')->where('template', '[0-9A-Za-z%_\\-]+')->whereNumber('portfolio_id');
    Route::post('/template/{template}/live', [PublicPagesController::class, 'page'])->defaults('script', 'pub_template_preview')->defaults('live', '1')->where('template', '[0-9A-Za-z%_\\-]+')->middleware('throttle:600,1');
    Route::get('/api/offres-emploi/live', [PublicPagesController::class, 'api'])->defaults('script', 'pub_api_offres_live');
    Route::post('/api/ai/extract', [PublicPagesController::class, 'api'])->defaults('script', 'pub_api_ai_extract')->middleware(['plan.droit:import_ia', 'throttle:30,10']);
    Route::get('/api/ai/extract/progress', [User\AiProgressController::class, 'show'])->middleware('throttle:120,1');

});

// ── Administration (portée depuis l'ancien site) ───────────────────────────────────────────────
// D-059 : administration en direct des paiements (empreinte seulement), réservée au droit « historique des paiements ».
Route::get('/api/admin/direct/{page}', [\App\Http\Controllers\Admin\AdminLiveController::class, 'version'])->where('page', '[a-z-]+')
    ->middleware(['auth', 'admin', 'throttle:120,1']);
Route::get('/api/admin/paiements/version', [\App\Http\Controllers\Admin\PaiementsLiveController::class, 'version'])
    ->middleware(['auth', 'admin', 'can.admin:payment-history', 'throttle:120,1']);
// D-144 : prix, quantité et modifications des services vendus à l'unité.
Route::post('/api/admin/subscriptions/services', \App\Http\Controllers\Admin\TarifsController::class)->middleware(['auth', 'admin', 'can.admin:subscriptions', 'throttle:30,1']);
// D-145 : e-mails automatiques, une case par sorte.
Route::post('/api/admin/subscriptions/courriels', \App\Http\Controllers\Admin\EnvoisAutoController::class)->middleware(['auth', 'admin', 'can.admin:subscriptions', 'throttle:60,1']);
// D-103 : devise des montants de l'administration (affichage seulement).
Route::post('/api/admin/devise', \App\Http\Controllers\Admin\DeviseController::class)->middleware(['auth', 'admin', 'throttle:30,1']);
require __DIR__ . '/admin_legacy.php';

// Reçu de paiement : PDF produit par le serveur (utilisateur et administrateur) et contrôle public d'un code (D-096).
Route::get('/recu/{kind}/{id}.pdf', [\App\Http\Controllers\RecuController::class, 'telecharger'])->where(['kind' => 'abonnement|portfolio|cv', 'id' => '[0-9]{1,10}'])
    ->middleware(['auth', 'throttle:30,1'])->name('recu.telecharger');
Route::get('/recu/verifier/{code}', [\App\Http\Controllers\RecuController::class, 'verifier'])->where('code', '[A-Za-z0-9-]{1,40}')->middleware('throttle:20,1')->name('recu.verifier');

// Désinscription d'un type d'e-mail : lien personnel, en un clic depuis Gmail (POST) ou depuis la page (D-096).
Route::match(['get', 'post'], '/desinscription/{jeton}', [\App\Http\Controllers\DesinscriptionController::class, 'page'])->where('jeton', '[a-z0-9-]{10,80}')->middleware('throttle:30,1')->name('desinscription');

// Notifications sur l'appareil (Web Push)
Route::middleware('auth')->prefix('api/push')->group(function () {
    Route::get('/cle', fn () => response()->json(['cle' => \App\Services\PushService::cles()['pub'], 'csrf' => csrf_token()]));
    Route::post('/essai', fn (\Illuminate\Http\Request $r) => response()->json(['success' => \App\Services\PushService::essai($r->user(), is_string($r->input('url')) ? $r->input('url') : '')]))->middleware('throttle:6,1');
    Route::post('/abonner', fn (\Illuminate\Http\Request $r) => response()->json(['success' => \App\Services\PushService::abonner($r->user(), (string) $r->input('url'))]))->middleware('throttle:20,1');
});
Route::get('/api/push/message', fn (\Illuminate\Http\Request $r) => response()->json(\App\Services\PushService::message((string) $r->header('X-Appareil'))))->middleware('throttle:60,1');
