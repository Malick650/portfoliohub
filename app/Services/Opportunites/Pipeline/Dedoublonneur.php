<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Pipeline;

use App\Services\Opportunites\Noyau\Texte;
use Illuminate\Support\Facades\DB;

/**
 * Dédoublonnage (§ 10 étape 4) :
 *  - empreinte = sha1 de l'URL canonique (ou de l'identifiant Google Jobs, même formule que le moteur actuel) ;
 *  - empreinte_contenu = sha1(titre normalisé | employeur normalisé | pays), cherchée sur 60 jours.
 * Même offre retrouvée : vue_le mise à jour, réactivée si elle était expirée (correction 10), autres liens gardés.
 */
final class Dedoublonneur
{
    private const COLONNES = ['id', 'statut', 'note', 'note_details', 'canal', 'lien_source', 'description', 'contact_email', 'contact_tel', 'contact_whatsapp', 'date_limite'];

    public static function empreinte(string $url, array $structure, string $titre, string $employeur, string $lieu): string
    {
        $jobId = (string) ($structure['job_id'] ?? '');
        if (($structure['structuree'] ?? false) === true) {
            return sha1('gj|' . ($jobId !== '' ? $jobId : $titre . '|' . $employeur . '|' . $lieu));
        }

        return sha1($url !== '' ? $url : Texte::normaliser($titre . '|' . $employeur . '|' . $lieu));
    }

    public static function empreinteContenu(string $titre, string $employeur, string $pays): string
    {
        $t = (string) preg_replace('/\b(h f|f h|m f|h|f)\b/', '', Texte::normaliser($titre));

        return sha1(trim($t) . '|' . Texte::normaliser($employeur) . '|' . $pays);
    }

    /** Offre déjà connue : par empreinte, puis par contenu (si l'employeur est connu). */
    public static function trouver(string $empreinte, string $contenu, bool $employeurConnu): ?object
    {
        $o = DB::table('job_offers')->where('empreinte', $empreinte)->first(self::COLONNES);
        if ($o || ! $employeurConnu) {
            return $o;
        }

        return DB::table('job_offers')->where('empreinte_contenu', $contenu)->where('created_at', '>=', now()->subDays(60))
            ->first(self::COLONNES);
    }

    /**
     * Mise à jour d'une offre retrouvée : la meilleure version est gardée (contact, description plus longue, date limite),
     * les autres liens sont notés, et une offre vue sur 3 canaux gagne +5 une seule fois (signe d'une vraie offre).
     *
     * @param  array<string,mixed>  $champs  champs extraits de la nouvelle version (email, tel, whatsapp, date_limite)
     */
    public static function revue(object $o, string $canal, string $url, string $texte, array $champs = []): void
    {
        $details = json_decode((string) ($o->note_details ?? ''), true) ?: [];
        $canaux = array_values(array_unique(array_merge((array) ($details['canaux'] ?? [($o->canal ?? '')]), [$canal])));
        $canaux = array_values(array_filter($canaux));
        $liens = (array) ($details['autres_liens'] ?? []);
        if ($url !== '' && $url !== (string) ($o->lien_source ?? '') && ! in_array($url, $liens, true) && count($liens) < 5) {
            $liens[] = $url;
        }
        $details['canaux'] = $canaux;
        $details['autres_liens'] = $liens;
        $maj = ['vue_le' => now(), 'note_details' => json_encode($details, JSON_UNESCAPED_UNICODE), 'updated_at' => now()];
        if (in_array((string) $o->statut, ['expire', 'expiree', 'inactif'], true)) {
            $maj['statut'] = 'actif';   // correction 10 : une offre expirée qui réapparaît redevient active
        }
        foreach (['email' => 'contact_email', 'tel' => 'contact_tel', 'whatsapp' => 'contact_whatsapp', 'date_limite' => 'date_limite'] as $k => $col) {
            if (empty($o->{$col}) && ! empty($champs[$k])) {
                $maj[$col] = mb_substr((string) $champs[$k], 0, 190);
            }
        }
        if (count($canaux) >= 3 && empty($details['bonus_canaux']) && $o->note !== null) {
            $details['bonus_canaux'] = 5;
            $maj['note'] = min(100, (int) $o->note + 5);
            $maj['note_details'] = json_encode($details, JSON_UNESCAPED_UNICODE);
        }
        if (mb_strlen($texte) > mb_strlen((string) ($o->description ?? '')) + 200) {
            $maj['description'] = mb_substr($texte, 0, 20000);   // la meilleure version (plus longue) est gardée
        }
        DB::table('job_offers')->where('id', $o->id)->update($maj);
    }
}
