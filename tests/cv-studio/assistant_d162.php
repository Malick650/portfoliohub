<?php

/** Assistant de l'espace utilisateur (D-162). */

use App\Models\User;
use App\Services\Aide\Assistant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

group('Assistant : guide d\'abord, IA ensuite, rien de personnel envoyé (D-162)', function () {
    config(['portfoliohub.openrouter.key' => 'sk-test', 'portfoliohub.openrouter.mode' => 'free', 'portfoliohub.openrouter.model' => 'openrouter/free']);
    Cache::flush();
    $envois = [];
    $reponse = "Touchez **« Traduire »** en haut.\nhttps://pub.test <script>x</script>";
    Http::swap(new \Illuminate\Http\Client\Factory());
    Http::fake(function ($q) use (&$envois, &$reponse) {
        $envois[] = json_encode($q->data(), JSON_UNESCAPED_UNICODE);

        return Http::response(['model' => 'x/y:free', 'choices' => [['message' => ['content' => $reponse]]]]);
    });
    $u = new User();
    $u->forceFill(['id' => 9401, 'fullname' => 'Nom Secret', 'email' => 'secret@exemple.test']);
    $a = app(Assistant::class);
    $r = $a->repondre($u, 'mon cv dépasse une page');
    ok($r['success'] && str_contains($r['texte'], 'Tenir sur 1 page') && $envois === [], 'question du guide : réponse immédiate, sans IA');
    $r = $a->repondre($u, 'Comment traduire mon CV en anglais ?', [], '/utilisateur/cv');
    eq(count($envois), 1, 'autre question : une seule demande à l\'IA');
    ok(! str_contains($r['texte'], '**') && ! str_contains($r['texte'], 'http') && ! str_contains($r['texte'], '<'), 'réponse : ni mise en forme, ni adresse, ni balise');
    ok(in_array(['Mes CV', '/utilisateur/cv'], $r['liens'], true), 'lien vers la page utile, choisi par le site et non par l\'IA');
    ok(! str_contains($envois[0], 'Secret') && ! str_contains($envois[0], 'secret@'), 'ni nom ni e-mail envoyés');
    ok(str_contains($envois[0], 'Traduire') || str_contains($envois[0], 'traduire'), 'les passages utiles du guide accompagnent la question');
    $a->repondre($u, 'Comment traduire mon CV en anglais ?');
    eq(count($envois), 1, 'même question : réponse gardée, aucun coût');
    Cache::put('assistant:jour:9401:' . date('Ymd'), Assistant::PAR_JOUR, 600);
    $r = $a->repondre($u, 'Où choisir la couleur de ma lettre ?');
    ok(count($envois) === 1 && ! empty($r['support']) && $r['texte'] !== '', 'limite du jour : passage du guide et bouton vers l\'équipe');
    ok(count(Assistant::propositions('/utilisateur/offres-emploi')) === 3 && Assistant::propositions('/utilisateur/cv') !== Assistant::propositions(''), 'questions proposées selon la page');
});
