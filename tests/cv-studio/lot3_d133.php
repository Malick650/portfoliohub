<?php
// Lot 3 des demandes du 02/01/2027 (D-133) : lettre remplie depuis le CV, suggestions par métier, IA qui réussit du premier coup.

use App\Services\Ai\AiModels;
use App\Services\Ai\AiTextService;
use App\Services\Letter\LetterService;
use App\Services\Suggestions\SuggestionsMetier;
use App\Support\Visiteur;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

group('Suggestions par métier : sans IA si le métier est connu, une seule demande sinon (D-133)', function () {
    config(['portfoliohub.openrouter.key' => 'sk-test', 'portfoliohub.openrouter.mode' => 'free', 'portfoliohub.openrouter.model' => 'openrouter/free']);
    Cache::flush();
    Http::swap(new \Illuminate\Http\Client\Factory());
    $n = 0;
    Http::fake(function () use (&$n) {
        $n++;

        return Http::response(['model' => 'x/y:free', 'choices' => [['message' => ['content' => '{"competences":["Taille des arbres","<b>Semis</b>","http://pub.test","Taille des arbres"],"logiciels":["Excel"],"interets":["Nature"]}']]]]);
    });
    $s = app(SuggestionsMetier::class);
    $c = $s->pour('Chef comptable', true);
    ok(in_array('Rapprochement bancaire', $c['competences'], true) && in_array('Sage', $c['logiciels'], true) && ! in_array('Excel', $c['competences'], true), 'métier connu : compétences et logiciels séparés');
    eq($n, 0, 'métier connu : aucune demande à l\'IA');
    ok($s->pour('Pépiniériste')['complet'] === false && $n === 0, 'métier inconnu : la lecture simple ne demande rien à l\'IA');
    eq($s->pour('Pépiniériste', true)['competences'], ['Taille des arbres', 'Semis'], 'réponse nettoyée : ni balise, ni adresse, ni doublon');
    $s->pour('pepinieriste', true);
    eq($n, 1, 'même métier : réponse gardée');
    eq($s->pour('a', true)['competences'], [], 'titre trop court : rien');

    // reste du formulaire (D-161)
    $n = 0;
    Http::swap(new \Illuminate\Http\Client\Factory());
    Http::fake(function () use (&$n) {
        $n++;

        return Http::response(['model' => 'x/y:free', 'choices' => [['message' => ['content' => '{"services":["Entretien de jardin","<i>Taille de haies</i>","www.pub.test"],"diplomes":["CAP horticulture"]}']]]]);
    });
    $p = $s->enPlus('Jardinier');
    ok($n === 0 && $p['services'] === [] && count($p['atouts']) === 6 && count($p['questions']) === 6 && $p['diplomes'] !== [], 'portfolio : points forts, questions et diplômes courants sans IA');
    $p = $s->enPlus('Jardinier', true);
    ok($p['services'] === ['Entretien de jardin', 'Taille de haies'] && $p['diplomes'] === ['CAP horticulture'], 'portfolio : services et diplômes du métier, réponse nettoyée');
    $s->enPlus('jardinier', true);
    eq($n, 1, 'services : une seule demande à l\'IA par métier');
});

group('IA gratuite : le modèle qui vient de réussir passe devant, réponse illisible → modèle suivant (D-133)', function () {
    config(['portfoliohub.openrouter.key' => 'sk-test', 'portfoliohub.openrouter.mode' => 'free', 'portfoliohub.openrouter.model' => 'openrouter/free']);
    Cache::flush();
    Http::swap(new \Illuminate\Http\Client\Factory());
    $suite = ['Désolé, voici du texte sans données', '{"ok":1}'];
    $n = 0;
    Http::fake(function () use (&$suite, &$n) {
        return Http::response(['model' => 'bon/modele:free', 'choices' => [['message' => ['content' => $suite[min($n++, 1)]]]]]);
    });
    $r = app(AiTextService::class)->complete('Reply with ONLY this JSON: {"ok":1}', 'x', 50, 0.1, 'letter');
    ok($r['success'] && $r['text'] === '{"ok":1}' && $n === 2, 'réponse illisible : un deuxième essai part tout seul');
    eq(AiModels::forService('letter'), ['bon/modele:free', 'openrouter/free'], 'le modèle qui a réussi est essayé en premier');
    eq(AiModels::forService('cv_import'), ['openrouter/free'], 'images : liste à part');
    AiModels::signaler('bon/modele:free');
    eq(AiModels::forService('letter'), ['openrouter/free'], 'en panne : il laisse sa place');
    AiModels::retenir('letter', 'openai/gpt-4o-mini');
    eq(AiModels::forService('letter'), ['openrouter/free'], 'jamais de modèle payant retenu en mode Gratuit');
    Cache::flush();
});

group('Lettre depuis un CV : tout est rempli, aucune fausse adresse (D-133)', function () {
    $cv = (new \App\Models\Cv())->forceFill(['prenom' => 'Awa', 'nom' => 'Koffi', 'titre_poste' => 'Comptable', 'email' => 'visiteur-abc@visiteur.invalid', 'localisation' => 'Cotonou',
        'competences' => json_encode([['nom' => 'Paie'], ['nom' => 'Excel']]), 'experiences' => json_encode([['poste' => 'Aide-comptable', 'entreprise' => 'Sogema']]), 'formations' => '[]']);
    $textes = app(\App\Services\Letter\LetterAiService::class)->composer(\App\Support\Letter\LetterContent::defaults('fr'), 'fr', $cv);
    $p = (new ReflectionMethod(LetterService::class, 'profileOf'))->invoke(app(LetterService::class), $cv, 'fr') + ['textes' => $textes];
    ok(count($p['textes']) === 2 && str_contains($p['textes'][0], "Aide-comptable chez Sogema") && str_contains($p['textes'][0], 'Paie et Excel'), 'deux textes composés avec le CV');
    ok(! str_contains($p['textes'][0], 'Votre offre'), 'sans offre choisie, la lettre ne parle pas d\'une offre');
    eq($p['email'], '', 'adresse provisoire d\'un essai sans compte : jamais écrite');
    eq(Visiteur::emailPublic('a@b.bj'), 'a@b.bj', 'vraie adresse conservée');
});
