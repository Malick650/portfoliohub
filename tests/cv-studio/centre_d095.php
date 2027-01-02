<?php

/** D-095 : centre de commandement, retraits, direct du support, import exact, noms longs des portfolios. */

use App\Services\Commande\{AdressesBloquees, Controles, Mesures};
use App\Services\Payment\NumerosRetrait;
use App\Support\Paiement\ReseauxRetrait;
use Illuminate\Support\Facades\{DB, Schema};

function d095Base(callable $f): void
{
    $avant = config('database.default');
    config(['database.connections.d095' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false], 'database.default' => 'd095']);
    DB::purge('d095');
    try {
        foreach (glob(dirname(__DIR__, 2) . '/database/migrations/2026_12_27_00000[345]*.php') as $m) {
            $mig = require $m;
            $mig->up();
            $mig->up();   // rejouable sans erreur
        }
        $f();
    } finally {
        config(['database.default' => $avant]);
        DB::purge('d095');
    }
}

group('Retrait — réseau, numéro et numéros enregistrés (D-095)', function () {
    foreach (['01 97 12 34 56', '+229 01 97 12 34 56', '00229 0197123456', '2290197123456'] as $n) {
        eq(ReseauxRetrait::numero('mtn_bj', $n), '2290197123456', 'numéro du Bénin écrit « ' . $n . ' »');
    }
    eq(ReseauxRetrait::numero('mtn_bj', '2250712345678'), null, 'numéro ivoirien refusé pour MTN Bénin');
    eq(ReseauxRetrait::numero('orange_ci', '07 12 34 56 78'), '2250712345678', 'indicatif ajouté tout seul');
    eq([ReseauxRetrait::lisible('22990466289'), ReseauxRetrait::lisible('221771234567'), ReseauxRetrait::lisible('237677123456'), ReseauxRetrait::lisible('4149518161')], ['+229 90 46 62 89', '+221 77 123 45 67', '+237 6 77 12 34 56', '4149518161'], 'numéros écrits comme on les lit ; un numéro inconnu reste tel quel');
    eq([ReseauxRetrait::pastille('mtn_bj')['nom'] ?? '', ReseauxRetrait::pastille('xx_bj')], ['MTN MoMo', null], 'nom du réseau à la place du code technique');
    $faux = array_filter(ReseauxRetrait::ESSAIS, fn ($l, $m) => count($l) !== 3 || ($m !== ReseauxRetrait::ESSAI && array_filter($l, fn ($n) => ReseauxRetrait::numero($m, $n) !== $n)), ARRAY_FILTER_USE_BOTH);
    eq($faux, [], 'numéros d\'essai : trois résultats par réseau, tous acceptés par le serveur (D-154)');
    ok(str_contains((string) file_get_contents(dirname(__DIR__, 2) . '/app/Legacy/admin_api_admin_retraits_create.php'), "\$modeInput === 'live' && in_array(\$msisdn, array_merge(...array_values("), 'numéro d\'essai refusé en mode réel : pas d\'argent envoyé à un inconnu');
    eq(ReseauxRetrait::numero('paypal_us', '0197123456'), null, 'réseau inventé refusé');
    ok(collect(ReseauxRetrait::tous())->every(fn ($p) => in_array($p['devise'], ['XOF', 'XAF'], true)), 'seulement des pays payés en francs CFA : le solde n\'est jamais compté dans une autre monnaie');

    d095Base(function () {
        ok(NumerosRetrait::enregistrer(1, 'mtn_bj', '2290197123456', 'Awa'), 'numéro enregistré');
        ok(! NumerosRetrait::enregistrer(1, 'mtn_bj', '2290197123456', 'Awa'), 'jamais deux fois le même');
        $l = NumerosRetrait::liste(1);
        eq([count($l), $l[0]['reseau'], $l[0]['nom']], [1, 'MTN MoMo', 'Awa'], 'numéro proposé au retrait suivant');
        ok(! str_contains(json_encode(DB::table('retrait_numeros')->get()), '97123456') && ! str_contains($l[0]['masque'], '97123456'), 'numéro illisible dans la base, masqué à l\'écran');
        eq($l[0]['numero'], '+229 01 97 12 34 56', 'son propre numéro lisible en entier avant d\'envoyer (D-153)');
        eq([NumerosRetrait::liste(2), NumerosRetrait::lire(2, 1)], [[], null], 'un autre administrateur ne le voit pas');
        DB::table('retrait_numeros')->where('id', 1)->update(['admin_id' => 2]);
        eq(NumerosRetrait::lire(2, 1), null, 'ligne déplacée à la main vers un autre compte : refusée');
        DB::table('retrait_numeros')->where('id', 1)->update(['admin_id' => 1, 'scelle' => 'autre-numero']);
        eq([NumerosRetrait::liste(1), NumerosRetrait::connu(1, 'mtn_bj', '2290197123456')], [[], null], 'numéro remplacé à la main dans la base : refusé, le mot de passe est redemandé');
    });

    $c = file_get_contents(dirname(__DIR__, 2) . '/app/Legacy/admin_api_admin_retraits_create.php');
    ok(! str_contains($c, "\$input['devise']") && str_contains($c, 'password_verify') && strpos($c, 'password_verify') < strpos($c, 'MonerooRetraits($apiKey)'), 'devise décidée par le serveur ; mot de passe vérifié avant tout envoi');
    ok(App\Services\Payment\SoldesPasserelles::RETRAITS === ['moneroo'] && strpos($c, 'SoldesPasserelles::RETRAITS') < strpos($c, 'password_verify'), 'retrait : seules les passerelles qui savent envoyer sont acceptées (D-156)');
    $ouvertes = [];
    foreach (glob(dirname(__DIR__, 2) . '/app/Legacy/admin_*.php') as $f) {
        preg_match_all('#<style[^>]*>(.*?)</style>#s', (string) file_get_contents($f), $st);
        foreach ($st[1] as $css) {
            $css = preg_replace('#<\?.*?\?>|/\*.*?\*/#s', '', $css);
            if (substr_count($css, '{') !== substr_count($css, '}')) { $ouvertes[] = basename($f); }
        }
    }
    eq($ouvertes, [], 'administration : aucune règle de style laissée ouverte (le bouton « Retirer » disparaissait sur ordinateur)');
    $avantMdp = (string) strstr($c, 'password_verify(', true);
    ok(! str_contains($avantMdp, 'if ($numeroId === null)') && str_contains($avantMdp, "is_string(\$input['mot_de_passe'] ?? null)"), 'mot de passe demandé à chaque retrait, même vers un numéro enregistré (D-153)');
});

group('Centre de commandement — mesures et adresses bloquées (D-095)', function () {
    d095Base(function () {
        Schema::create('users', function ($t) { $t->id(); $t->string('fullname')->nullable(); $t->string('email')->nullable(); $t->integer('is_guest')->default(0); });
        Schema::create('api_keys', function ($t) { $t->id(); $t->string('provider'); $t->string('label')->nullable(); $t->text('key_enc')->nullable(); });
        Schema::create('settings', function ($t) { $t->string('cle')->nullable(); $t->text('valeur')->nullable(); $t->string('key')->nullable(); $t->text('value')->nullable(); });
        Mesures::ia('cv', 'modele-a', 'x', microtime(true) - 2, 200, ['usage' => ['total_tokens' => 120, 'cost' => 0.01]]);
        Mesures::ia('cv', 'modele-a', 'x', microtime(true), 429, null, false);
        Mesures::ia('cv', 'modele-a', 'x', microtime(true), 0, null, false, 'Operation timed out');
        eq(DB::table('mesures_ia')->pluck('raison')->all(), [null, 'limite', 'delai'], 'chaque appel à l\'IA est noté, avec la vraie raison de l\'échec');
        Mesures::erreur('serveur', 'Essai', 'a.php:1', '/x');
        Mesures::erreur('serveur', 'Essai', 'a.php:1', '/x');
        eq([DB::table('erreurs_site')->count(), (int) DB::table('erreurs_site')->value('nb')], [1, 2], 'la même erreur est regroupée et comptée');

        $f = storage_path('framework/adresses-bloquees' . (app()->runningUnitTests() ? '-test' : '') . '.json');
        $garde = is_file($f) ? file_get_contents($f) : null;
        try {
            ok(! AdressesBloquees::bloquer('10.0.0.1', 1, 1, '10.0.0.1')['success'], 'l\'administrateur ne peut pas bloquer sa propre adresse');
            ok(! AdressesBloquees::bloquer('pas-une-adresse', 1, 1, '10.0.0.1')['success'], 'adresse non valide refusée');
            AdressesBloquees::bloquer('203.0.113.77', 1, 1, '10.0.0.1');
            ok(AdressesBloquees::estBloquee('203.0.113.77') && ! AdressesBloquees::estBloquee('203.0.113.78'), 'adresse bloquée, les autres passent');
            AdressesBloquees::debloquer('203.0.113.77', 1);
            ok(! AdressesBloquees::estBloquee('203.0.113.77'), 'adresse débloquée aussitôt');
        } finally {
            $garde === null ? @unlink($f) : file_put_contents($f, $garde);
        }
    });
});

group('Pages — défauts corrigés le 27/12/2026 (D-095)', function () {
    $racine = dirname(__DIR__, 2);
    require_once $racine . '/app/Support/Cv/helpers.php';
    $l = cvLigne('yemalinexpedit54@gmail.com');
    ok(str_contains(strip_tags($l), 'yemalinexpedit54@gmail.com') && str_contains($l, 'cv-1l'), 'e-mail d\'un CV sur une seule ligne, donc lisible par un logiciel de tri');
    ok(! str_contains(cvLigne('<script>x</script>'), '<script>'), 'aucun code dans cette ligne');

    $cv = \App\Support\Cv\CvTexteBrut::lire("Awa Koné\nawa@exemple.com\nFORMATIONS\nCertificat d'informatique\nClub Informatique, 2017 - 2017\n");
    eq([$cv['formations'][0]['annee_debut'] ?? '', $cv['formations'][0]['annee_fin'] ?? ''], ['', '2017'], 'une seule année de formation : jamais « 2017 – 2017 »');

    // un champ « texte agrandi » (ph-champ-auto) ne doit jamais être pris pour la description
    $ed = file_get_contents($racine . '/resources/views/user/portfolio-editor.php');
    ok(! preg_match("/querySelector(All)?\\('textarea'\\)/", $ed) || str_contains($ed, 'textarea:not(.ph-champ-auto)'), 'portfolio : la description n\'est plus remplacée par le titre');
    ok(substr_count($ed, 'textarea:not(.ph-champ-auto)') >= 8, 'portfolio : tous les endroits qui lisent la description sont protégés');
    $ouvre = substr($ed, strpos($ed, 'function previewTemplate(btn){'), 600);
    ok(! str_contains($ouvre, "selectedTemplateId').value ="), 'ouvrir l\'aperçu d\'un modèle ne change pas le modèle choisi');
    foreach (['ras', 'solo', 'side', 'clair', 'marron', 'nova', 'doree', 'lima', 'mack'] as $m) {
        ok(is_file($racine . '/public/img/modeles/' . $m . '.webp'), 'vraie vignette du modèle ' . $m);
    }
    $commun = file_get_contents($racine . '/resources/views/portfolio/_commun.php');
    preg_match('/\$largeurMot = function.*?\n};/s', $commun, $x);
    eval($x[0] ?? '$largeurMot = fn($m) => 0;');
    ok($largeurMot('VITOESSE') > $largeurMot('Vitoesse') && $largeurMot('Vitoesse') === 8, 'nom tout en capitales : compté plus large, il ne sort plus de l\'écran');
});

group('Première ouverture d\'un site neuf (D-095)', function () {
    $i = file_get_contents(dirname(__DIR__, 2) . '/public/index.php');
    ok(strpos($i, 'set_time_limit(300)') < strpos($i, 'vendor/autoload.php') && str_contains($i, 'http_response_code() < 500'), 'plus de temps dès la première ligne, jusqu\'au premier démarrage réussi');
});

group('Offres — le métier demandé d\'abord (D-095)', function () {
    $J = \App\Services\Jobs\JobSearchEngine::class;
    ok(! in_array('maitre', $J::variants('professeur de mathématiques', 'CM'), true), '« professeur » n\'attrape plus « Maître d\'hôtel »');
    ok(! in_array('intern', $J::variants('stagiaire', 'BJ'), true) && in_array('internship', $J::variants('stagiaire', 'BJ'), true), '« stagiaire » n\'attrape plus « International »');
    $V = \App\Services\Opportunites\Noyau\Villes::class;
    ok(in_array('Bengaluru', $V::ecritures('Bangalore'), true) && $V::pays('서울') === 'KR' && $V::pays('Hà Nội') === 'VN', 'une ville est reconnue sous tous ses noms');
    $cl = file_get_contents(dirname(__DIR__, 2) . '/public/js/ph-cloche.js');
    ok(strpos($cl, 'dialog[open],[aria-modal=true]') < strpos($cl, 'veilleVue = true'), 'une seule fenêtre à la fois sur la page des offres');
    $P = \App\Services\Opportunites\Pipeline\Pipeline::class;
    eq([$P::titrePropre('JobTitle": "Treasury Accountant", "locationName": "Obour'), $P::titrePropre('69993756700 vaga de vendedor externo'), $P::titrePropre('000738 - Rental Car Driver'), $P::titrePropre('2 comptables à Lomé')],
        ['Treasury Accountant', 'vaga de vendedor externo', '000738 - Rental Car Driver', '2 comptables à Lomé'], 'titre abîmé réparé, les autres gardés tels quels');
    ok(in_array('intern', $J::variants('intern', 'KE'), true), 'un mot tapé par la personne est toujours cherché');
    d095Base(function () use ($J) {
        Schema::create('job_offers', function ($t) { $t->id(); foreach (['titre', 'employeur', 'lieu', 'description', 'lien_source', 'statut', 'pays', 'origine', 'type_contrat', 'domaine', 'logo', 'service'] as $c) { $t->text($c)->nullable(); } $t->integer('teletravail')->default(0); $t->date('date_publication')->nullable(); $t->date('date_limite')->nullable(); $t->timestamps(); });
        foreach ([['Professeur de physique', 0], ['Professeur de mathematiques', 3], ['Maitre d hotel', 0]] as [$titre, $j]) {
            DB::table('job_offers')->insert(['titre' => $titre, 'employeur' => 'Collège', 'lieu' => 'Douala', 'description' => 'x', 'lien_source' => 'https://exemple.cm/offre/' . md5($titre), 'statut' => 'actif', 'pays' => 'CM', 'service' => 'emploi', 'date_publication' => date('Y-m-d', time() - 86400 * $j), 'created_at' => now(), 'updated_at' => now()]);
        }
        eq(array_column($J::search('professeur de mathématiques', '', 'CM', 1, null, 'emploi')['offers'], 'titre'), ['Professeur de mathematiques', 'Professeur de physique'], 'le métier exact passe avant le métier voisin, même plus récent');
    });
});

group('Trafic — page préparée avant le clic (D-118)', function () {
    d095Base(function () {
        $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130';
        $page = new \Symfony\Component\HttpFoundation\Response('', 200, ['Content-Type' => 'text/html']);
        $r = \Illuminate\Http\Request::create('/modeles', 'GET', [], [], [], ['HTTP_USER_AGENT' => $ua, 'REMOTE_ADDR' => '127.0.0.9', 'HTTP_SEC_PURPOSE' => 'prefetch']);
        \App\Services\Commande\Trafic::noter($r, $page);
        eq(DB::table('visites_site')->count(), 0, 'page préparée, pas encore ouverte : aucune visite');
        $r = \Illuminate\Http\Request::create('/api/mesure', 'POST', ['p' => '/modeles', 'ms' => 300, 'v' => 1], [], [], ['HTTP_USER_AGENT' => $ua, 'REMOTE_ADDR' => '127.0.0.9']);
        Mesures::navigateur($r);
        eq([DB::table('visites_site')->value('page'), (int) DB::table('visites_site')->value('pages')], ['/modeles', 1], 'page vraiment affichée : comptée une fois');
    });
});

group('Essais de connexion répartis : compteurs, alertes, titulaire jamais bloqué (D-187)', function () {
    d095Base(function () {
        $E = \App\Services\Commande\EssaisConnexion::class;
        (require base_path('database/migrations/2026_12_26_000002_journal_securite.php'))->up();
        if (! Schema::hasTable('visites_site')) { Schema::create('visites_site', function ($t) { $t->id(); $t->string('ip')->nullable(); $t->integer('user_id')->nullable(); $t->timestamp('vu_le')->nullable(); }); }
        $cache = config('cache.default');
        config(['cache.default' => 'array']);
        \Illuminate\Support\Facades\Cache::flush();
        $avant = request();
        $essai = function (string $ip, string $email, string $mdp) use ($E) {
            $r = Illuminate\Http\Request::create('/login', 'POST', ['email' => $email], server: ['REMOTE_ADDR' => $ip]);
            app()->instance('request', $r);
            \App\Services\JournalSecurite::noter('connexion_echec', 1, 'e-mail inconnu, cible ' . $E::masquer($email));
            $E::echec($r, $email, $mdp);

            return $r;
        };
        try {
            eq([$E::masquer('Aicha.Dossou@exemple.com'), $E::masquer('ab@exemple.com'), $E::masquer('<b>x')], ['ai***@exemple.com', 'a***@exemple.com', ''], 'e-mail toujours masqué');

            for ($i = 1; $i <= 6; $i++) { $essai('198.51.100.' . $i, 'victime@exemple.com', 'mdp-' . $i); }
            $b = $E::bilan();
            eq([$b['cible'][0]['nom'], $b['cible'][0]['nb'], $b['cible'][0]['autres'], count($b['ip'])], ['vi***@exemple.com', 6, 6, 6], 'un compte visé depuis six adresses : vu en une ligne');
            ok(str_contains($E::alertes()[0]['titre'] ?? '', 'vi***@exemple.com'), 'et signalé');

            for ($i = 1; $i <= 10; $i++) { $essai('203.0.113.' . $i, 'compte' . $i . '@exemple.com', 'Secret-Commun-1'); }
            eq(DB::table('journal_securite')->where('type', 'mdp_en_serie')->count(), 1, 'le même mot de passe sur dix comptes : signalé une fois');
            ok(! str_contains(json_encode(DB::table('journal_securite')->get()), 'Secret-Commun'), 'aucun mot de passe dans le journal');
            eq($E::aBloquer(), [], 'dix adresses différentes : aucune bloquée à tort');
            for ($i = 1; $i <= 10; $i++) { $essai('192.0.2.50', 'autre' . $i . '@exemple.com', 'x' . $i); }
            eq($E::aBloquer(), ['192.0.2.50'], 'une adresse qui essaie dix comptes : à bloquer');

            // limites : l'attaquant épuise le compteur du compte, l'appareil du titulaire garde le sien
            $cles = fn ($r) => array_map(fn ($l) => $l->key, (\Illuminate\Support\Facades\RateLimiter::limiter('login'))($r));
            $titulaire = Illuminate\Http\Request::create('/login', 'POST', ['email' => 'Victime@exemple.com'], server: ['REMOTE_ADDR' => '10.0.0.9']);
            $E::reconnaitre($titulaire, 'victime@exemple.com');
            $temoin = collect(\Illuminate\Support\Facades\Cookie::getQueuedCookies())->last(fn ($c) => $c->getName() === 'ph_connu');
            $titulaire->cookies->set('ph_connu', $temoin->getValue());
            $pirate = Illuminate\Http\Request::create('/login', 'POST', ['email' => 'victime@exemple.com'], server: ['REMOTE_ADDR' => '198.51.100.1']);
            ok($E::estConnu($titulaire, 'victime@exemple.com') && ! $E::estConnu($titulaire, 'autre@exemple.com') && ! $E::estConnu($pirate, 'victime@exemple.com'), 'appareil reconnu pour ce compte seulement');
            ok($cles($titulaire)[1] !== $cles($pirate)[1], 'compteurs séparés : l’attaque ne ferme pas la porte au titulaire');
            $pirate->cookies->set('ph_connu', 'faux.temoin');
            ok($cles($pirate)[1] === 'email:victime@exemple.com', 'témoin inventé : aucun avantage');
            ok($E::limite($pirate) === 'limite atteinte : connexion, 5 essais en 15 minutes sur un compte, cible vi***@exemple.com' && $E::limite(Illuminate\Http\Request::create('/modeles')) === '', 'la limite touchée est écrite en clair');
        } finally {
            app()->instance('request', $avant);
            config(['cache.default' => $cache]);
            \Illuminate\Support\Facades\Cookie::flushQueuedCookies();
        }
    });
});
