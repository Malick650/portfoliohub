<?php

/** D-096 : défauts trouvés en refaisant de vraies recherches dans douze pays (27/12/2026). */

use App\Services\Jobs\JobSearchEngine as J;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Pipeline\Pipeline;

group('Moteur d\'offres — lieu réel, métier réel, date réelle (D-096)', function () {
    eq(J::sansRecherchesLiees('... Nurse (MS) - MS Board of Nursing. Mid ... Accra jobs · Aurora University jobs · A.T. ...'), '... Nurse (MS) - MS Board of Nursing. Mid ... A.T. ...', 'LinkedIn : les recherches proposées au bas de la page ne sont pas le lieu du poste');
    eq(J::sansRecherchesLiees('Poste basé à Accra. Nursing jobs in Ghana are growing. CDI'), 'Poste basé à Accra. Nursing jobs in Ghana are growing. CDI', 'LinkedIn : le vrai texte reste entier');
    $f = new ReflectionMethod(Pipeline::class, 'siteDAilleurs');
    $gh = new Contexte('GH', 'emploi', 'nurse');
    $u = 'https://www.linkedin.com/jobs/view/nurse-4506326293';
    eq([$f->invoke(null, $u, 'Registered Nurse Grand Island, NE', $gh), $f->invoke(null, $u, 'Registered Nurse Accra', $gh), $f->invoke(null, $u, 'Nurse, Ghana', $gh), $f->invoke(null, str_replace('www.', 'gh.', $u), 'Nurse', $gh)],
        [true, false, false, false], 'LinkedIn sans pays : gardé seulement si la ville ou le pays est écrit');
    eq(array_map([Pipeline::class, 'datePassee'], ['ACME recrute-09/01/' . (date('Y') - 1), 'ACME recrute ' . date('d/m/Y'), 'Comptable H/F', 'Poste 24/7']), [true, false, false, false], 'titre daté de plus de deux mois : offre terminée');
    foreach (['électricien' => 'technicien electricite', 'maçon' => 'maconnerie', 'couturière' => 'couturier', 'menuisier' => 'ebeniste', 'ferrailleur' => 'coffreur'] as $q => $v) {
        ok(in_array($v, J::variants($q, 'TG'), true), $q . ' : trouve aussi « ' . $v . ' »');
    }
});

group('Première ouverture d\'un site déposé — jamais d\'erreur (D-096)', function () {
    $i = (string) file_get_contents(base_path('public/index.php'));
    $h = (string) file_get_contents(base_path('resources/demarrage.html'));
    ok(strpos($i, 'demarrage.html') !== false && strpos($i, 'demarrage.html') < strpos($i, 'vendor/autoload.php'), 'la page d\'attente répond avant de charger le site');
    ok(str_contains($i, 'is_writable') && str_contains($i, 'ignore_user_abort'), 'jamais de boucle si le dossier est fermé en écriture, et la préparation va au bout');
    ok(str_contains($h, 'essais >= 25') && str_contains($h, '<noscript>') && ! str_contains($h, '//cdn'), 'essais limités, fonctionne aussi sans JavaScript');
});

group('Menu — un abonné Premium n\'est jamais invité à passer Premium (D-096)', function () {
    $c = fn (array $v) => \App\Support\Ui\UserNav::context($v, '/utilisateur/stats')['plan']['canUpgrade'];
    eq([$c(['user_plan_name' => 'PREMIUM']), $c(['user_plan_name' => 'Basic']), $c(['user_plan_name' => 'X', 'user_plan_id' => 3, 'premium_plan_id' => 3]), $c(['user_plan_name' => 'X', 'user_plan_id' => 1, 'premium_plan_id' => 3])], [false, true, false, true], 'plan reconnu par son numéro, sinon par son nom');
});
