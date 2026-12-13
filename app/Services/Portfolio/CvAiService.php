<?php

namespace App\Services\Portfolio;

use App\Services\Ai\AiTextService;
use App\Support\Cv\CvRichText;
use App\Support\Cv\CvSections;
use App\Support\Cv\CvStudioConfig;

/**
 * Fonctions « IA » de l'éditeur de CV : traduction du texte saisi et suggestions de rédaction.
 *
 * Garde-fous :
 *  • on n'envoie au modèle que des champs de TEXTE connus (liste blanche) — jamais noms, e-mails, téléphones, liens, dates ;
 *  • la réponse est VALIDÉE : seules les clés demandées sont acceptées, les valeurs sont nettoyées
 *    (texte enrichi : CvRichText::sanitize) et bornées en longueur ;
 *  • rien n'est enregistré ici : le navigateur applique le résultat au formulaire (modifiable et annulable).
 */
class CvAiService
{
    /** Champs simples traduisibles : clé → longueur maximale. */
    private const SCALARS = ['titre_poste' => 200, 'nationalite' => 80, 'profil_resume' => 4000, 'objectif_professionnel' => 2000];

    /** Champs de liste traduisibles : liste → [champ → longueur maximale]. */
    private const LISTS = [
        'experiences' => ['poste' => 200, 'description' => 3000],
        'formations' => ['diplome' => 200, 'description' => 2000],
        'competences' => ['nom' => 120],
        'langues' => ['langue' => 80],
        'certifications' => ['nom' => 200],
        'centres_interet' => ['interet' => 120],
        'references_pro' => ['poste' => 200],
    ];

    /** Champs contenant du texte enrichi (HTML assaini) : le reste est du texte brut. */
    private const RICH = ['profil_resume', 'objectif_professionnel', 'description', 'html'];

    /**
     * Rubriques ajoutées par l'utilisateur (section_config.extras) : champs traduits par entrée.
     * Les noms d'employeur, villes et dates ne sont jamais envoyés.
     */
    private const EXTRA_ITEM_FIELDS = ['poste' => 120, 'nom' => 80, 'description' => 3000];

    private const MAX_ITEMS = 30;
    private const MAX_TOTAL_CHARS = 14000;


    public function __construct(private readonly AiTextService $ai)
    {
    }

    public function isConfigured(): bool
    {
        return $this->ai->isConfigured();
    }

    /* ─────────────────────────────── traduction ─────────────────────────────── */

    /**
     * Champs à traduire : « chemin » (ex. experiences.0.poste) → texte. Exposé pour que le test et le navigateur
     * partagent exactement la même définition de ce qui est traduit.
     *
     * @param  array<string,mixed>  $cv  charge utile de l'éditeur
     * @return array<string,string>
     */
    public function translatableFields(array $cv): array
    {
        $out = [];
        $total = 0;
        $push = function (string $path, mixed $value, int $max) use (&$out, &$total): void {
            if (! is_string($value) || ($text = trim($value)) === '' || $total >= self::MAX_TOTAL_CHARS) {
                return;
            }
            // Rien à traduire dans une adresse, un numéro ou une valeur sans lettres.
            if (! preg_match('/\p{L}{2,}/u', $text) || preg_match('#^(https?://|www\.)\S+$#i', $text) || filter_var($text, FILTER_VALIDATE_EMAIL)) {
                return;
            }
            $text = mb_substr($text, 0, $max);
            $total += mb_strlen($text);
            $out[$path] = $text;
        };

        foreach (self::SCALARS as $key => $max) {
            $push($key, $cv[$key] ?? null, $max);
        }
        foreach (self::LISTS as $list => $fields) {
            $items = is_array($cv[$list] ?? null) ? array_slice(array_values($cv[$list]), 0, self::MAX_ITEMS) : [];
            foreach ($items as $i => $item) {
                if (! is_array($item)) {
                    continue;
                }
                foreach ($fields as $field => $max) {
                    $push("$list.$i.$field", $item[$field] ?? null, $max);
                }
                // Niveau de langue écrit à la main (« Courant, B2 »…) : traduit ; un niveau choisi dans la liste ne l'est pas (le modèle le traduit).
                if ($list === 'langues' && ($item['niveau_mode'] ?? '') === 'custom') {
                    $push("$list.$i.niveau", $item['niveau'] ?? null, 60);
                }
            }
        }

        // Rubriques ajoutées (cours, stages, qualités, réalisations, rubriques libres…) : chemin « x.<clé>.title|html|<n°>.<champ> ».
        $extras = $cv['section_config']['extras'] ?? null;
        foreach (is_array($extras) ? array_slice($extras, 0, 12, true) : [] as $key => $data) {
            if (! is_string($key) || ! is_array($data) || ! CvSections::isAddable($key) || str_starts_with($key, 'signature')) {
                continue;
            }
            $push("x.$key.title", $data['title'] ?? null, 60);
            $push("x.$key.html", $data['html'] ?? null, 6000);
            $items = is_array($data['items'] ?? null) ? array_slice(array_values($data['items']), 0, self::MAX_ITEMS) : [];
            foreach ($items as $i => $item) {
                if (! is_array($item)) {
                    continue;
                }
                foreach (self::EXTRA_ITEM_FIELDS as $field => $max) {
                    $push("x.$key.$i.$field", $item[$field] ?? null, $max);
                }
            }
        }

        return $out;
    }

    /**
     * @param  array<string,mixed>  $cv
     * @return array{success:true,translations:array<string,string>,count:int}|array{success:false,error:string,status:int}
     */
    public function translate(array $cv, string $lang): array
    {
        if (! isset(CvStudioConfig::languages()[$lang])) {
            return ['success' => false, 'status' => 422, 'error' => 'Langue non prise en charge.'];
        }
        $fields = $this->translatableFields($cv);
        if ($fields === []) {
            return ['success' => false, 'status' => 422, 'error' => 'Aucun texte à traduire dans ce CV.'];
        }
        $target = config('cv_studio.language_english.' . $lang) ?? CvStudioConfig::languages()[$lang];

        $system = "You are a professional CV translator. Translate the VALUES of the JSON object you receive into {$target}.\n"
            . "Rules: keep every key unchanged; keep HTML tags exactly as they are (b, i, u, ul, ol, li, br, a); "
            . "do NOT translate proper nouns (people, companies, schools, cities, countries, products, software names), "
            . "e-mails, URLs, phone numbers, numbers or dates; DO translate common words even when they are short: "
            . "nationalities (e.g. \"Béninoise\" → \"Beninese\"), language names, job titles, degrees, hobbies and skills; "
            . "keep the tone, the structure and the length; "
            . "never add or remove information; no explanations. Reply with ONLY the JSON object.";
        $result = $this->ai->complete($system, json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 3500, 0.1, 'cv_text');
        if (! $result['success']) {
            return $result;
        }

        $data = AiTextService::extractJson($result['text']);
        if ($data === null) {
            return ['success' => false, 'status' => 502, 'error' => "La réponse de l'assistant n'a pas pu être lue. Réessayez."];
        }

        $clean = [];
        foreach ($fields as $path => $original) {
            if (! array_key_exists($path, $data) || ! is_string($data[$path]) || trim($data[$path]) === '') {
                continue;
            }
            $clean[$path] = $this->cleanValue($path, $data[$path]);
        }

        return $clean === []
            ? ['success' => false, 'status' => 502, 'error' => "L'assistant n'a renvoyé aucune traduction exploitable. Réessayez."]
            : ['success' => true, 'translations' => $clean, 'count' => count($clean)];
    }

    /* ─────────────────────────────── suggestions ─────────────────────────────── */

    /**
     * @param  array<string,mixed>  $cv    charge utile de l'éditeur
     * @param  array<string,mixed>  $item  élément concerné : {poste, entreprise} (experience_description), {diplome, etablissement}
     *                                     (formation_description), {deja:[…]} = éléments déjà saisis, à ne pas répéter (listes de mots)
     * @param  string               $field profil_resume | objectif_professionnel | experience_description | formation_description
     *                                     | competences | qualites | interets | logiciels
     * @return array{success:true,suggestions:list<string>}|array{success:false,error:string,status:int}
     */
    public function suggest(string $field, array $cv, string $lang, array $item = []): array
    {
        // Champs de TEXTE (une suggestion = un paragraphe ou une liste à puces) et listes de MOTS COURTS (une suggestion = une puce « + … »).
        $texts = [
            'profil_resume' => 'a professional summary (2 to 3 sentences)',
            'objectif_professionnel' => 'a career objective (1 to 2 sentences)',
            'experience_description' => 'the description of a job as 3 to 4 short bullet points',
            'formation_description' => 'the description of a degree or training as 2 to 3 short bullet points (content, skills acquired)',
        ];
        $lists = [
            'competences' => 'professional skills (each 1 to 4 words)',
            'qualites' => 'personal qualities (each 1 to 3 words)',
            'interets' => 'hobbies and interests (each 1 to 3 words)',
            'logiciels' => 'software and tools (each a product name)',
        ];
        $isList = isset($lists[$field]);
        if (! isset($texts[$field]) && ! $isList) {
            return ['success' => false, 'status' => 422, 'error' => 'Type de suggestion inconnu.'];
        }
        $target = config('cv_studio.language_english.' . $lang) ?? 'French';

        $facts = [];
        if (! empty($cv['titre_poste'])) {
            $facts[] = 'Target job title: ' . $this->plain($cv['titre_poste'], 120);
        }
        $skills = array_filter(array_map(fn ($c) => is_array($c) ? $this->plain($c['nom'] ?? '', 60) : '', array_slice((array) ($cv['competences'] ?? []), 0, 15)));
        if ($skills) {
            $facts[] = 'Skills: ' . implode(', ', $skills);
        }
        foreach (array_slice((array) ($cv['experiences'] ?? []), 0, 4) as $e) {
            if (is_array($e) && ! empty($e['poste'])) {
                $facts[] = 'Experience: ' . $this->plain($e['poste'], 120) . (! empty($e['entreprise']) ? ' at ' . $this->plain($e['entreprise'], 80) : '');
            }
        }
        foreach (array_slice((array) ($cv['formations'] ?? []), 0, 3) as $f) {
            if (is_array($f) && ! empty($f['diplome'])) {
                $facts[] = 'Education: ' . $this->plain($f['diplome'], 120);
            }
        }
        if ($field === 'experience_description') {
            $facts[] = 'Write about THIS job: ' . $this->plain($item['poste'] ?? '', 120) . (! empty($item['entreprise']) ? ' at ' . $this->plain($item['entreprise'], 80) : '');
        }
        if ($field === 'formation_description') {
            $facts[] = 'Write about THIS degree: ' . $this->plain($item['diplome'] ?? '', 120) . (! empty($item['etablissement']) ? ' at ' . $this->plain($item['etablissement'], 80) : '');
        }
        if (count($facts) < 1) {
            return ['success' => false, 'status' => 422, 'error' => "Renseignez d'abord un poste, des compétences ou une expérience pour obtenir des suggestions."];
        }

        if ($isList) {
            $have = array_values(array_filter(array_map(fn ($v) => $this->plain($v, 60), array_slice((array) ($item['deja'] ?? []), 0, 30))));
            $system = "You help write CVs. Suggest 8 {$lists[$field]} in {$target} that fit this profile. "
                . 'Use ONLY the facts provided to judge relevance; never invent employers, degrees or achievements. '
                . ($have ? 'Do NOT repeat any of these already listed: ' . implode(', ', $have) . '. ' : '')
                . 'Plain text only, no numbering, no markdown. Reply with ONLY this JSON: {"suggestions":["…","…"]}';
        } else {
            $format = $field === 'experience_description' || $field === 'formation_description'
                ? 'Each suggestion is an HTML bullet list: <ul><li>…</li></ul>.'
                : 'Each suggestion is plain text, no markdown.';
            $system = "You help write CVs. Write 3 different options for {$texts[$field]} in {$target}. "
                . "Use ONLY the facts provided: never invent employers, schools, degrees, dates, numbers or achievements. "
                . "Be concrete and natural, no clichés, no first-person pronoun at the start. {$format} "
                . 'Reply with ONLY this JSON: {"suggestions":["…","…","…"]}';
        }
        $result = $this->ai->complete($system, implode("\n", $facts), 900, 0.7, 'cv_text');
        if (! $result['success']) {
            return $result;
        }
        $data = AiTextService::extractJson($result['text']);
        $raw = is_array($data['suggestions'] ?? null) ? $data['suggestions'] : [];

        $out = [];
        foreach (array_slice($raw, 0, $isList ? 12 : 5) as $s) {
            if (! is_string($s) || trim($s) === '') {
                continue;
            }
            $out[] = match (true) {
                $isList => $this->plain($s, 60),
                in_array($field, ['experience_description', 'formation_description'], true) => CvRichText::sanitize(mb_substr($s, 0, 1500)),
                default => $this->plain($s, 900),
            };
        }
        $out = array_values(array_unique(array_filter($out)));

        return $out === []
            ? ['success' => false, 'status' => 502, 'error' => "L'assistant n'a pas pu proposer de texte. Réessayez."]
            : ['success' => true, 'suggestions' => $out];
    }

    /* ─────────────────────────────── interne ─────────────────────────────── */

    private function cleanValue(string $path, string $value): string
    {
        $field = substr($path, strrpos('.' . $path, '.'));
        if (in_array($field, self::RICH, true)) {
            return CvRichText::sanitize($value);
        }

        return $this->plain($value, 300);
    }

    private function plain(mixed $value, int $max): string
    {
        // script/style disparaissent avec leur contenu (strip_tags seul garderait le code) avant de retirer les autres balises
        $text = preg_replace('#<(script|style)\b.*?</\1\s*>#is', '', (string) $value) ?? '';

        return mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? ''), 0, $max);
    }
}
