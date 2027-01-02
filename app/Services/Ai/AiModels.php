<?php

namespace App\Services\Ai;

use App\Services\SiteConfig;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Choix du modèle OpenRouter pour chaque service, selon le mode de la clé active (Administration › API › OpenRouter) :
 *  - « Gratuit »  : le modèle gratuit (openrouter/free, réglable) pour tous les services ;
 *  - « Optimisé » : pour chaque service, le modèle payant LE MOINS CHER parmi ceux qui font bien ce travail précis
 *                   (liste de candidats ci-dessous, prix lus en direct sur openrouter.ai/api/v1/models), avec relève :
 *                   si un modèle ne répond pas, le suivant est essayé, puis le modèle gratuit.
 * L'administrateur peut imposer un modèle par service (site_config « ai_model.<service> »).
 */
class AiModels
{
    /**
     * service => [libellé, besoin, lecture d'images requise, [jetons envoyés, jetons reçus] d'un appel typique, candidats].
     * Candidats : modèles éprouvés pour la tâche (français, JSON fiable) ; le moins cher disponible est retenu.
     */
    public const SERVICES = [
        'cv_import' => ['Analyse et import du CV', 'Lit un PDF, un Word ou une photo et remplit le formulaire (réponse JSON)', true, [6000, 2500],
            ['mistralai/mistral-small-3.2-24b-instruct', 'google/gemini-2.5-flash-lite', 'openai/gpt-4.1-nano', 'openai/gpt-4o-mini']],
        'cv_text' => ['Rédaction du CV', 'Suggestions de textes, traduction des champs du CV', false, [1500, 1500],
            ['mistralai/mistral-small-3.2-24b-instruct', 'google/gemini-2.5-flash-lite', 'deepseek/deepseek-v3.2', 'openai/gpt-4o-mini']],
        'portfolio_text' => ['Rédaction du portfolio', 'Suggestions de textes : bio, points forts, réalisations, services, offres, FAQ', false, [700, 600],
            ['mistralai/mistral-small-3.2-24b-instruct', 'google/gemini-2.5-flash-lite', 'deepseek/deepseek-v3.2', 'openai/gpt-4o-mini']],
        'portfolio_import' => ['Analyse et import du portfolio', 'Lit les documents et remplit le formulaire du portfolio (réponse JSON)', true, [6000, 2500],
            ['mistralai/mistral-small-3.2-24b-instruct', 'google/gemini-2.5-flash-lite', 'openai/gpt-4.1-nano', 'openai/gpt-4o-mini']],
        'cv_adapt' => ['Adaptation du CV à une offre', 'Réécrit le profil et les expériences selon l\'offre, sans rien inventer (réponse JSON)', false, [4000, 2500],   // texte seul : l'annonce en photo est lue avant, par « ocr » (D-091)
            ['google/gemini-2.5-flash-lite', 'deepseek/deepseek-v3.2', 'openai/gpt-4o-mini']],
        'letter' => ['Lettre de motivation', 'Rédige ou personnalise la lettre à partir du CV et de l\'offre', false, [2000, 1200],
            ['google/gemini-2.5-flash-lite', 'deepseek/deepseek-v3.2', 'mistralai/mistral-small-3.2-24b-instruct', 'openai/gpt-4o-mini']],
        'jobs' => ['Offres d\'emploi', 'Synonymes et métiers proches pour élargir la recherche (réponse très courte)', false, [200, 150],
            ['mistralai/mistral-nemo', 'mistralai/mistral-small-24b-instruct-2501', 'google/gemini-2.5-flash-lite']],
        // Détecteur d'opportunités (19/12/2026) : chaque tâche a son modèle en mode Optimisé (avant : tout passait par « jobs »,
        // dimensionné pour 200 jetons, donc le plus petit modèle lisait aussi les pages d'offres et les images).
        'opp_extract' => ['Détecteur : lecture des offres', 'Lit une page ou un message et en tire les offres (poste, employeur, lieu, dates ; JSON)', false, [2500, 900],
            ['google/gemini-2.5-flash-lite', 'mistralai/mistral-small-3.2-24b-instruct', 'openai/gpt-4.1-nano', 'deepseek/deepseek-v3.2']],
        'opp_scout' => ['Détecteur : éclaireur', 'Propose des sites, groupes et chaînes d\'offres d\'un pays (JSON)', false, [700, 2000],
            ['google/gemini-2.5-flash-lite', 'deepseek/deepseek-v3.2', 'openai/gpt-4o-mini']],
        'ocr' => ['Lecture d\'images', 'Transcrit le texte d\'une affiche ou d\'une capture d\'offre', true, [1500, 1200],
            ['google/gemini-2.5-flash-lite', 'mistralai/mistral-small-3.2-24b-instruct', 'openai/gpt-4.1-nano']],
        'assistant' => ['Assistant du site', 'Répond aux questions des utilisateurs à côté du support (réponse courte)', false, [1300, 150],
            ['google/gemini-2.5-flash-lite', 'mistralai/mistral-small-3.2-24b-instruct', 'openai/gpt-4.1-nano', 'openai/gpt-4o-mini']],
        'analyse' => ['Analyse des chiffres', 'Interprète les ventes et le trafic pour l\'administrateur (totaux seulement)', false, [1500, 900],
            ['deepseek/deepseek-v3.2', 'google/gemini-2.5-flash-lite', 'openai/gpt-4o-mini']],
        'i18n' => ['Traduction de l\'interface', 'Traduit les textes fixes du formulaire dans une nouvelle langue (long, JSON)', false, [3000, 4000],
            ['google/gemini-2.5-flash-lite', 'mistralai/mistral-small-3.2-24b-instruct', 'deepseek/deepseek-v3.2']],
    ];

    public static function freeModel(): string
    {
        $m = trim((string) config('portfoliohub.openrouter.model'));

        return $m !== '' ? $m : 'openrouter/free';
    }

    /** 'free' ou 'optimized' : mode de la clé OpenRouter active (réglé au démarrage par AppServiceProvider). */
    public static function mode(): string
    {
        return config('portfoliohub.openrouter.mode') === 'optimized' ? 'optimized' : 'free';
    }

    /**
     * Modèles à essayer, dans l'ordre, pour ce service.
     *
     * @return list<string>
     */
    public static function forService(string $service): array
    {
        $free = self::freeModel();
        if (self::mode() !== 'optimized' || ! isset(self::SERVICES[$service])) {
            // Le routeur gratuit choisit un modèle au hasard : celui qui vient de bien répondre passe devant (D-133).
            $bons = array_values(array_filter(self::bons($service), fn ($m) => $m !== $free && ! Cache::has(self::cleEchec($m))));

            return array_values(array_unique(array_filter([$bons[0] ?? null, $free, $bons[1] ?? null])));
        }
        $list = [];
        $forced = trim((string) SiteConfig::get('ai_model.' . $service, ''));
        if ($forced !== '') {
            $list[] = $forced;
        }
        foreach (self::ranked($service) as $row) {
            $list[] = $row['id'];
        }
        // un modèle qui vient d'échouer passe derrière les autres : personne n'attend deux fois la même panne
        $list = array_values(array_unique($list));
        usort($list, fn ($a, $b) => (int) Cache::has(self::cleEchec($a)) <=> (int) Cache::has(self::cleEchec($b)));
        $list = array_slice($list, 0, 3);   // 3 modèles payants au plus, puis le gratuit en dernier recours
        $list[] = $free;

        return array_values(array_unique($list));
    }

    /** Modèle gratuit qui vient de réussir : retenu trois jours, à part pour les images. Seuls les noms « …:free » sont gardés (jamais de modèle payant). */
    public static function retenir(string $service, mixed $reel): void
    {
        if (self::mode() === 'optimized' || ! is_string($reel) || ! preg_match('~^[a-z0-9._-]+/[a-z0-9._-]+:free$~', $reel) || $reel === self::freeModel()) {
            return;
        }
        $liste = self::bons($service);
        if (($liste[0] ?? '') !== $reel) {
            Cache::put(self::cleBons($service), array_slice(array_values(array_unique([$reel, ...$liste])), 0, 3), 259200);
        }
    }

    /** @return list<string> */
    private static function bons(string $service): array
    {
        $l = Cache::get(self::cleBons($service), []);

        return is_array($l) ? array_values(array_filter($l, 'is_string')) : [];
    }

    private static function cleBons(string $service): string
    {
        return 'ia:bons:' . ((self::SERVICES[$service][2] ?? false) ? 'image' : 'texte');
    }

    /** Modèle payant injoignable, trop lent ou indisponible : mis derrière les autres pendant dix minutes (D-091). */
    public static function signaler(string $modele): void
    {
        if ($modele !== self::freeModel()) {
            Cache::put(self::cleEchec($modele), 1, 600);
        }
    }

    private static function cleEchec(string $modele): string
    {
        return 'ia:echec:' . sha1($modele);
    }

    /** Modèle effectivement utilisé en premier pour ce service (affichage dans l'administration). */
    public static function current(string $service): string
    {
        return self::forService($service)[0];
    }

    /**
     * Candidats du service classés du moins cher au plus cher (coût d'un appel typique), avec leurs prix.
     * Sans accès à la liste d'OpenRouter : ordre de la liste des candidats.
     *
     * @return list<array{id:string,cost:?float,in:?float,out:?float}>
     */
    public static function ranked(string $service): array
    {
        [, , $vision, [$tin, $tout], $cands] = self::SERVICES[$service];
        $cat = self::catalog();
        $rows = [];
        foreach ($cands as $i => $id) {
            if ($cat !== [] && ! isset($cat[$id])) {
                continue;   // retiré d'OpenRouter
            }
            $m = $cat[$id] ?? null;
            if ($m && $vision && ! $m['image']) {
                continue;
            }
            $cost = $m ? ($m['in'] * $tin + $m['out'] * $tout) : null;
            $rows[] = ['id' => $id, 'cost' => $cost, 'in' => $m['in'] ?? null, 'out' => $m['out'] ?? null, 'i' => $i];
        }
        if ($rows === []) {   // tous les candidats ont disparu d'OpenRouter : ceux des autres services prennent la relève (D-091)
            foreach (array_unique(array_merge(...array_values(array_map(fn ($s) => $s[4], self::SERVICES)))) as $i => $id) {
                if (($m = $cat[$id] ?? null) && (! $vision || $m['image'])) {
                    $rows[] = ['id' => $id, 'cost' => $m['in'] * $tin + $m['out'] * $tout, 'in' => $m['in'], 'out' => $m['out'], 'i' => $i];
                }
            }
        }
        usort($rows, fn ($a, $b) => [$a['cost'] ?? INF, $a['i']] <=> [$b['cost'] ?? INF, $b['i']]);

        return array_map(fn ($r) => ['id' => $r['id'], 'cost' => $r['cost'], 'in' => $r['in'], 'out' => $r['out']], $rows);
    }

    /**
     * Prix des modèles payants d'OpenRouter (liste publique, sans clé), gardée 12 h en cache.
     *
     * @return array<string,array{in:float,out:float,image:bool}> prix en dollars par jeton
     */
    public static function catalog(): array
    {
        if (Cache::has('ph_openrouter_models_down')) {
            return [];   // liste injoignable il y a peu : pas de nouvelle attente de 10 s à chaque appel
        }
        try {
            return Cache::remember('ph_openrouter_models', 43200, function () {
                $r = Http::timeout(10)->acceptJson()->get('https://openrouter.ai/api/v1/models');
                if (! $r->ok()) {
                    throw new \RuntimeException('liste indisponible');   // rien en cache : nouvel essai au prochain appel
                }
                $out = [];
                foreach ((array) $r->json('data', []) as $m) {
                    $id = (string) ($m['id'] ?? '');
                    if ($id === '') {
                        continue;
                    }
                    $out[$id] = ['in' => (float) ($m['pricing']['prompt'] ?? 0), 'out' => (float) ($m['pricing']['completion'] ?? 0),
                        'image' => in_array('image', (array) ($m['architecture']['input_modalities'] ?? []), true)];
                }

                return $out;
            });
        } catch (\Throwable) {
            try {
                Cache::put('ph_openrouter_models_down', 1, 600);
            } catch (\Throwable) {
            }

            return [];
        }
    }

    /**
     * Tableau pour l'administration : service, besoin, modèle utilisé, coût estimé pour 1 000 appels, candidats.
     *
     * @return list<array<string,mixed>>
     */
    public static function overview(): array
    {
        $out = [];
        foreach (self::SERVICES as $key => [$label, $need]) {
            $ranked = self::ranked($key);
            $out[] = ['key' => $key, 'label' => $label, 'need' => $need, 'model' => self::current($key),
                'forced' => (string) SiteConfig::get('ai_model.' . $key, ''),
                'candidates' => array_map(fn ($r) => ['id' => $r['id'], 'per1000' => $r['cost'] === null ? null : round($r['cost'] * 1000, 2)], $ranked)];
        }

        return $out;
    }
}
