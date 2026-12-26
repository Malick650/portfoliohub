<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Relation;

use App\Services\Opportunites\Apprentissage\ProfilRecherche;
use App\Services\Opportunites\Noyau\Texte;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Correspondance entre une offre et les profils de recherche (§ 12.1, § 12.4), sans aucun appel externe.
 * Un profil correspond quand il est du pays de l'offre (ou ouvert à ce pays), qu'un de ses métiers (poids > 0) figure
 * dans le titre, et que la note de l'offre recalculée avec ce profil atteint le seuil (65 par défaut) :
 * note de l'offre + 4 par compétence du profil retrouvée (10 au plus) + 5 si la ville du profil est celle de l'offre.
 */
final class Correspondance
{
    public const SEUIL = 65;

    public const MAX_PROFILS = 2000;

    /**
     * @param  string  $usage  'alertes' (profils qui acceptent les alertes) ou 'recruteurs' (profils visibles des recruteurs)
     * @return list<array{user_id:int, note:int, metier:string, profil:array}>
     */
    public static function pourOffre(int $offreId, string $usage = 'alertes', int $seuil = self::SEUIL): array
    {
        if (! ProfilRecherche::pret() || ! Schema::hasColumn('profils_recherche', 'alertes_actives')) {
            return [];
        }
        $o = DB::table('job_offers')->where('id', $offreId)->first(array_merge(['id', 'titre', 'description', 'lieu', 'ville', 'pays', 'note', 'statut', 'date_publication'], Schema::hasColumn('job_offers', 'intitule_id') ? ['intitule_id'] : []));
        if (! $o || (string) $o->statut !== 'actif' || (string) $o->pays === '') {
            return [];
        }
        $pays = (string) $o->pays;
        $q = DB::table('profils_recherche as p')->join('users as u', 'u.id', '=', 'p.user_id')
            ->where(fn ($w) => $w->where('p.pays', $pays)->orWhere('p.pays_ouverts', 'like', '%"' . $pays . '"%'))
            ->where($usage === 'recruteurs' ? 'p.visible_recruteurs' : 'p.alertes_actives', true);
        if (Schema::hasColumn('users', 'is_guest')) {
            $q->where(fn ($w) => $w->whereNull('u.is_guest')->orWhere('u.is_guest', 0));
        }
        $out = [];
        foreach ($q->limit(self::MAX_PROFILS)->get(['p.*']) as $row) {
            $p = ProfilRecherche::versTableau($row);
            $r = self::noter($o, $p);
            if ($r !== null && $r['note'] >= $seuil) {
                $out[] = ['user_id' => (int) $row->user_id, 'note' => $r['note'], 'metier' => $r['metier'], 'profil' => $p];
            }
        }
        usort($out, fn ($a, $b) => $b['note'] <=> $a['note']);

        return $out;
    }

    /** Note de l'offre pour ce profil, ou null si aucun métier du profil ne figure dans le titre. */
    public static function noter(object $o, array $p): ?array
    {
        $metier = ProfilRecherche::metierDe($p['poids'], (string) $o->titre, isset($o->intitule_id) ? (int) $o->intitule_id : null)['l'] ?? null;
        if ($metier === null) {
            return null;
        }
        $texte = ' ' . Texte::normaliser($o->titre . ' ' . mb_substr((string) $o->description, 0, 3000)) . ' ';
        $lieu = ' ' . Texte::normaliser($o->lieu . ' ' . ($o->ville ?? '')) . ' ';
        $comp = 0;
        foreach ($p['poids']['competences'] as $k => $v) {
            if ($v['p'] > 0 && str_contains($texte, ' ' . $k . ' ')) {
                $comp++;
            }
        }
        $ville = false;
        foreach ($p['poids']['villes'] as $k => $v) {
            if ($v['p'] > 0 && str_contains($lieu, ' ' . $k . ' ')) {
                $ville = true;
                break;
            }
        }
        // la note gardée vient de la recherche qui a trouvé l'offre ; ici le métier correspond : au moins 60, puis compétences et ville (D-087)
        $base = max(60, $o->note !== null ? (int) $o->note : 50);
        $note = min(100, $base + min(10, 4 * $comp) + ($ville ? 5 : 0));

        return ['note' => $note, 'metier' => $metier];
    }
}
