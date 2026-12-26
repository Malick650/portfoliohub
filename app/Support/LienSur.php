<?php

namespace App\Support;

/**
 * Liens saisis par les utilisateurs (projets, vidéos, réseaux…) : une adresse « javascript: », « data: »… exécuterait du code
 * chez les visiteurs du portfolio ou du CV. Appliqué à l'enregistrement ET à l'affichage (données déjà en base), D-067.
 */
final class LienSur
{
    /** Champs qui finissent dans un attribut href / src. */
    private const CHAMPS = '/lien|link|url|href|site|^(facebook|instagram|linkedin|github|twitter|x|tiktok|youtube|behance|dribbble|portfolio)$/i';

    public static function propre(string $v): string
    {
        // Les navigateurs ignorent espaces et caractères de contrôle placés dans le nom du protocole (« java\tscript: »).
        $brut = preg_replace('/[\x00-\x20\x7F]+|\xC2[\x80-\xA0]/', '', html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '';
        if (preg_match('/^([a-z][a-z0-9+\-]*):/i', $brut, $m) && ! in_array(strtolower($m[1]), ['http', 'https', 'mailto', 'tel'], true)) {
            return '';
        }

        return $v;
    }

    /** Nettoie tous les champs de lien d'un tableau, à toute profondeur ; le reste est rendu tel quel. */
    public static function nettoyer(array $donnees): array
    {
        foreach ($donnees as $cle => $v) {
            if (is_array($v)) {
                $donnees[$cle] = self::nettoyer($v);
            } elseif (is_string($v) && is_string($cle) && preg_match(self::CHAMPS, $cle)) {
                $donnees[$cle] = self::propre($v);
            }
        }

        return $donnees;
    }
}
