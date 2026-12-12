<?php

namespace App\Support\Cv;

/**
 * Mise en forme des DONNÉES d'un CV saisies dans l'éditeur — source unique, partagée par :
 *   • l'enregistrement  (App\Services\Portfolio\CvService::save)
 *   • l'aperçu en direct (App\Http\Controllers\User\CvPreviewController)
 * Ce que l'aperçu affiche est donc exactement ce qui sera enregistré (mêmes limites, mêmes éléments écartés).
 *
 * Cette classe ne touche ni à la base, ni aux fichiers (les photos sont traitées par le service d'enregistrement).
 */
final class CvContent
{
    public const JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;

    /** Champs texte simples : colonne => longueur maximale. */
    private const TEXT_FIELDS = [
        'prenom' => 100, 'nom' => 100, 'titre_poste' => 200, 'email' => 191, 'telephone' => 30,
        'whatsapp' => 30, 'localisation' => 150, 'nationalite' => 100,
    ];

    /** Listes : colonne => clés obligatoires (un élément sans elles est écarté). */
    public const LISTS = [
        'competences' => ['nom'],
        'langues' => ['langue'],
        'formations' => ['diplome', 'etablissement'],
        'experiences' => ['poste', 'entreprise'],
        'projets' => ['nom'],
        'certifications' => ['nom'],
        'centres_interet' => ['interet'],
        'references_pro' => ['nom'],
    ];

    /**
     * Colonnes de contenu d'un CV, prêtes à être enregistrées OU rendues par un modèle (listes encodées en JSON,
     * comme en base). Le texte enrichi est assaini ici.
     *
     * @param  array<string,mixed>  $data      charge utile de l'éditeur
     * @param  array|null           $projets   projets déjà traités (photos enregistrées) ; sinon nettoyés ici
     * @return array<string,mixed>
     */
    public static function attributes(array $data, ?array $projets = null): array
    {
        $trim = fn (string $k, int $max = 255): string => mb_substr(trim((string) ($data[$k] ?? '')), 0, $max);
        $nullable = fn (string $k): ?string => ! empty($data[$k]) ? trim((string) $data[$k]) : null;
        $enc = fn ($v): string => json_encode($v ?? [], self::JSON_FLAGS) ?: '[]';

        $date = $nullable('date_naissance');
        $date = $date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : null;

        $attributes = [];
        foreach (self::TEXT_FIELDS as $k => $max) {
            $attributes[$k] = $trim($k, $max);
        }
        $attributes += [
            'date_naissance' => $date,
            'lieu_naissance' => $nullable('lieu_naissance'),
            'genre' => $nullable('genre'),
            'situation_matrimoniale' => self::situation($data['situation_matrimoniale'] ?? null),
            'profil_resume' => CvRichText::sanitize((string) ($data['profil_resume'] ?? '')),
            'objectif_professionnel' => CvRichText::sanitize((string) ($data['objectif_professionnel'] ?? '')),
            'linkedin' => self::url($data['linkedin'] ?? ''),
            'github' => self::url($data['github'] ?? ''),
            'portfolio_url' => self::url($data['portfolio_url'] ?? ''),
            'site_web' => self::url($data['site_web'] ?? ''),
        ];

        foreach (self::LISTS as $column => $required) {
            $items = $column === 'projets' && $projets !== null
                ? $projets
                : cvCleanItems($data[$column] ?? [], $required);
            $attributes[$column] = $enc(self::sanitizeRichItems($items));
        }

        return $attributes;
    }

    /** Taille de la colonne `cv.situation_matrimoniale` : au-delà, MySQL (mode strict) refuserait l'enregistrement. */
    public const SITUATION_MAX = 30;

    /**
     * Situation matrimoniale : une clé de la liste (« celibataire », « marie »…) OU un texte libre (choix « Autre (je précise) »).
     * Le texte libre est affiché tel quel sur le CV : on retire les balises, on réduit les espaces et on coupe à la taille de la
     * colonne. Les modèles échappent de toute façon la valeur à l'affichage ; ce nettoyage évite surtout de stocker du balisage.
     */
    public static function situation(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }
        $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $value)));
        $text = trim(mb_substr($text, 0, self::SITUATION_MAX));

        return $text === '' ? null : $text;
    }

    /** « monsite.com » → « https://monsite.com » ; chaîne vide si l'adresse n'est pas valide. */
    public static function url(mixed $value): string
    {
        $v = trim((string) $value);
        if ($v === '') {
            return '';
        }
        if (! preg_match('#^https?://#i', $v)) {
            $v = 'https://' . ltrim($v, '/');
        }

        return filter_var($v, FILTER_VALIDATE_URL) ? mb_substr($v, 0, 255) : '';
    }

    /**
     * Assainit le champ « description » (texte enrichi) de chaque élément d'une liste.
     *
     * @param  array<int,mixed>  $items
     * @return array<int,mixed>
     */
    private static function sanitizeRichItems(array $items): array
    {
        foreach ($items as $i => $item) {
            if (is_array($item) && isset($item['description']) && is_string($item['description'])) {
                $items[$i]['description'] = CvRichText::sanitize($item['description']);
            }
        }

        return $items;
    }
}
