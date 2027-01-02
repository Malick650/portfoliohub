<?php

/** Une clé désactivée n'est plus jamais appelée (D-165). */

use App\Services\Ai\AiTextService;
use App\Services\ApiKeyStore;
use App\Services\Opportunites\Budget\ComptesCles;
use App\Support\SecretVault;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

group('Clé désactivée : plus aucun appel (D-165)', function () use ($root) {
    $avant = config('portfoliohub.openrouter.key');
    Schema::dropIfExists('api_keys');
    Schema::create('api_keys', function ($t) {
        $t->id(); $t->string('provider'); $t->string('label')->nullable(); $t->text('key_enc')->nullable(); $t->boolean('is_active')->default(1);
        $t->integer('daily_cap')->nullable(); $t->integer('monthly_quota')->nullable(); $t->string('mode')->nullable();
    });
    $pose = static fn (string $p, string $cle, int $on) => DB::table('api_keys')->insertGetId(['provider' => $p, 'label' => $p, 'key_enc' => SecretVault::encrypt($cle), 'is_active' => $on]);
    config(['portfoliohub.openrouter.key' => 'cle-du-fichier']);
    eq(ApiKeyStore::clesIa(), ['cle-du-fichier'], 'aucune clé enregistrée : celle du fichier .env');
    $a = $pose('openrouter', 'cle-a', 1);
    $b = $pose('openrouter', 'cle-b', 1);
    config(['portfoliohub.openrouter.key' => 'cle-a']);   // retenue au démarrage du programme
    eq(ApiKeyStore::clesIa(), ['cle-a', 'cle-b'], 'deux clés actives, dans l\'ordre');
    DB::table('api_keys')->where('id', $a)->update(['is_active' => 0]);
    eq(ApiKeyStore::clesIa(), ['cle-b'], 'clé désactivée pendant une tâche : écartée aussitôt, l\'autre prend la relève');
    DB::table('api_keys')->where('id', $b)->update(['is_active' => 0]);
    Http::fake();
    $r = (new AiTextService())->complete('s', 'u');
    ok(ApiKeyStore::clesIa() === [] && Http::recorded()->isEmpty() && ! $r['success'] && $r['status'] === 503, 'toutes désactivées : l\'IA répond « désactivée »');
    ok(! ApiKeyStore::relire($a) && Http::recorded()->isEmpty(), 'solde d\'une clé désactivée : jamais relu');
    $pose('serpapi', 'cle-s', 0);
    eq(ComptesCles::utilisables('serpapi'), [], 'recherche d\'offres : clé désactivée jamais choisie');
    ok(! str_contains((string) file_get_contents($root . '/app/Legacy/pub_api_ai_extract.php'), '[OPENROUTER_API_KEY]'), 'lecture de CV : aucune clé de secours');
    ok(str_contains((string) file_get_contents($root . '/app/Services/Payment/PaymentService.php'), "MoyenPaiement::where('active', 1)->orderBy('id')->first()"), 'nouveau paiement : moyen actif seulement');
    Schema::dropIfExists('api_keys');
    config(['portfoliohub.openrouter.key' => $avant]);
});
