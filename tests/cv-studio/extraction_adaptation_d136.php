<?php
// D-136 : titres de rubriques très variés, adaptation d'un CV et lettre qui réussissent du premier coup et ne gardent que des faits réels.

use App\Models\Cv;
use App\Services\Ai\Fidelite;
use App\Services\Letter\LetterAiService;
use App\Services\Portfolio\CvAdaptService;
use App\Support\Cv\CvTexteBrut;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

group('Import : titres de rubriques écrits de toutes les façons (D-136)', function () {
    $corps = ['experiences' => ["Comptable\nSogema, Cotonou\n01/2020 – 12/2022\n- Tenue des comptes", 'Sogema'], 'formations' => ["Licence en gestion\nUniversité de Parakou\n2016 – 2019", 'Parakou'],
        'competences' => ["Gestion de stock\nAccueil des clients", 'Gestion de stock'], 'logiciels' => ["Excel\nSage", 'Sage'], 'langues' => ["Français : courant\nAnglais : intermédiaire", 'Anglais'],
        'centres_interet' => ["Lecture\nFootball", 'Football'], 'profil' => ['Comptable rigoureux avec cinq ans de pratique dans le commerce et le service aux clients.', 'rigoureux']];
    $titres = ['experiences' => 'Mon parcours|Historique professionnel|Vécu professionnel|Expériences clés|Activités professionnelles|Fonctions exercées|Itinéraire professionnel|Missions réalisées|Jobs d’été|Expériences de terrain|WORK|Career summary|Professional background|Trayectoria profesional|Experiência de trabalho',
        'formations' => 'Formation initiale|Études faites|Bagage académique|Diplômes & certifications|Parcours étudiant|Educational background|Estudios realizados', 'competences' => 'Ce que je sais faire|Talents|Compétences acquises|Spécialités|Domaines d’intervention|Savoir-être|Professional skills',
        'logiciels' => 'Outils numériques|Compétences numériques|Environnement technique|Pack Office|IT skills|Computer skills', 'langues' => 'Niveau de langue|Maîtrise des langues|Aptitudes linguistiques|Langues pratiquées|Langues parlées et écrites|Language skills',
        'centres_interet' => 'Passe-temps|Intérêts personnels|Vie associative et loisirs|Ce que j’aime|Activités sportives', 'profil' => 'En bref|Synthèse professionnelle|Mon histoire|Résumé de carrière|Personal statement'];
    foreach ($titres as $r => $liste) {
        $rates = [];
        foreach (explode('|', $liste) as $t) {
            $avant = $r === 'profil' ? '' : ($r === 'langues' ? "Compétences\nVente au détail\n" : "Langues\nFrançais : courant\n");
            $d = CvTexteBrut::lire("Awa KOFFI\nComptable\nawa.koffi@exemple.com\n{$avant}{$t}\n{$corps[$r][0]}\nRéférences\nM. Paul, directeur");
            if (! str_contains((string) json_encode($d[$r] ?? '', JSON_UNESCAPED_UNICODE), $corps[$r][1])) {
                $rates[] = $t;
            }
        }
        eq($rates, [], "rubrique « $r » : chaque titre est reconnu");
    }
});

group('Texte écrit par l\'IA : seules les phrases vraies restent (D-136)', function () {
    $cv = "Comptable\nSogema\n2020\nEncadrement de 12 personnes\nchiffre de 1 500 000 F";
    eq(Fidelite::garder('Comptable chez Sogema. J’ai encadré 12 personnes. J’ai gagné 30 % de marge.', $cv), 'Comptable chez Sogema. J’ai encadré 12 personnes.', 'phrase avec un chiffre inconnu retirée, les autres gardées');
    eq(Fidelite::garder('<ul><li>Équipe de 12 personnes</li><li>Hausse de 45 %</li></ul>', $cv), '<ul><li>Équipe de 12 personnes</li></ul>', 'puce inventée retirée');
    eq(Fidelite::garder('Suivi de 1500000 F.', $cv), 'Suivi de 1500000 F.', 'même nombre écrit autrement : gardé');
    eq(Fidelite::garder('Je tiens les comptes. Je maîtrise SAP.', $cv, ['SAP']), 'Je tiens les comptes.', 'exigence absente du CV : jamais attribuée à la personne');
    eq(Fidelite::garder('Encadrement et formation des équipes.', "Comptable\nTenue des comptes"), '', 'responsabilité que le CV ne montre pas : retirée');
    eq(Fidelite::garder('Vous cherchez à encadrer deux assistants. J’ai encadré une équipe. J’ai tenu les comptes.', "Encadrer deux assistants\nTenue des comptes", [], "Tenue des comptes"), 'Vous cherchez à encadrer deux assistants. J’ai tenu les comptes.', 'lettre : l\'annonce peut être citée, pas attribuée à la personne');
    eq([Fidelite::duree('01/2020', '12/2024'), Fidelite::duree('03/2024', '08/2024'), Fidelite::duree('2020', '2024'), Fidelite::duree('05/2024', '01/2020')], ['5 ans', '6 mois', '', ''], 'durées calculées depuis les dates, jamais devinées');
    ok(Fidelite::complet('Tenue des comptes de 3 filiales', 'Comptes de 3 filiales') && ! Fidelite::complet('Tenue des comptes', 'Comptes de 3 filiales'), 'un fait d\'origine perdu est repéré');
    eq(\App\Services\Opportunites\Relation\AnalyseAnnonce::lire('Chef comptable H/F. Société de distribution à Cotonou. Missions : suivre la trésorerie.')['champs']['poste'], 'Chef comptable', 'intitulé complet gardé : « chef » n\'est pas perdu');
    eq(Fidelite::garder('Hausse de 45 %.', $cv), '', 'rien de vrai : vide, le texte d\'origine reste');
});

group('Adapter à une offre : second essai automatique et faits utiles envoyés (D-136)', function () {
    config(['portfoliohub.openrouter.key' => 'sk-test', 'portfoliohub.openrouter.mode' => 'free', 'portfoliohub.openrouter.model' => 'openrouter/free']);
    Cache::flush();
    Http::swap(new \Illuminate\Http\Client\Factory());
    $bon = json_encode(['titre_poste' => 'Chef comptable', 'profil_resume' => 'Comptable chez Sogema depuis 2020. Je dirige 40 personnes.', 'experiences' => [['i' => 0, 'description' => ['Tenue des comptes', 'Maîtrise de SAP']]],
        'competences' => [1, 0], 'logiciels' => [], 'manquants' => ['SAP']], JSON_UNESCAPED_UNICODE);
    $suite = ['Voici le CV adapté, bonne chance !', $bon];
    $n = 0;
    $envoi = '';
    Http::fake(function ($q) use (&$suite, &$n, &$envoi) {
        $envoi = (string) $q->body();

        return Http::response(['model' => 'x/y:free', 'choices' => [['message' => ['content' => $suite[min($n++, 1)]]]]]);
    });
    $cv = ['titre_poste' => 'Comptable', 'experiences' => [['poste' => 'Comptable', 'entreprise' => 'Sogema', 'date_debut' => '01/2020', 'description' => 'Tenue des comptes']], 'competences' => [['nom' => 'Accueil'], ['nom' => 'Fiscalité']]];
    $r = app(CvAdaptService::class)->adapt($cv, ['titre' => 'Chef comptable', 'annonce' => 'Nous cherchons un chef comptable maîtrisant la fiscalité et SAP.']);
    ok($r['success'] && empty($r['sans_ia']) && $n === 2, 'première réponse illisible : un autre essai part seul, sans nouveau clic');
    eq($r['map']['profil_resume'] ?? null, 'Comptable chez Sogema depuis 2020.', 'la phrase inventée est retirée, le reste du profil est appliqué');
    eq($r['map']['experiences.0.description'] ?? null, '<ul><li>Tenue des comptes</li></ul>', 'un outil absent du CV n\'entre pas dans une expérience');
    eq([$r['competences'], $r['manquants']], [[1, 0], ['SAP']], 'ordre des compétences et exigences manquantes');

    $f = new ReflectionMethod(LetterAiService::class, 'cvFacts');
    $faits = implode("\n", $f->invoke(app(LetterAiService::class), (new Cv())->forceFill(['titre_poste' => 'Comptable', 'profil_resume' => '<p>Rigoureuse</p>', 'email' => 'secret@exemple.com', 'telephone' => '97123456',
        'competences' => json_encode([['nom' => 'Fiscalité']]), 'projets' => json_encode([['nom' => 'Sage']]), 'langues' => json_encode([['langue' => 'Anglais', 'niveau' => 'Courant']]),
        'experiences' => json_encode([['poste' => 'Comptable', 'entreprise' => 'Sogema', 'date_debut' => '01/2020', 'date_fin' => '12/2024', 'description' => '<ul><li>Bilan annuel</li><li>Paie</li></ul>']]),
        'formations' => json_encode([['diplome' => 'Licence', 'etablissement' => 'Université de Parakou', 'annee_fin' => '2016']])])));
    ok(str_contains($faits, 'Comptable at Sogema (01/2020 - 12/2024, 5 ans) — tasks: Bilan annuel ; Paie') && str_contains($faits, 'Tools: Sage') && str_contains($faits, 'Anglais (Courant)') && str_contains($faits, 'Profile: Rigoureuse') && str_contains($faits, 'Licence, Université de Parakou, 2016'), 'lettre : dates, missions, outils, langues et profil du CV sont utilisés');
    ok(! str_contains($faits, 'secret@') && ! str_contains($faits, '97123456'), 'lettre : ni e-mail ni téléphone envoyés');
    $c = new ReflectionMethod(LetterAiService::class, 'communs');
    ok($c->invoke(app(LetterAiService::class), '', 'x', '') === [], 'sans annonce : aucun point commun inventé');
    Cache::flush();
});
