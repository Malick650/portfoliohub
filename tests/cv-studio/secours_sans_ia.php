<?php
/**
 * Secours sans intelligence artificielle (D-090) : limite du jour du compte gratuit, lecture d'un CV, adaptation, lettre.
 * Chargé par run.php ; l'IA est simulée (Http::fake), aucun appel réseau.
 */

use App\Services\Ai\AiTextService;
use App\Services\Ai\LimiteIa;
use App\Support\Cv\CvTexteBrut;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

group('Secours sans IA — limite du jour, import, adaptation, lettre (D-090)', function () use ($root) {
    $fr = "Awa KOUDJO\nComptable confirmée\nCotonou, Bénin | awa@example.test | +229 01 90 00 00 00\nProfil\nComptable avec six ans d'expérience.\nExpériences professionnelles\n"
        . "Comptable, Distrib'Plus SARL, Cotonou, janvier 2021 à aujourd'hui\n- Tenue de la comptabilité sur Sage\nAssistante comptable, Cabinet Horizon, Porto-Novo, mars 2018 à décembre 2020\n- Saisie des écritures\n"
        . "Formation\nLicence en comptabilité, Université d'Abomey-Calavi, 2017\nCompétences\nSage, Excel\nLangues\nFrançais (courant), Anglais (intermédiaire)";
    $c = CvTexteBrut::lire($fr);
    ok($c['prenom'] === 'Awa' && $c['nom'] === 'KOUDJO' && $c['titre'] === 'Comptable confirmée' && $c['localisation'] === 'Cotonou, Bénin' && $c['email'] === 'awa@example.test' && str_starts_with($c['telephone'], '+229'), 'CV lu sans IA : identité et contacts');
    ok(count($c['experiences']) === 2 && $c['experiences'][0]['entreprise'] === "Distrib'Plus SARL" && $c['experiences'][0]['date_debut'] === '01/2021' && $c['experiences'][0]['en_cours'] === true
        && $c['experiences'][1]['date_fin'] === '12/2020' && $c['experiences'][1]['ville'] === 'Porto-Novo', 'expériences : poste, entreprise, ville, dates, poste actuel');
    ok($c['formations'][0]['annee_fin'] === '2017' && array_column($c['competences'], 'nom') === ['Sage', 'Excel'] && $c['langues'][1] === ['nom' => 'Anglais', 'niveau' => 'Intermédiaire'], 'formation, compétences et niveaux de langue');
    $en = CvTexteBrut::lire("JOHN DOE\nBackend Developer\nNairobi, Kenya\njohn@doe.example\n\nWORK EXPERIENCE\nBackend Developer - Acme Ltd\nJan 2022 - Present\n• Built REST APIs\nJunior Developer - Beta Inc (03/2019 - 12/2021)\n• Maintained PHP services\nEDUCATION\nBSc Computer Science, University of Nairobi, 2015 - 2019\nLANGUAGES\nEnglish - fluent");
    ok($en['prenom'] === 'John' && count($en['experiences']) === 2 && $en['experiences'][0]['entreprise'] === 'Acme Ltd' && $en['experiences'][0]['en_cours'] && $en['formations'][0]['annee_debut'] === '2015', 'CV en anglais, dates sur la ligne suivante');
    ok(! CvTexteBrut::utile(CvTexteBrut::lire('Bonjour, ceci est une facture de 200 euros.')) && CvTexteBrut::utile($c), 'un document qui n\'est pas un CV n\'est pas annoncé comme lu');
    $pf = CvTexteBrut::lire($fr, 'portfolio');
    ok($pf['competences'] === ['Sage', 'Excel'] && $pf['bio'] !== '' && ! isset($pf['date_naissance']), 'même lecture pour le portfolio, dans son format');

    // limite du jour : retenue, puis plus aucun appel
    $cle = config('portfoliohub.openrouter.key');
    config(['portfoliohub.openrouter.key' => 'cle-essai-d090']);
    Http::swap(new Illuminate\Http\Client\Factory());
    Http::fake(['*' => Http::response(['error' => ['message' => 'Rate limit exceeded: free-models-per-day', 'metadata' => ['headers' => ['X-RateLimit-Reset' => (string) ((time() + 3600) * 1000)]]]], 429)]);
    $r = app(AiTextService::class)->complete('s', 'u');
    ok(! $r['success'] && $r['error'] === LimiteIa::MESSAGE && LimiteIa::epuisee(), 'limite du jour atteinte : retenue');
    $avant = count(Http::recorded());
    app(AiTextService::class)->complete('s', 'u');
    eq(count(Http::recorded()), $avant, 'demande suivante : réponse immédiate, aucun appel');
    config(['portfoliohub.openrouter.key' => 'autre-cle-d090']);
    ok(! LimiteIa::epuisee(), 'une nouvelle clé repart de zéro');
    ok(! LimiteIa::noter(['error' => ['message' => 'Rate limit exceeded: 20 requests per minute']]), 'une limite par minute n\'arrête pas la journée');
    config(['portfoliohub.openrouter.key' => 'cle-essai-d090']);

    $cv = ['titre_poste' => 'Comptable', 'profil_resume' => 'Six ans.', 'competences' => [['nom' => 'Word'], ['nom' => 'Sage']], 'experiences' => []];
    $a = app(App\Services\Portfolio\CvAdaptService::class)->adapt($cv, ['titre' => 'Comptable confirmé', 'annonce' => 'La société SOTRAB SARL recrute un comptable confirmé à Cotonou. Maîtrise de Sage et Excel exigée.']);
    ok($a['success'] && $a['sans_ia'] && $a['competences'] === [1, 0] && in_array('Excel', $a['manquants'], true) && ! isset($a['map']['profil_resume']), 'adaptation sans IA : ordre et manques, aucun texte réécrit');
    $l = app(App\Services\Letter\LetterAiService::class)->generate(new App\Models\User(), ['ctx' => ['poste' => 'Assistant comptable', 'entreprise' => 'SOTRAB SARL', 'annonce' => 'Sage exigé', 'cv_text' => $fr]], 'fr', '', null);
    ok($l['success'] && count($l['options']) === 2 && str_contains($l['options'][0], "poste d'Assistant comptable") && str_contains($l['options'][0], "Distrib'Plus SARL") && ! str_contains($l['options'][0], '['), 'lettre sans IA : deux versions avec les faits du CV, sans blanc à remplir');
    $i = (string) file_get_contents($root . '/app/Legacy/pub_api_ai_extract.php');
    ok(str_contains($i, 'CvTexteBrut::lire') && str_contains($i, "'sans_ia' => true"), 'import : le secours est branché');
    Cache::flush();
    config(['portfoliohub.openrouter.key' => $cle]);
    Http::swap(new Illuminate\Http\Client\Factory());
});
