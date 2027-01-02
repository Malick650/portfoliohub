<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Classement;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Apprentissage\ProfilRecherche;
use App\Services\Opportunites\Noyau\Pays;
use App\Services\Opportunites\Noyau\Texte;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Offres proposées dans la langue du pays du compte (D-178) : une personne du Bénin ne reçoit pas d'offres du Nigeria ou du Ghana,
 * sauf si elle a elle-même cherché ou choisi ces pays. Une offre à distance est jugée sur la langue de son texte.
 */
final class LangueOffres
{
    private const MOTS = [
        'fr' => 'le|la|les|des|et|pour|une|dans|du|vous|nous|avec|est|sur|votre|notre|au|en',
        'en' => 'the|and|of|to|for|with|you|we|our|is|are|will|your|this|in|as',
        'es' => 'el|los|las|y|para|una|con|del|nuestro|tu|es|por|en',
        'pt' => 'o|os|as|e|para|uma|com|do|da|nosso|voce|em|nao',
        'de' => 'der|die|das|und|fur|mit|wir|sie|ist|ein|eine|zu|im',
        'it' => 'il|gli|e|per|una|con|del|della|nostro|di|che|sono',
    ];

    /** Pays du compte (paramètres), la référence ; à défaut celui du profil de recherche. */
    public static function reference(int $userId): ?string
    {
        $c = $userId > 0 && Schema::hasColumn('users', 'country') ? JobSearchEngine::resolveCountry((string) DB::table('users')->where('id', $userId)->value('country')) : null;

        return $c ?? (Schema::hasTable('profils_recherche') ? (DB::table('profils_recherche')->where('user_id', $userId)->value('pays') ?: null) : null);
    }

    /** Pays que la personne a voulus elle-même, plus le sien. @return list<string> vide : pays inconnu, rien à filtrer */
    public static function pays(int $userId): array
    {
        $ref = self::reference($userId);
        if ($ref === null) {
            return [];
        }
        $l = [$ref];
        if (($p = ProfilRecherche::charger($userId)) !== null) {
            $l = array_merge($l, $p['pays_ouverts'], $p['modifie'] && $p['pays'] ? [$p['pays']] : []);
        }
        if (Schema::hasTable('recherches_historique')) {
            $l = array_merge($l, DB::table('recherches_historique')->where('user_id', $userId)->where('created_at', '>=', now()->subDays(180))->distinct()->limit(30)->pluck('pays')->all());
        }

        return array_values(array_unique(array_filter($l, fn ($x) => is_string($x) && strlen($x) === 2)));
    }

    /** @param list<string> $pays  pays de la personne (voir pays()) */
    public static function convient(array $pays, ?string $paysOffre, string $texte): bool
    {
        if ($pays === [] || in_array($paysOffre, $pays, true)) {
            return true;
        }
        $langues = array_unique(array_map(Pays::langue(...), $pays));
        if ($paysOffre && Pays::langue($paysOffre) !== Pays::langue($pays[0])) {
            return false;   // un pays d'une autre langue n'est proposé que s'il a été demandé lui-même
        }
        $l = self::langueDe($texte);

        return $l === null || in_array($l, $langues, true);
    }

    /** @param list<array<string,mixed>> $offres  @return list<array<string,mixed>> */
    public static function garder(array $pays, array $offres): array
    {
        return $pays === [] ? $offres : array_values(array_filter($offres, fn ($o) => self::convient($pays, JobSearchEngine::resolveCountry((string) ($o['pays'] ?? '')), $o['titre'] . ' ' . ($o['resume'] ?? ''))));
    }

    /** Langue d'un texte d'après ses petits mots ; null quand il est trop court ou qu'on hésite. */
    public static function langueDe(string $texte): ?string
    {
        $n = ' ' . Texte::normaliser(mb_substr(strip_tags($texte), 0, 1500)) . ' ';
        $s = [];
        foreach (self::MOTS as $l => $re) {
            $s[$l] = preg_match_all('/(?<= )(?:' . $re . ')(?= )/', $n);
        }
        arsort($s);
        [$a, $b] = array_slice(array_values($s), 0, 2);

        return $a >= 4 && $a >= 1.5 * $b ? (string) array_key_first($s) : null;
    }
}
