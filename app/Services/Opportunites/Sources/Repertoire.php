<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Sources;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Reglages;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Répertoire des sources de travail (table sources, spécification § 7.5, § 7.9.7 et § 11) :
 *  - une source n'y entre que si elle a donné une offre valide, ou après vérification (jamais « parce qu'elle a été vue ») ;
 *  - candidat → actif : 3 offres valides avec au moins 60 % de résultats valides (2 pour une chaîne Telegram) ;
 *  - actif → pause : 3 passages vides (4 pour Facebook), réexamen après 30 jours ;
 *  - rendement = 0,7 × rendement + 0,3 × (valides / résultats) ; fiabilité = 0,8 × fiabilité + 0,2 × (100 − arnaque moyenne).
 * Une source active qui a une page de liste passe en lecture directe : elle ne coûte plus aucun appel payant.
 */
final class Repertoire
{
    public static function disponible(): bool
    {
        return Schema::hasTable('sources');
    }

    /** Source existante pour (canal, identifiant, pays, service). */
    public static function trouver(string $canal, string $identifiant, string $pays, string $service): ?object
    {
        return DB::table('sources')->where(['canal' => $canal, 'identifiant' => $identifiant, 'pays' => $pays, 'service' => $service])->first();
    }

    /**
     * Inscrit (ou retrouve) une source candidate. Jamais d'écrasement : une source existante garde son statut,
     * sauf « pause » dont le réexamen est échu (elle redevient candidate).
     */
    public static function inscrire(array $src, string $pays, string $service, string $origine = 'decouverte', array $config = []): int
    {
        $w = ['canal' => $src['canal'], 'identifiant' => mb_substr($src['identifiant'], 0, 255), 'pays' => $pays, 'service' => $service];
        DB::table('sources')->insertOrIgnore($w + [
            'url' => mb_substr((string) ($src['url'] ?? ''), 0, 600) ?: null, 'type' => $src['type'] ?? 'inconnu', 'origine' => $origine, 'statut' => 'candidat',
            'config_lecture' => $config ? json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
            'lecture_directe' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $s = DB::table('sources')->where($w)->first();
        if ($config && $s) {
            self::configurer((int) $s->id, $config);
        }

        return $s ? (int) $s->id : 0;
    }

    /** Ajoute des clés à config_lecture sans perdre les autres. */
    public static function configurer(int $id, array $ajout): void
    {
        $cfg = self::config(DB::table('sources')->where('id', $id)->value('config_lecture'));
        $cfg = array_replace($cfg, $ajout);
        DB::table('sources')->where('id', $id)->update(['config_lecture' => json_encode($cfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
    }

    public static function config(mixed $json): array
    {
        $c = is_string($json) ? json_decode($json, true) : null;

        return is_array($c) ? $c : [];
    }

    /**
     * Un résultat d'une chasse vient de cette adresse : la source (si elle est connue) compte un résultat de plus,
     * et une offre valide inscrit la source (promotion immédiate, § 7.9.4 cas 1).
     */
    public static function vu(string $url, Contexte $c, bool $valide, int $arnaque = 0): void
    {
        if (! self::disponible()) {
            return;
        }
        $src = Normaliseur::source($url);
        if ($src === null) {
            return;
        }
        $s = self::trouver($src['canal'], $src['identifiant'], $c->pays, $c->service);
        if ($s === null && ! $valide) {
            return;
        }
        $id = $s ? (int) $s->id : self::inscrire($src, $c->pays, $c->service);
        if ($id === 0) {
            return;
        }
        DB::table('sources')->where('id', $id)->update([
            'resultats' => DB::raw('resultats + 1'), 'offres_valides' => DB::raw('offres_valides + ' . ($valide ? 1 : 0)),
            'fiabilite' => DB::raw('ROUND(0.8 * fiabilite + 0.2 * ' . (100 - max(0, min(100, $arnaque))) . ', 2)'),
            'derniere_offre_le' => $valide ? now() : DB::raw('derniere_offre_le'), 'passages_vides' => $valide ? 0 : DB::raw('passages_vides'),
            'famille' => $c->famille !== '' ? mb_substr($c->famille, 0, 40) : DB::raw('famille'), 'updated_at' => now(),
        ]);
        self::promouvoir($id);
    }

    /** Fin du passage d'une lecture directe (ou d'une requête site:) sur une source. */
    public static function apresPassage(int $id, int $resultats, int $valides, int $arnaqueMoyenne = 0): void
    {
        $s = DB::table('sources')->where('id', $id)->first();
        if (! $s) {
            return;
        }
        $vide = $valides === 0;
        $seuil = $s->canal === 'facebook' ? 4 : 3;
        $passages = $vide ? (int) $s->passages_vides + 1 : 0;
        $maj = [
            'requetes' => (int) $s->requetes + 1, 'resultats' => (int) $s->resultats + $resultats, 'offres_valides' => (int) $s->offres_valides + $valides,
            'rendement' => round(0.7 * (float) $s->rendement + 0.3 * ($valides / max(1, $resultats)), 3),
            'fiabilite' => round(0.8 * (float) $s->fiabilite + 0.2 * (100 - max(0, min(100, $arnaqueMoyenne))), 2),
            'passages_vides' => $passages, 'derniere_visite_le' => now(), 'updated_at' => now(),
        ];
        if (! $vide) {
            $maj['derniere_offre_le'] = now();
        }
        // § 7.3 : une chaîne Telegram passe active après UNE lecture qui donne au moins 2 offres valides
        if ($s->canal === 'telegram' && $s->statut === 'candidat' && $valides >= 2) {
            $maj['statut'] = 'actif';
        }
        if ($passages >= $seuil && in_array($s->statut, ['actif', 'candidat'], true)) {
            $maj['statut'] = 'pause';
            $maj['prochain_reexamen_le'] = now()->addDays(max(1, Reglages::entier('reexamen_jours')));
        }
        DB::table('sources')->where('id', $id)->update($maj);
        self::promouvoir($id);
    }

    /** candidat → actif selon les seuils du canal ; active avec page de liste → lecture directe. */
    public static function promouvoir(int $id): void
    {
        $s = DB::table('sources')->where('id', $id)->first();
        if (! $s) {
            return;
        }
        $min = in_array($s->canal, ['telegram', 'facebook'], true) ? 2 : 3;   // § 7.1 : un groupe passe actif après 2 offres valides
        if ($s->statut === 'candidat' && (int) $s->offres_valides >= $min && (int) $s->offres_valides >= 0.6 * max(1, (int) $s->resultats)) {
            DB::table('sources')->where('id', $id)->update(['statut' => 'actif', 'updated_at' => now()]);
            $s->statut = 'actif';
        }
        $cfg = self::config($s->config_lecture);
        if ($s->statut === 'actif' && ! $s->lecture_directe && ($cfg['url_liste'] ?? '') !== '') {
            DB::table('sources')->where('id', $id)->update(['lecture_directe' => true, 'updated_at' => now()]);
        }
    }

    /**
     * Le site refuse notre robot (401, 403, 429) : plus de lecture directe, il reste atteint par Google seulement.
     * La page de liste est gardée de côté (url_liste_bloquee) pour que l'administrateur puisse la réactiver.
     */
    public static function bloquerLecture(int $id): void
    {
        $cfg = self::config(DB::table('sources')->where('id', $id)->value('config_lecture'));
        if (($cfg['url_liste'] ?? '') !== '') {
            $cfg['url_liste_bloquee'] = $cfg['url_liste'];
        }
        unset($cfg['url_liste'], $cfg['etags']);
        $cfg['bloque_le'] = now()->format('Y-m-d H:i:s');
        DB::table('sources')->where('id', $id)->update(['lecture_directe' => false, 'config_lecture' => json_encode($cfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'derniere_visite_le' => now(), 'updated_at' => now()]);
    }

    /** Une offre de cette source a dépassé le seuil d'arnaque : la source perd 10 points de fiabilité (§ 11). */
    public static function signalerArnaque(string $url, Contexte $c): void
    {
        $src = Normaliseur::source($url);
        if ($src === null || ! self::disponible()) {
            return;
        }
        DB::table('sources')->where(['canal' => $src['canal'], 'identifiant' => $src['identifiant'], 'pays' => $c->pays, 'service' => $c->service])
            ->update(['fiabilite' => DB::raw('CASE WHEN fiabilite > 10 THEN fiabilite - 10 ELSE 0 END'), 'updated_at' => now()]);
    }

    /**
     * Sources web à lire directement (gratuit) pour la chasse : actives d'abord, puis candidates qui ont une page de liste,
     * par rendement décroissant ; une source en pause dont le réexamen est échu est réessayée.
     *
     * @return list<object>
     */
    /**
     * Groupes Facebook actifs de ce pays × service, les plus rentables d'abord (F3).
     *
     * @return array<string,int>  identifiant (« groups/emploibenin ») => id de la source
     */
    public static function groupes(Contexte $c, int $max = 3): array
    {
        if (! self::disponible()) {
            return [];
        }

        return DB::table('sources')->where(['canal' => 'facebook', 'pays' => $c->pays, 'service' => $c->service, 'statut' => 'actif'])
            ->where('identifiant', 'like', 'groups/%')
            ->orderByDesc('rendement')->orderByDesc('offres_valides')->orderByDesc('derniere_offre_le')->limit($max)
            ->pluck('id', 'identifiant')->map(fn ($v) => (int) $v)->all();
    }

    public static function aLire(Contexte $c, int $max): array
    {
        if (! self::disponible() || $max <= 0) {
            return [];
        }
        DB::table('sources')->where(['pays' => $c->pays, 'service' => $c->service, 'statut' => 'pause'])
            ->whereNotNull('prochain_reexamen_le')->where('prochain_reexamen_le', '<', now())
            ->update(['statut' => 'candidat', 'passages_vides' => 0, 'prochain_reexamen_le' => null]);

        return DB::table('sources')->where(['pays' => $c->pays, 'service' => $c->service, 'canal' => 'web'])
            ->whereIn('statut', ['actif', 'candidat'])->where('type', '!=', 'ats')
            ->where(fn ($q) => $q->where('lecture_directe', true)->orWhere('config_lecture', 'like', '%"url_liste"%'))
            ->orderByRaw("CASE statut WHEN 'actif' THEN 0 ELSE 1 END")->orderByDesc('rendement')->orderByDesc('offres_valides')
            ->limit($max)->get()->all();
    }

    /** Chaînes Telegram du pays × service à lire (actives d'abord, par rendement). @return list<object> */
    public static function telegram(Contexte $c, int $max): array
    {
        if (! self::disponible() || $max <= 0) {
            return [];
        }

        return DB::table('sources')->where(['pays' => $c->pays, 'service' => $c->service, 'canal' => 'telegram'])
            ->whereIn('statut', ['actif', 'candidat'])
            ->orderByRaw("CASE statut WHEN 'actif' THEN 0 ELSE 1 END")->orderByDesc('rendement')->orderByDesc('offres_valides')
            ->limit($max)->get()->all();
    }

    /** Sources ATS du pays × service (lecture gratuite des API publiques). @return list<object> */
    public static function ats(Contexte $c, int $max): array
    {
        if (! self::disponible() || $max <= 0) {
            return [];
        }

        return DB::table('sources')->where(['pays' => $c->pays, 'service' => $c->service, 'type' => 'ats'])->whereIn('statut', ['actif', 'candidat'])
            ->orderByDesc('rendement')->limit($max)->get()->all();
    }

    /**
     * Domaines web pour les requêtes Google (§ 7.5 module 5 et § 7.9.6) :
     *  - 'actives' : sources actives du pays × service, de la famille de la chasse d'abord ;
     *  - 'candidates' : meilleures candidates (puis sources observées les mieux notées) pas encore lisibles gratuitement ;
     *  - 'connues' : toutes celles à exclure d'une découverte à l'aveugle.
     *
     * @return list<string>
     */
    public static function domaines(Contexte $c, string $quoi, int $max = 14): array
    {
        if (! self::disponible()) {
            return [];
        }
        $q = DB::table('sources')->where(['pays' => $c->pays, 'service' => $c->service, 'canal' => 'web'])->where('type', '!=', 'ats');
        $liste = match ($quoi) {
            'actives' => (clone $q)->where('statut', 'actif')
                ->orderByRaw('CASE WHEN famille = ? THEN 0 ELSE 1 END', [$c->famille])->orderByDesc('rendement')->orderByDesc('offres_valides')
                ->limit($max)->pluck('identifiant')->all(),
            'candidates' => array_merge(
                (clone $q)->where('statut', 'candidat')->where(fn ($w) => $w->whereNull('config_lecture')->orWhere('config_lecture', 'not like', '%"url_liste"%'))
                    ->orderByDesc('offres_valides')->limit($max)->pluck('identifiant')->all(),
                Schema::hasTable('sources_observees') ? DB::table('sources_observees')->where(['pays' => $c->pays, 'service' => $c->service, 'canal' => 'web'])
                    ->whereIn('statut', ['observee', 'en_verification'])->where('score_candidat', '>', 0)
                    ->orderByRaw('CASE WHEN familles LIKE ? THEN 0 ELSE 1 END', ['%"' . str_replace(['%', '_', '"'], '', $c->famille) . '"%'])
                    ->orderByDesc('score_candidat')->limit($max)->pluck('identifiant')->all() : []),
            default => (clone $q)->whereIn('statut', ['actif', 'candidat'])->orderByDesc('offres_valides')->limit($max)->pluck('identifiant')->all(),
        };

        return array_slice(array_values(array_unique(array_filter(array_map('strval', $liste), fn ($d) => ! Normaliseur::exclu($d)))), 0, $max);
    }
}
