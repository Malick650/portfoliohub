<?php

namespace App\Support;

/**
 * Filigrane « BROUILLON » des documents non payés (CV et lettres, D-069) : une capture d'écran ou un PDF reste inutilisable.
 * Il fait partie de la page rendue par le serveur ; rien dans le navigateur ne décide de son affichage.
 */
final class Filigrane
{
    /** Image SVG à répéter en fond, à sa taille naturelle (400 × 220 px, chaque mot tient entier dedans). */
    public static function image(): string
    {
        $mot = fn (int $x, int $y): string => '<text x="' . $x . '" y="' . $y . '" text-anchor="middle" font-family="Arial, sans-serif" font-size="25" font-weight="700" letter-spacing="3" fill="rgba(20,20,50,0.13)" transform="rotate(-28 ' . $x . ' ' . $y . ')">BROUILLON</text>';

        return 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="400" height="220" viewBox="0 0 400 220">'
            . $mot(100, 60) . $mot(300, 170) . '</svg>');
    }
}
