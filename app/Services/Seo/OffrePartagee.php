<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Jobs\JobSearchEngine;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Page ouverte par le lien partagé d'une offre (D-174).
 *  - elle résume l'offre et mène à la plateforme ; le texte d'un autre site n'y est qu'un extrait, avec sa source ;
 *  - elle n'est jamais proposée aux moteurs de recherche (D-126 : seules les offres déposées et relues le sont) ;
 *  - aucune coordonnée personnelle : e-mails et téléphones se lisent sur la plateforme.
 */
final class OffrePartagee
{
    private const EXTRAIT = 900;

    public static function chemin(int $id, string $titre): string
    {
        return 'emploi/' . $id . '-' . (rtrim(mb_substr(Str::slug($titre), 0, 70), '-') ?: 'offre');
    }

    /** @return array<string,mixed>|null null : offre inconnue, retirée ou date limite passée */
    public static function trouver(int $id): ?array
    {
        $r = Schema::hasTable('job_offers') ? DB::table('job_offers')->where('id', $id)->where('statut', 'actif')
            ->where(fn ($q) => $q->whereNull('date_limite')->orWhere('date_limite', '>=', date('Y-m-d')))->first() : null;
        if ($r === null) {
            return null;
        }
        $o = JobSearchEngine::presenter($r);
        $texte = trim((string) preg_split('/\n\nCandidatures : /u', (string) $o['description'])[0]);
        $texte = (string) preg_replace('/[^\s@<>]+@[^\s@<>]+\.[a-z]{2,}/iu', '(e-mail sur la plateforme)', $texte);
        $texte = (string) preg_replace('/\+?\d(?:[\s().-]?\d){7,}/u', '(numéro sur la plateforme)', $texte);

        return ['id' => (int) $r->id, 'titre' => $o['titre'], 'employeur' => $o['employeur'], 'lieu' => implode(', ', array_unique(array_filter([$o['lieu'], $o['pays']]))),
            'contrat' => $o['contrat'], 'teletravail' => $o['teletravail'], 'limite' => $r->date_limite ? date('d/m/Y', (int) strtotime((string) $r->date_limite)) : '',
            'publiee' => $o['date_sure'] ? date('d/m/Y', (int) strtotime((string) $o['publie'])) : '', 'source' => preg_replace('/^www\./', '', (string) parse_url($o['lien'], PHP_URL_HOST)),
            'texte' => Str::limit($texte, self::EXTRAIT, '…', true), 'suite' => mb_strlen($texte) > self::EXTRAIT, 'depot' => ($r->canal ?? '') === 'depot',
            'chemin' => self::chemin((int) $r->id, (string) $o['titre']), 'pays' => (string) ($r->pays ?? '')];
    }

    /** Autres offres ouvertes, les plus proches d'abord : même métier, puis même pays, puis récentes. @return list<array{id:int,titre:string,employeur:string,lieu:string,contrat:string,chemin:string}> */
    public static function voisines(int $id, string $titre, string $pays, int $n = 6): array
    {
        return (array) rescue(fn () => Cache::remember('offre.partagee.voisines.' . $id, 900, function () use ($id, $titre, $pays, $n) {
            $mots = array_slice(array_values(array_diff(array_filter(explode('-', Str::slug($titre)), fn ($m) => mb_strlen($m) > 4), ['recrute', 'recrutement', 'offre', 'emploi', 'poste', 'plusieurs', 'cherche', 'recherche'])), 0, 4);
            $base = fn () => DB::table('job_offers')->where('statut', 'actif')->where('id', '!=', $id)->where(fn ($q) => $q->whereNull('canal')->orWhere('canal', '!=', 'depot'))
                ->where(fn ($q) => $q->whereNull('date_limite')->orWhere('date_limite', '>=', date('Y-m-d')))->orderByDesc('id');
            $lots = [];
            if ($mots) {
                $proches = fn ($q) => $q->where(function ($w) use ($mots) {
                    foreach ($mots as $m) {
                        $w->orWhere('titre', 'like', "%$m%");
                    }
                });
                $lots[] = $proches($base())->where('pays', $pays)->limit($n)->get();
                $lots[] = $proches($base())->limit($n)->get();
            }
            $lots[] = $base()->where('pays', $pays)->limit($n * 2)->get();
            $lots[] = $base()->limit($n)->get();
            $out = [];
            foreach ($lots as $lot) {
                foreach ($lot as $r) {
                    $o = JobSearchEngine::presenter($r);
                    $cle = Str::slug($o['titre']);
                    if (count($out) < $n && ! isset($out[$cle]) && $cle !== Str::slug($titre)) {   // la même annonce vue sur deux sites ne compte qu'une fois
                        $out[$cle] = ['id' => (int) $r->id, 'titre' => $o['titre'], 'employeur' => $o['employeur'], 'contrat' => $o['contrat'],
                            'lieu' => implode(', ', array_unique(array_filter([$o['lieu'], $o['pays']]))), 'chemin' => self::chemin((int) $r->id, (string) $o['titre'])];
                    }
                }
            }

            return array_values($out);
        }), []);
    }
}
