<?php

declare(strict_types=1);

namespace App\Services\Opportunites\WhatsApp;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Chercheurs\Telegram\LectureTelegram;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Pipeline\Pipeline;
use App\Services\Opportunites\Relation\Alertes;
use Illuminate\Support\Facades\DB;

/**
 * Lecture d'un message WhatsApp reçu (§ 12.3, TacheMessageWhatsApp) :
 *  1. texte du message et légende (les images et PDF sans texte attendent le pont et sa lecture des médias : « media_non_lu ») ;
 *  2. pré-filtre : moins de 80 caractères ou aucun mot de recrutement → ignoré avec son motif ;
 *  3. découpage en offres (DecoupeurOffres) ;
 *  4. pipeline complet pour chacune, canal « whatsapp » (dédoublonnage : une offre déjà vue ailleurs est fusionnée, pas recréée) ;
 *  5. modération : l'expéditeur est autorisé, l'offre est publiée si l'anti-arnaque est sous 40 et le pays connu ; sinon « à vérifier ».
 */
final class LectureMessage
{
    /** @return array{statut:string, creees:int, fusionnees:int, a_verifier:int, motif:?string} */
    public static function traiter(int $messageId, bool $ia = true): array
    {
        $m = DB::table('whatsapp_messages')->where('id', $messageId)->first();
        if (! $m || ! in_array($m->statut, ['recu', 'erreur'], true)) {
            return ['statut' => (string) ($m->statut ?? 'introuvable'), 'creees' => 0, 'fusionnees' => 0, 'a_verifier' => 0, 'motif' => null];
        }
        $ignorer = function (string $motif) use ($messageId) {
            DB::table('whatsapp_messages')->where('id', $messageId)->update(['statut' => 'ignore', 'motif' => $motif, 'traite_le' => now()]);

            return ['statut' => 'ignore', 'creees' => 0, 'fusionnees' => 0, 'a_verifier' => 0, 'motif' => $motif];
        };
        $texte = trim((string) $m->texte);
        if ($m->type !== 'texte' && ! empty($m->media_chemin)) {
            // image ou PDF : texte du PDF, ou lecture de l'image par l'IA (copie fidèle, jamais d'invention)
            $lu = Medias::texte((string) $m->media_chemin, $ia);
            if ($lu !== '') {
                $texte = trim($texte . "\n\n" . $lu);
                DB::table('whatsapp_messages')->where('id', $messageId)->update(['texte' => mb_substr($texte, 0, 60000)]);
            }
        }
        if ($texte === '' && $m->type !== 'texte') {
            return $ignorer('media_non_lu');
        }
        if (mb_strlen($texte) < DecoupeurOffres::MIN) {
            return $ignorer('trop_court');
        }
        $offres = DecoupeurOffres::decouper($texte, $ia);
        if ($offres === []) {
            return $ignorer('aucune_offre');
        }
        $creees = $fusionnees = $verifier = 0;
        $nouvelles = [];
        foreach ($offres as $o) {
            $paysTexte = $o['pays'] ?? self::pays($o['texte']);
            $pays = $paysTexte ?? (JobSearchEngine::resolveCountry((string) Reglages::get('whatsapp_pays_defaut', '')) ?? 'BJ');
            $titre = $o['poste'] ?? self::titre($o['texte']);
            $employeur = $o['employeur'] ?? self::employeur($o['texte']);
            $brut = new ResultatBrut('whatsapp', 'whatsapp', $titre, $o['texte'], '', array_filter(['employeur' => $employeur, 'lieu' => $o['lieu'], 'poste' => $o['poste']]));
            $r = Pipeline::traiter($brut, new Contexte($pays, 'emploi', $titre));
            if (! $r['valide']) {
                continue;
            }
            if (! $r['nouvelle']) {
                $fusionnees++;
                continue;
            }
            $id = (int) $r['offre_id'];
            $row = DB::table('job_offers')->where('id', $id)->first(['statut', 'champs_service']);
            $champs = (array) (json_decode((string) ($row->champs_service ?? ''), true) ?: []);
            $maj = ['champs_service' => json_encode($champs + ['whatsapp_message_id' => $messageId], JSON_UNESCAPED_UNICODE)];
            if ($paysTexte === null) {
                $maj['statut'] = 'a_verifier';   // pays deviné : relu par l'administrateur
            }
            DB::table('job_offers')->where('id', $id)->update($maj);
            if (($maj['statut'] ?? $row->statut) === 'actif') {
                $creees++;
                $nouvelles[] = $id;
            } else {
                $verifier++;
            }
        }
        DB::table('whatsapp_messages')->where('id', $messageId)->update(['statut' => 'traite', 'motif' => null, 'offres_creees' => $creees,
            'offres_fusionnees' => $fusionnees, 'offres_a_verifier' => $verifier, 'traite_le' => now()]);
        Alertes::planifier($nouvelles);

        return ['statut' => 'traite', 'creees' => $creees, 'fusionnees' => $fusionnees, 'a_verifier' => $verifier, 'motif' => null];
    }

    /** Titre : première ligne utile, sans le préfixe « Avis de recrutement : », « Offre d'emploi : », « Recrutement : ». */
    public static function titre(string $texte): string
    {
        $t = LectureTelegram::titre($texte);
        $sans = trim((string) preg_replace('/^\s*(?:(?:avis|offre)\s+(?:de\s+recrutement|d[\x27’]\s*emploi|de\s+stage)|recrutement|on\s+recrute|urgent)\s*[:\-–—]\s*/iu', '', $t));

        return mb_strlen($sans) >= 3 ? $sans : $t;
    }

    /** Employeur écrit « La société X recrute », « L'ONG X recrute », « Le cabinet X recrute »… (sans IA), ou null. */
    public static function employeur(string $texte): ?string
    {
        if (preg_match('/\b(?:la\s+|le\s+|l[\x27’]\s*)?((?:société|entreprise|ong|cabinet|agence|groupe|banque|institut|association|fondation|projet|clinique|école|université)\s+[\p{Lu}0-9][\p{L}0-9&.\-]*(?:\s+[\p{Lu}0-9][\p{L}0-9&.\-]*){0,3})\s+recrute/u', $texte, $m)
            || preg_match('/\b(?:la\s+|le\s+|l[\x27’]\s*)?((?:Société|Entreprise|ONG|Cabinet|Agence|Groupe|Banque|Institut|Association|Fondation|Projet|Clinique|École|Université)\s+[\p{Lu}0-9][\p{L}0-9&.\-]*(?:\s+[\p{Lu}0-9][\p{L}0-9&.\-]*){0,3})\s+recrute/u', $texte, $m)) {
            return Texte::valeurSure(mb_strtoupper(mb_substr($m[1], 0, 1)) . mb_substr($m[1], 1), 2, 120);
        }

        return null;
    }

    /** Pays cité dans le texte (nom français ou anglais), ou null. */
    public static function pays(string $texte): ?string
    {
        $n = ' ' . Texte::normaliser($texte) . ' ';
        $noms = [];
        foreach (JobSearchEngine::world() as $code => $l) {
            foreach ((array) $l as $nom) {
                $noms[Texte::normaliser((string) $nom)] = $code;
            }
        }
        foreach (JobSearchEngine::COUNTRIES as $code => $nom) {
            $noms[Texte::normaliser((string) $nom)] = $code;
        }
        uksort($noms, fn ($a, $b) => strlen($b) <=> strlen($a));   // « Guinée équatoriale » avant « Guinée »
        foreach ($noms as $nom => $code) {
            if (strlen($nom) >= 4 && str_contains($n, ' ' . $nom . ' ')) {
                return $code;
            }
        }

        return null;
    }
}
