<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Sources;

use App\Services\Opportunites\Chercheurs\SitesWeb\Ats;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Pays;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Services\Registre as Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Le répertoire qui s'agrandit tout seul (spécification § 7.9). Après chaque réponse déjà payée (même lue dans le cache)
 * et après chaque page lue, toutes les sources présentes sont notées dans sources_observees. Aucun appel n'est fait
 * pour récolter. Une source n'entre dans le répertoire de travail (sources) que :
 *  1. si elle a donné une offre valide (promotion immédiate, Repertoire::vu) ;
 *  2. si elle revient avec un signal (au moins 2 apparitions avec un mot déclencheur, dans 2 chasses, sous 30 jours) ;
 *  3. si elle a l'air locale et spécialisée (domaine national ou nom « emploi / job / recrut… ») avec au moins 1 signal.
 * Pour les cas 2 et 3, une vérification gratuite est lancée (TacheVerificationSources), 10 au plus par chasse.
 * Les réseaux (Facebook, LinkedIn, X, Instagram, TikTok) ne sont pas relus : le résultat Google qui les a montrés,
 * avec son mot déclencheur, tient lieu de vérification ; ils sont jugés à leur premier usage.
 * Rien n'est jamais montré à l'utilisateur depuis sources_observees.
 */
final class Recolte
{
    private const RESEAUX = ['facebook', 'linkedin', 'x', 'instagram', 'tiktok'];

    /**
     * Réponse SerpApi (google ou google_jobs).
     *
     * @return list<int> sources observées à vérifier
     */
    public static function depuisReponse(array $reponse, string $moteur, Contexte $c, int $chasseId): array
    {
        $vues = [];
        if ($moteur === 'google_jobs') {
            foreach ((array) ($reponse['jobs_results'] ?? []) as $j) {
                if (! is_array($j)) {
                    continue;
                }
                $signal = self::signal((string) ($j['title'] ?? ''), (string) ($j['description'] ?? ''), $c);
                foreach ((array) ($j['apply_options'] ?? []) as $a) {
                    $vues[] = [(string) ($a['link'] ?? ''), $signal];
                }
                // « via emploi.bj » : le site nommé, même quand le lien « Postuler » mène ailleurs
                if (preg_match('/\b([a-z0-9-]+(?:\.[a-z0-9-]+)*\.[a-z]{2,})\b/i', (string) ($j['via'] ?? ''), $m)) {
                    $vues[] = ['https://' . strtolower($m[1]) . '/', $signal];
                }
            }
        } else {
            foreach ((array) ($reponse['organic_results'] ?? []) as $o) {
                if (is_array($o)) {
                    $vues[] = [(string) ($o['link'] ?? ''), self::signal((string) ($o['title'] ?? ''), (string) ($o['snippet'] ?? ''), $c)];
                }
            }
        }

        return self::noter($vues, $c, $chasseId, $moteur === 'google_jobs' ? 'google_jobs' : 'google');
    }

    /**
     * Page lue (liste ou offre) : liens sortants vers des ATS, des groupes, des chaînes, des sites voisins ;
     * hiringOrganization.sameAs / url du JSON-LD.
     *
     * @param  list<string>  $liens
     * @return list<int>
     */
    public static function depuisPage(string $urlPage, array $liens, Contexte $c, int $chasseId, bool $pageAvecSignal = true): array
    {
        $hotePage = Normaliseur::source($urlPage)['identifiant'] ?? '';
        $vues = [];
        foreach (array_slice(array_unique($liens), 0, 300) as $l) {
            $src = Normaliseur::source($l);
            if ($src === null || ($src['canal'] === 'web' && $src['identifiant'] === $hotePage)) {
                continue;
            }
            $vues[] = [$l, $pageAvecSignal && ($src['canal'] !== 'web' || Normaliseur::estSpecialise($src['identifiant']))];
        }
        foreach (Ats::depuisLiens($liens) as $a) {
            $vues[] = ['ats:' . $a['type'] . ':' . $a['entreprise'], true];
        }

        return self::noter($vues, $c, $chasseId, 'lecture');
    }

    /** @param list<array{0:string,1:bool}> $vues  @return list<int> */
    private static function noter(array $vues, Contexte $c, int $chasseId, string $vuePar): array
    {
        if (! Schema::hasTable('sources_observees') || $c->pays === '' || strlen($c->pays) !== 2) {
            return [];
        }
        $aVerifier = [];
        $dejaVu = [];
        foreach ($vues as [$url, $signal]) {
            $src = str_starts_with($url, 'ats:') ? self::sourceAts($url) : Normaliseur::source($url);
            if ($src === null || isset($dejaVu[$src['canal'] . '|' . $src['identifiant']])) {
                continue;
            }
            $dejaVu[$src['canal'] . '|' . $src['identifiant']] = true;
            $id = self::observer($src, $c, $chasseId, $signal, $vuePar);
            if ($id !== null) {
                $aVerifier[] = $id;
            }
        }

        return $aVerifier;
    }

    /** @return array{canal:string,identifiant:string,url:string,type:string}|null */
    private static function sourceAts(string $cle): ?array
    {
        [, $type, $entreprise] = array_pad(explode(':', $cle, 3), 3, '');

        return $type !== '' && $entreprise !== '' ? ['canal' => 'web', 'identifiant' => $type . ':' . $entreprise, 'url' => Ats::urlListe($type, $entreprise), 'type' => 'ats'] : null;
    }

    /**
     * Note une apparition. Renvoie l'id de l'observation si elle doit maintenant être vérifiée.
     */
    public static function observer(array $src, Contexte $c, int $chasseId, bool $signal, string $vuePar): ?int
    {
        // déjà une source de travail : rien à observer
        if (Repertoire::disponible() && Repertoire::trouver($src['canal'], $src['identifiant'], $c->pays, $c->service)) {
            return null;
        }
        $w = ['canal' => $src['canal'], 'identifiant' => mb_substr($src['identifiant'], 0, 255), 'pays' => $c->pays, 'service' => $c->service];
        $o = DB::table('sources_observees')->where($w)->first();
        if ($o && $o->statut === 'rejetee') {
            if ($o->rejetee_le && strtotime((string) $o->rejetee_le) > strtotime('-' . max(1, Reglages::entier('rejet_jours')) . ' days')) {
                return null;   // rejetée : plus récoltée pendant 90 jours
            }
            DB::table('sources_observees')->where('id', $o->id)->update(['statut' => 'observee', 'motif_rejet' => null, 'rejetee_le' => null]);
            $o->statut = 'observee';
        }
        if (! $o) {
            // au plus 200 NOUVELLES observations par chasse (§ 7.9.9)
            $place = DB::table('chasses')->where('id', $chasseId)->where('observations', '<', max(0, Reglages::entier('recolte_max_par_chasse')))
                ->update(['observations' => DB::raw('observations + 1')]);
            if ($place !== 1) {
                return null;
            }
            DB::table('sources_observees')->insertOrIgnore($w + ['url_exemple' => mb_substr($src['url'], 0, 600), 'type' => $src['type'], 'vue_par' => $vuePar,
                'premiere_vue_le' => now(), 'derniere_vue_le' => now(), 'statut' => 'observee']);
            $o = DB::table('sources_observees')->where($w)->first();
            if (! $o) {
                return null;
            }
        }
        $familles = json_decode((string) ($o->familles ?? ''), true) ?: [];
        if ($c->famille !== '') {
            $familles[$c->famille] = (int) ($familles[$c->famille] ?? 0) + 1;
        }
        $nouvelleChasse = (int) ($o->derniere_chasse_id ?? 0) !== $chasseId;
        $maj = [
            'apparitions' => (int) $o->apparitions + 1, 'apparitions_signal' => (int) $o->apparitions_signal + ($signal ? 1 : 0),
            'requetes_distinctes' => (int) $o->requetes_distinctes + ($nouvelleChasse ? 1 : 0), 'derniere_chasse_id' => $chasseId,
            'familles' => json_encode($familles, JSON_UNESCAPED_UNICODE), 'derniere_vue_le' => now(),
        ];
        $calc = (object) array_merge((array) $o, $maj);
        $maj['score_candidat'] = NoteCandidat::calculer($calc);
        DB::table('sources_observees')->where('id', $o->id)->update($maj);
        if ($o->statut !== 'observee') {
            return null;   // déjà en vérification, promue ou rejetée
        }

        return self::eligible($calc, $c) ? (int) $o->id : null;
    }

    /** Cas 2 et 3 de § 7.9.4. */
    public static function eligible(object $o, Contexte $c): bool
    {
        $recent = ! $o->premiere_vue_le || strtotime((string) $o->premiere_vue_le) > strtotime('-30 days');
        $revient = (int) $o->apparitions_signal >= 2 && (int) $o->requetes_distinctes >= 2 && $recent;
        $local = ($o->canal === 'web' && Pays::domaineNational((string) $o->identifiant, $c->pays)) || Normaliseur::estSpecialise((string) $o->identifiant)
            || $o->type === 'ats';

        return $revient || ($local && (int) $o->apparitions_signal >= 1);
    }

    /**
     * Une offre valide vient de cette adresse : l'observation est promue tout de suite (cas 1) et la source de travail
     * reçoit l'offre ; au-dessus du seuil d'arnaque, l'observation est rejetée quelle que soit le reste.
     */
    public static function offre(string $url, Contexte $c, bool $valide, int $arnaque = 0): void
    {
        $src = Normaliseur::source($url);
        if ($src === null) {
            return;
        }
        $obs = Schema::hasTable('sources_observees')
            ? DB::table('sources_observees')->where(['canal' => $src['canal'], 'identifiant' => $src['identifiant'], 'pays' => $c->pays, 'service' => $c->service])
            : null;
        if (! $valide && $arnaque >= Reglages::entier('arnaque_rejet')) {
            $obs?->update(['statut' => 'rejetee', 'motif_rejet' => 'arnaque', 'rejetee_le' => now()]);
            Repertoire::signalerArnaque($url, $c);

            return;
        }
        if ($valide) {
            $obs?->update(['offres_valides' => DB::raw('offres_valides + 1'), 'statut' => 'promue']);
        }
        Repertoire::vu($url, $c, $valide, $arnaque);
    }

    /** Une observation passe dans sources (candidate), avec la configuration trouvée à la vérification. */
    public static function promouvoir(int $obsId, array $config = []): ?int
    {
        $o = DB::table('sources_observees')->where('id', $obsId)->first();
        if (! $o) {
            return null;
        }
        $id = Repertoire::inscrire(['canal' => $o->canal, 'identifiant' => $o->identifiant, 'url' => $o->url_exemple, 'type' => $o->type],
            (string) $o->pays, (string) $o->service, $o->vue_par === 'eclaireur' ? 'eclaireur' : 'decouverte', $config);
        $fam = json_decode((string) $o->familles, true) ?: [];
        if ($fam && $id) {
            arsort($fam);
            DB::table('sources')->where('id', $id)->whereNull('famille')->update(['famille' => mb_substr((string) array_key_first($fam), 0, 40)]);
        }
        DB::table('sources_observees')->where('id', $obsId)->update(['statut' => 'promue']);

        return $id ?: null;
    }

    public static function rejeter(int $obsId, string $motif): void
    {
        DB::table('sources_observees')->where('id', $obsId)->update(['statut' => 'rejetee', 'motif_rejet' => mb_substr($motif, 0, 60), 'rejetee_le' => now()]);
    }

    /**
     * Réserve des vérifications pour la chasse (10 au plus) ; les réseaux sont promus sans relecture.
     *
     * @param  list<int>  $ids
     * @return list<int> observations à vérifier par une lecture gratuite
     */
    public static function reserverVerifications(array $ids, int $chasseId, bool $toujoursVerifier = false): array
    {
        $garder = [];
        foreach (array_unique($ids) as $id) {
            $o = DB::table('sources_observees')->where('id', $id)->where('statut', 'observee')->first();
            if (! $o) {
                continue;
            }
            // proposition de l'éclaireur : aucun privilège, même une chaîne Telegram est relue avant usage (§ 8.2)
            if (! $toujoursVerifier && in_array($o->canal, self::RESEAUX, true)) {
                self::promouvoir((int) $id);   // le résultat Google avec son mot déclencheur tient lieu de vérification
                continue;
            }
            $place = DB::table('chasses')->where('id', $chasseId)->where('verifications', '<', max(0, Reglages::entier('verification_max_par_chasse')))
                ->update(['verifications' => DB::raw('verifications + 1')]);
            if ($place !== 1) {
                break;
            }
            DB::table('sources_observees')->where('id', $id)->update(['statut' => 'en_verification']);
            $garder[] = (int) $id;
        }

        return $garder;
    }

    private static function signal(string $titre, string $texte, Contexte $c): bool
    {
        return Services::get($c->service)->signal(Texte::casse(strip_tags($titre)), strip_tags($texte)) >= 50;
    }
}
