<?php

/** « Adapter mon CV » depuis une offre (D-173), lien partagé d'une offre et offres voisines (D-174). */

use App\Services\Seo\OffrePartagee;
use App\Support\Seo\Referencement;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

group('Lien partagé d’une offre : extrait, jamais indexé, autres offres (D-174)', function () {
    $cache = Cache::get('ph.settings');
    Cache::put('ph.settings', (array) $cache, 600);
    $kernel = app(\Illuminate\Contracts\Http\Kernel::class);
    $get = fn (string $u) => $kernel->handle(\Illuminate\Http\Request::create($u, 'GET'));
    if (! Schema::hasTable('job_offers')) {   // fichier lancé seul
        Schema::create('job_offers', function ($t) {
            $t->id();
            foreach (['titre', 'employeur', 'lieu', 'ville', 'pays', 'type_contrat', 'canal', 'statut', 'description', 'lien_source', 'empreinte', 'date_limite', 'date_publication', 'logo', 'teletravail', 'domaine', 'origine'] as $c) {
                $t->text($c)->nullable();
            }
            $t->timestamps();
        });
    }
    $ids = [];
    $ajoute = function (array $o = []) use (&$ids) {
        return $ids[] = (int) DB::table('job_offers')->insertGetId($o + ['titre' => 'Soudeur confirmé', 'employeur' => 'Atelier Essai', 'lieu' => 'Cotonou', 'pays' => 'BJ', 'canal' => 'sites_web', 'statut' => 'actif',
            'description' => "Souder des cadres. Écrire à chef@essai.example ou au +229 01 97 00 00 01.\n\n" . str_repeat('Travail en atelier. ', 90) . 'FIN-DU-TEXTE', 'lien_source' => 'https://www.emploi.example/12',
            'empreinte' => sha1(uniqid('', true)), 'created_at' => now()]);
    };
    $id = $ajoute(['titre' => 'Soudeur <script>x</script> confirmé']);
    $ajoute(['titre' => 'Soudeur débutant']);
    $ajoute(['titre' => 'Soudeur débutant']);
    $depot = $ajoute(['canal' => 'depot', 'titre' => 'Soudeur pas relu']);
    $fini = $ajoute(['titre' => 'Soudeur passé', 'date_limite' => '2020-01-01']);
    $expire = $ajoute(['statut' => 'expire']);
    $r = $get('/' . OffrePartagee::chemin($id, 'Soudeur confirmé'));
    $html = (string) $r->getContent();
    ok($r->getStatusCode() === 200 && str_contains((string) $r->headers->get('X-Robots-Tag'), 'noindex') && ! Referencement::visible('emploi/' . $id . '-x') && ! str_contains(Referencement::plan(), '/emploi/'), 'page ouverte, jamais proposée aux moteurs de recherche');
    ok(! str_contains($html, '<script>x') && ! str_contains($html, 'chef@essai.example') && ! str_contains($html, '97 00 00 01') && ! str_contains($html, 'FIN-DU-TEXTE'), 'texte échappé, sans coordonnées, et seulement un extrait');
    ok(str_contains($html, 'property="og:title"') && str_contains($html, 'partage.jpg') && str_contains($html, 'emploi.example'), 'aperçu pour les réseaux et source nommée');
    ok(str_contains($html, "offres-emploi?offre=$id\"") && str_contains($html, "offre=$id&amp;adapter=1") && substr_count($html, '&amp;adapter=1') >= 2 && str_contains($html, 'Soudeur débutant'), 'adapter son CV : pour cette offre et pour les voisines');
    $v = array_column(OffrePartagee::voisines($id, 'Soudeur confirmé', 'BJ'), 'titre');
    ok(($v[0] ?? '') === 'Soudeur débutant' && count($v) === count(array_unique($v)) && ! array_intersect($v, ['Soudeur pas relu', 'Soudeur passé']), 'voisines : même métier d’abord, une seule fois, ni déposée non relue ni terminée');
    eq([$get("/emploi/$fini-x")->getStatusCode(), $get("/emploi/$expire-x")->getStatusCode(), $get('/emploi/999999999-x')->getStatusCode()], [410, 410, 410], 'offre finie, retirée ou inconnue : page « plus ouverte »');
    ok(str_ends_with((string) $get("/emploi/$depot-x")->headers->get('Location'), '/utilisateur/offres-emploi?offre=' . $depot), 'offre déposée pas encore relue : pas de page publique');
    DB::table('job_offers')->whereIn('id', $ids)->delete();
    $cache === null ? Cache::forget('ph.settings') : Cache::put('ph.settings', $cache, 600);
});

group('Adapter son CV depuis une offre (D-173) : adresses protégées, historique des notifications (D-175)', function () use ($root) {
    $r = collect(app('router')->getRoutes()->getRoutes());
    $choix = $r->first(fn ($x) => $x->uri() === 'api/utilisateur/cv/choix');
    ok($choix && in_array('throttle:60,1', $choix->gatherMiddleware(), true), 'liste des CV : réservée à la personne, rythme limité');
    $adapt = $r->first(fn ($x) => $x->uri() === 'api/utilisateur/cv/ai/adapt');
    ok((bool) preg_grep('/plan\.droit:adaptation/', $adapt->gatherMiddleware()), 'l’adaptation reste un service compté (D-144)');
    $code = (string) file_get_contents($root . '/app/Http/Controllers/User/CvAiController.php');
    ok(str_contains($code, "Cv::where('user_id', \$request->user()->id)"), 'jamais le CV d’une autre personne');
    ok(! $r->contains(fn ($x) => str_contains($x->uri(), 'clear-history')) && ! str_contains((string) file_get_contents($root . '/resources/views/user/notifications.php'), 'clearHistoryModal'), 'plus de bouton ni d’adresse pour supprimer l’historique des notifications');
});

group('Compatibilité d’une offre avec le profil (D-176)', function () {
    $q = ['poids' => ['metiers' => ['comptable' => ['l' => 'Comptable', 'p' => 5]], 'competences' => ['fiscalite' => ['l' => 'Fiscalité', 'p' => 3], 'excel' => ['l' => 'Excel', 'p' => 3]], 'villes' => ['cotonou' => ['l' => 'Cotonou', 'p' => 2]]],
        'pays' => 'BJ', 'annees' => 4, 'mois' => 50, 'niveau' => 4, 'langues' => ['Français']];
    $o = fn (array $x) => (object) ($x + ['id' => 1, 'titre' => 'Comptable', 'description' => str_repeat('Tenue des comptes de la société. ', 10), 'lieu' => 'Cotonou', 'pays' => 'BJ']);
    $c = fn (array $x) => \App\Services\Opportunites\Classement\Compatibilite::calculer($q, $o($x));
    $plein = $c(['description' => str_repeat('Tenue des comptes. ', 15) . 'Excel et fiscalité. 3 ans d’expérience. Licence exigée. Français courant.']);
    ok($plein['note'] >= 90 && ! array_filter($plein['points'], fn ($p) => ! $p['ok']) && count($plein['points']) === 6, 'tout correspond : six points, tous oui');
    $loin = $c(['titre' => 'Infirmier', 'lieu' => 'Dakar', 'pays' => 'SN', 'description' => str_repeat('Soins aux patients. ', 15) . '10 ans d’expérience exigés. Doctorat exigé. Anglais courant.']);
    ok($loin['note'] <= 20 && ! array_filter($loin['points'], fn ($p) => $p['ok']), 'rien ne correspond : note basse, chaque raison dite');
    $court = $c(['description' => 'Voir le site']);
    $t = implode(' ', array_column($court['points'], 'texte'));
    ok(! preg_match('/expérience|études|langue|compétence|null/iu', $t) && count($court['points']) === 2 && $court['court'] && $court['note'] < 90, 'ce que l’annonce ne dit pas n’est ni jugé ni inventé');
    $nomme = $c(['description' => str_repeat('Tenue des comptes. ', 15) . 'Une entreprise de droit anglais.']);
    ok(! str_contains(implode(' ', array_column($nomme['points'], 'texte')), 'angue'), 'une langue seulement nommée n’est pas une langue demandée');
    $m = new ReflectionMethod(\App\Services\Opportunites\Classement\Compatibilite::class, 'mois');
    eq([$m->invoke(null, [['date_debut' => '01/2020', 'date_fin' => '12/2021'], ['date_debut' => '06/2021', 'date_fin' => '12/2022']]), $m->invoke(null, [['date_debut' => '2017', 'date_fin' => '2019']]), $m->invoke(null, [['date_debut' => 'hier', 'date_fin' => '']])], [36, 24, 0], 'expérience : périodes communes comptées une fois, dates illisibles ignorées');
    eq(\App\Services\Opportunites\Classement\Compatibilite::pourOffre(0, 1)['etat'], 'sans_cv', 'visiteur : invité à enregistrer son CV, aucune note');
});

group('Alertes : les robots ordinaires n’en créent plus, les autres disent ce qui s’est passé (D-177)', function () {
    if (! Schema::hasTable('journal_securite')) {
        ok(true, 'journal absent (groupe lancé seul)');

        return;
    }
    DB::beginTransaction();
    DB::table('journal_securite')->delete();
    $l = fn (string $ip, string $type, int $nb) => DB::table('journal_securite')->insert(['type' => $type, 'gravite' => 2, 'nb' => $nb, 'ip' => $ip, 'created_at' => now(), 'updated_at' => now()]);
    $l('198.51.100.7', 'fichier_interdit', 40);
    $l('198.51.100.8', 'entree_invalide', 7);
    $l('198.51.100.8', 'admin_interdit', 2);
    $a = \App\Services\Commande\Securite::alertes();
    $t = implode(' | ', array_map(fn ($x) => $x['titre'] . ' ' . $x['texte'], $a));
    DB::rollBack();
    ok(! str_contains($t, '198.51.100.7') && ! str_contains($t, 'Attaque en cours'), 'fichiers WordPress cherchés par un robot : pas d’alerte');
    ok(str_contains($t, 'adresse 198.51.100.8') && str_contains($t, 'données piégées envoyées (7 fois)') && str_contains($t, 'rien à réparer'), 'vraie tentative : ce qui a été fait, combien de fois, et quoi faire');
});

group('Offres dans la langue du pays du compte (D-178)', function () {
    $L = \App\Services\Opportunites\Classement\LangueOffres::class;
    $fr = 'Nous recherchons pour notre client une comptable avec le sens de la rigueur. Vous êtes dans la ville et vous avez votre permis.';
    $en = 'We are looking for a senior engineer to join our team. You will work with the product team and lead the design of our systems.';
    eq([$L::langueDe($fr), $L::langueDe($en), $L::langueDe('Comptable Cotonou')], ['fr', 'en', null], 'langue d’un texte reconnue ; texte trop court : aucune conclusion');
    eq([$L::convient(['BJ'], 'NG', $en), $L::convient(['BJ'], 'TG', $fr), $L::convient(['BJ'], null, $en), $L::convient(['BJ'], 'BJ', $en)], [false, true, false, true], 'Bénin : ni Nigeria ni offre à distance en anglais ; le Togo et le Bénin restent');
    eq([$L::convient(['BJ', 'NG'], 'NG', $en), $L::convient(['BJ', 'NG'], 'GH', $en), $L::convient(['BJ', 'NG'], null, $en)], [true, false, true], 'Nigeria cherché par la personne : proposé, sans ouvrir tous les pays anglophones');
    eq(count($L::garder([], [['titre' => 'x', 'pays' => 'Nigeria']])), 1, 'pays du compte inconnu : rien n’est retiré');
    eq(array_column($L::garder(['BJ'], [['titre' => 'a', 'pays' => 'Nigeria'], ['titre' => 'b', 'pays' => 'Bénin']]), 'titre'), ['b'], 'noms de pays affichés compris');
});

group('« Ce que je cherche » : informations tirées des CV (D-179)', function () {
    $E = \App\Services\Jobs\JobSearchEngine::class;
    eq(array_map($E::villeSeule(...), ['Bénin', 'Any City', 'Cameroun', 'Cotonou', 'Bamako Mali', 'Abomey-Calavi', 'Djibouti']), ['', '', '', 'Cotonou', 'Bamako', 'Abomey-Calavi', 'Djibouti'], 'un pays ou un exemple de modèle n’est pas une ville');
    eq(array_map($E::metierDuTitre(...), ['domaine de la caisse', 'STAGE EN RESSOURCES HUMAINES', 'Responsable communication | Événementiel', 'Comptable', 'Chef de projet']), ['caisse', 'RESSOURCES HUMAINES', 'Responsable communication', 'Comptable', 'Chef de projet'], 'le métier seul, sans « domaine de », « stage en » ni second titre');
    $l = $E::loisirs([(object) ['titre_poste' => 'Comptable', 'centres_interet' => json_encode([['interet' => 'JEUX VIDÉO'], ['interet' => 'Poterie']])]]);
    ok($E::estLoisir('poterie', $l) && $E::estLoisir('lecture et voyages', $l) && $E::estLoisir('debat', $l) && ! $E::estLoisir('comptabilite generale', $l) && ! $E::estLoisir('gestion de la tresorerie', $l), 'centres d’intérêt reconnus, même écrits ensemble ; compétences gardées');
    $p = \App\Services\Opportunites\Apprentissage\ProfilRecherche::poids(['metiers' => ['manager rh' => ['l' => 'MANAGER RH', 'p' => 1]], 'villes' => ['benin' => ['l' => 'Bénin', 'p' => 1], 'cotonou' => ['l' => 'Cotonou', 'p' => 1]]]);
    eq([array_column($p['metiers'], 'l'), array_keys($p['villes'])], [['Manager RH'], ['cotonou']], 'profils déjà enregistrés : corrigés à la lecture');
});

group('CV déjà adapté à une offre, pays du compte fixe (D-178, D-180)', function () use ($root) {
    $S = \App\Services\Portfolio\CvService::class;
    eq([$S::offresAdaptees(null, 12), $S::offresAdaptees('{"offres":[3,12],"titles":{}}', 12), $S::offresAdaptees('{"offres":["x",-4,5]}', 'abc'), count($S::offresAdaptees(['offres' => range(1, 50)], 99))], [[12], [3, 12], [5], 30], 'offre notée une seule fois, valeurs fausses refusées, 30 au plus');
    eq(array_filter(cvSanitizeSectionConfig('{"offres":[3]}')), [], 'la marque ne change rien à l’affichage du CV');
    $maj = (string) file_get_contents($root . '/app/Legacy/user_api_update_profile.php');
    ok(! str_contains($maj, 'country') && ! str_contains((string) file_get_contents($root . '/app/Legacy/user_parametres.php'), 'name="country"'), 'pays affiché, jamais modifié par la personne, même par une demande fabriquée');
});

group('Montants lisibles, écriture propre à chaque monnaie (D-182)', function () {
    $e = fn (...$a) => str_replace("\u{00A0}", '_', \App\Support\Paiement\Devises::ecrire(...$a));
    eq([$e(12500000, 'XOF'), $e(12500000.5, 'EUR', 2), $e(12500000.5, 'USD', 2), $e(-1500, 'GBP'), $e(99999999, 'CAD', 2)], ['12_500_000 FCFA', '12_500_000,50 €', '$12,500,000.50', '-£1,500', 'CA$99,999,999.00'], 'huit chiffres : milliers bien séparés, centimes à la bonne façon');
});
