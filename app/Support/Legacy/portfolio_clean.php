<?php
/**
 * Nettoyage des sections d'un portfolio avant affichage (tous les modèles).
 *
 * Le formulaire envoie parfois des lignes vides (ex. une ligne « Formation »
 * laissée blanche). Le tableau n'est alors pas vide, donc `!empty($portfolio['x'])`
 * est vrai et la section (titre, lien du menu…) s'affiche alors que rien n'a
 * été renseigné. On retire donc ici toutes les lignes sans contenu réel : une
 * section sans élément valide devient un tableau vide et n'est plus affichée.
 *
 * Les critères reprennent exactement ceux des boucles d'affichage des modèles.
 */
if (!function_exists('pf_clean_blank_sections')) {

    /** Valeur texte non vide (après trim) parmi une liste de clés, ou chaîne simple. */
    function pf_has_text($item, array $keys): bool {
        if (!is_array($item)) {
            return trim((string)$item) !== '';
        }
        foreach ($keys as $k) {
            if (isset($item[$k]) && !is_array($item[$k]) && trim((string)$item[$k]) !== '') {
                return true;
            }
        }
        return false;
    }

    /**
     * Variante générique (ancien modèle « marron » à structure différente) :
     * retire les lignes dont toutes les valeurs sont vides.
     */
    function pf_drop_empty_rows($rows): array {
        if (!is_array($rows)) return [];
        return array_values(array_filter($rows, function ($r) {
            if (!is_array($r)) return trim((string)$r) !== '';
            foreach ($r as $v) {
                if (is_array($v) ? !empty($v) : trim((string)$v) !== '') return true;
            }
            return false;
        }));
    }

    function pf_clean_blank_sections(array &$portfolio): void {
        $rules = [
            'competences'          => fn($i) => pf_has_text($i, ['nom']),
            'langues'              => fn($i) => pf_has_text($i, ['nom']),
            'pourquoi_moi'         => fn($i) => pf_has_text($i, ['titre', 'texte', 'raison']),
            'formations'           => fn($i) => pf_has_text($i, ['filiere']),
            'experiences'          => fn($i) => pf_has_text($i, ['lieu']),
            'projets'              => fn($i) => is_array($i) && (
                                          pf_has_text($i, ['titre', 'lien_video', 'video_path', 'lien_projet'])
                                          || !empty($i['photos'])),
            'services'             => fn($i) => pf_has_text($i, ['nom', 'titre']),
            'formations_proposees' => fn($i) => pf_has_text($i, ['titre']),
            'temoignages'          => fn($i) => is_array($i) && pf_has_text($i, ['nom', 'texte']),
            'faq'                  => fn($i) => is_array($i) && pf_has_text($i, ['question']),
        ];
        foreach ($rules as $key => $keep) {
            if (isset($portfolio[$key]) && is_array($portfolio[$key])) {
                $portfolio[$key] = array_values(array_filter($portfolio[$key], $keep));
            }
        }
    }
}
