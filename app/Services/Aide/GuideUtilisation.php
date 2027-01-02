<?php

declare(strict_types=1);

namespace App\Services\Aide;

/** Guide d'utilisation illustré (D-160) : textes et positions des éléments encerclés. Un élément absent d'une image n'y est pas expliqué. */
final class GuideUtilisation
{
    /** @return array{chapitres:list<array<string,mixed>>,faq:list<array{0:string,1:string}>} */
    public static function tout(): array
    {
        $g = self::lire('guide.json');
        $pos = self::lire('positions.json');
        foreach ($g['chapitres'] as &$c) {
            foreach ($c['ecrans'] as &$e) {
                $e['vues'] = [];
                foreach (['ordi', 'tel'] as $f) {
                    $p = $pos[$e['id']][$f] ?? null;
                    $image = '/img/guide/' . $e['id'] . '-' . $f . '.webp';
                    if ($p === null || ($e[$f] ?? null) === false || ! is_file(public_path(ltrim($image, '/')))) {
                        continue;
                    }
                    $points = [];
                    foreach ($e['points'] as $i => $x) {
                        if (! empty($p['p'][$i])) {
                            $points[] = ['n' => $x['n'], 'x' => $x['x'], 'zone' => $p['p'][$i]];
                        }
                    }
                    $e['vues'][$f] = ['image' => $image . '?v=' . (int) filemtime(public_path(ltrim($image, '/'))), 'l' => $p['l'], 'h' => $p['h'], 'points' => $points];
                }
            }
            unset($e);
            $c['ecrans'] = array_values(array_filter($c['ecrans'], fn ($e) => $e['vues'] !== []));
        }

        return $g;
    }

    /** @return array<string,mixed> */
    private static function lire(string $f): array
    {
        // espace insécable devant « : ; ! ? » et dans les guillemets : aucun signe seul en début de ligne
        $t = (string) preg_replace(['/ (?=[:;!?»])/u', '/(?<=«) /u'], "\u{00A0}", (string) file_get_contents(resource_path('guide/' . $f)));

        return (array) json_decode($t, true, 32, JSON_THROW_ON_ERROR);
    }
}
