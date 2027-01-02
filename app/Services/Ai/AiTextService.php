<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Appel d'un modèle de texte via OpenRouter (configuration : config/portfoliohub.php → « openrouter »).
 *
 * Volontairement minimal : un message système, un message utilisateur, un texte en retour. Les erreurs sont
 * renvoyées sous forme de tableau (jamais d'exception vers le contrôleur) avec un message prêt à afficher.
 * Utilise le client HTTP de Laravel, donc entièrement testable avec Http::fake().
 */
class AiTextService
{
    /** Durée maximale de tous les essais réunis, en secondes. */
    private const DELAI_TOTAL = 70;

    public function isConfigured(): bool
    {
        $key = (string) config('portfoliohub.openrouter.key');

        return $key !== '' && $key !== 'VOTRE_CLE_OPENROUTER_ICI';
    }

    /**
     * $valide(texte) : false si la réponse est inutilisable (vide de sens, champs manquants) ; un autre modèle est alors essayé sans nouveau clic (D-136).
     *
     * @return array{success:true,text:string,model:string}|array{success:false,error:string,status:int}
     */
    public function complete(string $system, string $user, int $maxTokens = 1500, float $temperature = 0.3, string $service = '', array $images = [], ?callable $valide = null): array
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'status' => 503, 'error' => "L'assistant IA est désactivé pour le moment."];
        }

        if (LimiteIa::epuisee()) {
            return ['success' => false, 'status' => 429, 'error' => LimiteIa::MESSAGE];   // connu d'avance : pas d'attente (D-090)
        }

        // Modèles à essayer pour ce service (mode Gratuit : le modèle gratuit ; mode Optimisé : le moins cher adapté, puis relève).
        $models = AiModels::forService($service);
        $fail = ['success' => false, 'status' => 502, 'error' => "L'assistant IA n'a pas pu répondre. Réessayez dans un instant."];
        // le routeur gratuit choisit un modèle différent à chaque appel : un 2e essai y a de bonnes chances
        if (count($models) === 1) {
            $models[] = $models[0];
        }
        $cles = \App\Services\ApiKeyStore::clesIa() ?: [(string) config('portfoliohub.openrouter.key')];
        $fin = microtime(true) + self::DELAI_TOTAL;
        $illisible = null;   // réponse reçue mais sans le JSON demandé : gardée si aucun autre modèle ne fait mieux
        $attendJson = str_contains($system, 'ONLY this JSON') || str_contains($system, 'ONLY the JSON') || str_contains($system, 'UNIQUEMENT en JSON');
        foreach ($models as $model) {
            $essai = 0;
            reessai:
            $reste = (int) floor($fin - microtime(true));
            if ($reste < 5) {
                break;   // service lent ou en panne : une réponse claire plutôt qu'une page qui attend plusieurs minutes
            }
            $debut = microtime(true);
            $mesure = static fn (int $http, mixed $corps, bool $texte = true, string $panne = '') => \App\Services\Commande\Mesures::ia($service, $model, $cles[0], $debut, $http, $corps, $texte, $panne);
            try {
                $response = Http::withToken($cles[0])
                    ->withHeaders(['HTTP-Referer' => (string) config('app.url'), 'X-Title' => (string) config('app.name', 'PortfolioHub')])
                    ->connectTimeout(8)
                    ->timeout(min(40, $reste))
                    ->acceptJson()
                    ->post((string) config('portfoliohub.openrouter.url'), [
                        'model' => $model,
                        // $images : adresses « data:image/…;base64,… » jointes au message (lecture d'image, service à vision)
                        'messages' => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $images === [] ? $user
                            : array_merge([['type' => 'text', 'text' => $user]], array_map(fn ($u) => ['type' => 'image_url', 'image_url' => ['url' => $u]], $images))]],
                        'temperature' => $temperature,
                        'max_tokens' => $maxTokens + ($essai > 0 ? 800 : 0),
                        // Sans réflexion (19/12/2026) : le routeur gratuit choisit souvent un modèle « qui réfléchit » ; la réflexion mangeait
                        // tous les jetons et la réponse revenait VIDE (« La suggestion IA n'a pas abouti »). Payant : jetons de réflexion facturés pour rien.
                        'reasoning' => $essai > 0 ? ['effort' => 'low', 'exclude' => true] : ['enabled' => false],
                    ]);
            } catch (Throwable $e) {
                $mesure(0, null, false, $e->getMessage());
                AiModels::signaler($model);
                $fail = ['success' => false, 'status' => 502, 'error' => "L'assistant IA est injoignable pour le moment. Réessayez dans un instant."];

                continue;
            }

            $mesure($response->status(), $response->json(), trim((string) $response->json('choices.0.message.content', '')) !== '');
            if (in_array($response->status(), [401, 402, 403, 429], true) && count($cles) > 1) {
                array_shift($cles);   // clé refusée, crédit épuisé ou limite atteinte : clé suivante, même modèle
                goto reessai;
            }
            if (in_array($response->status(), [401, 403], true)) {
                return ['success' => false, 'status' => 503, 'error' => "L'assistant IA est mal configuré sur ce site."];   // la clé elle-même est refusée
            }
            if ($response->status() === 429 && LimiteIa::noter($response->json()) && LimiteIa::gratuit()) {
                return ['success' => false, 'status' => 429, 'error' => LimiteIa::MESSAGE];
            }
            if ($response->status() === 429) {
                AiModels::signaler($model);
                $fail = ['success' => false, 'status' => 429, 'error' => 'Quota momentanément dépassé. Réessayez dans quelques secondes.'];

                continue;
            }
            if (! $response->successful()) {
                AiModels::signaler($model);
                continue;   // modèle indisponible, crédit épuisé (402)… : modèle suivant
            }

            $text = trim((string) $response->json('choices.0.message.content', ''));
            if ($text !== '' && (($attendJson && self::extractJson($text) === null) || ($valide !== null && ! $valide($text)))) {   // un autre modèle est essayé tout de suite, sans refaire cliquer (D-133)
                AiModels::signaler($model);
                $illisible ??= ['success' => true, 'text' => $text, 'model' => $model];
                continue;
            }
            if ($text !== '') {
                AiModels::retenir($service, $response->json('model'));

                return ['success' => true, 'text' => $text, 'model' => $model];
            }
            // réponse vide coupée par la limite de jetons : même modèle, une fois, avec de la marge et une réflexion courte
            if ($essai === 0 && $response->json('choices.0.finish_reason') === 'length') {
                $essai = 1;
                goto reessai;
            }
            $fail = ['success' => false, 'status' => 502, 'error' => "L'assistant IA a renvoyé une réponse vide. Réessayez."];
        }

        return $illisible ?? $fail;
    }

    /** Extrait un objet JSON d'une réponse de modèle (avec ou sans bloc ```json … ```). */
    public static function extractJson(string $text): ?array
    {
        $text = trim(preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($text)) ?? $text);
        $data = json_decode($text, true);
        if (is_array($data)) {
            return $data;
        }
        $a = strpos($text, '{');
        $b = strrpos($text, '}');
        if ($a === false || $b === false || $b <= $a) {
            return null;
        }
        $data = json_decode(substr($text, $a, $b - $a + 1), true);

        return is_array($data) ? $data : null;
    }
}
