<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Pipeline;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Services\Registre as Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pipeline de chaque résultat (§ 10), dans l'ordre : pré-filtre, extraction, normalisation, service,
 * dédoublonnage, anti-arnaque, notation, stockage. Un résultat rejeté s'arrête là et compte « non valide ».
 * Toute offre passe par ici (R8), quelle que soit sa source.
 */
final class Pipeline
{
    /**
     * @return array{valide:bool, motif:string, offre_id:?int, nouvelle:bool, note:int}
     */
    public static function traiter(ResultatBrut $r, Contexte $c, ?int $chasseId = null): array
    {
        $non = fn (string $motif) => ['valide' => false, 'motif' => $motif, 'offre_id' => null, 'nouvelle' => false, 'note' => 0];
        $titre = Texte::casse(strip_tags($r->titre));
        $texte = trim(strip_tags($r->texte));
        $structuree = ($r->structure['structuree'] ?? false) === true;

        // 1. pré-filtre (gratuit)
        if ($r->url !== '' && ! preg_match('#^https?://#i', $r->url)) {
            return $non('url');
        }
        if ($titre === '' || mb_strlen($titre . ' ' . $texte) < 40) {
            return $non('trop_court');
        }
        if (JobSearchEngine::isListingPage($titre, $r->url) || JobSearchEngine::notAnOffer($titre)) {
            return $non('pas_une_offre');
        }
        // une page atteinte par un lien d'offre d'un site d'emploi connu (lecture directe) n'a pas besoin de mot déclencheur
        if (! $structuree && empty($r->structure['lien_offre']) && Services::signalMax($titre, $texte) < 30) {
            return $non('signal');
        }

        // une source structurée qui situe l'offre dans un AUTRE pays : pas pour cette chasse (correction 5, rien n'est rangé d'office)
        $paysAnnonce = trim((string) ($r->structure['pays_annonce'] ?? ''));
        if ($paysAnnonce !== '' && ($code = JobSearchEngine::resolveCountry($paysAnnonce)) !== null && $code !== $c->pays) {
            return $non('autre_pays');
        }

        // 2. extraction
        $ch = Extracteur::extraire($titre, $texte, $r->structure);
        if ($ch['date_publication'] && strtotime($ch['date_publication']) < strtotime('-60 days')) {
            return $non('ancienne');
        }

        // 3. normalisation et service
        $service = Services::classer($titre, $texte, $c->service);
        $employeur = (string) ($ch['employeur'] ?? '');
        $lieu = (string) ($ch['lieu'] ?? '');
        $pays = $c->pays;
        $champsService = Services::get($service)->champs($titre, $texte);

        // 4. dédoublonnage
        $empreinte = Dedoublonneur::empreinte($r->url, $r->structure, $titre, $employeur, $lieu);
        $contenu = Dedoublonneur::empreinteContenu($titre, $employeur, $pays);
        $existe = Dedoublonneur::trouver($empreinte, $contenu, $employeur !== '');
        if ($existe) {
            Dedoublonneur::revue($existe, $r->canal, $r->url, $texte);
            self::lier($chasseId, (int) $existe->id, $r->chercheur, false, null);

            return ['valide' => true, 'motif' => 'deja_connue', 'offre_id' => (int) $existe->id, 'nouvelle' => false, 'note' => 0];
        }

        // 5. anti-arnaque
        $ar = AntiArnaque::evaluer($titre, $texte, $employeur ?: null, $ch['whatsapp']);
        if ($ar['score'] >= Reglages::entier('arnaque_rejet')) {
            return $non('arnaque');
        }

        // 6. notation
        $n = Notation::noter($c, $titre, $texte, $ch, $ar['score'], $r->chercheur);

        // 7. stockage
        $logo = (string) ($r->structure['logo'] ?? '');
        $id = (int) DB::table('job_offers')->insertGetId([
            'titre' => mb_substr($titre, 0, 255), 'employeur' => $employeur !== '' ? mb_substr($employeur, 0, 255) : null,
            'lieu' => $lieu !== '' ? mb_substr($lieu, 0, 255) : null, 'type_contrat' => $ch['contrat'],
            'description' => mb_substr($texte, 0, 20000), 'lien_source' => $r->url !== '' ? mb_substr($r->url, 0, 600) : null,
            'lien_origine' => $r->url !== '' ? mb_substr($r->url, 0, 600) : null,
            'teletravail' => ! empty($r->structure['teletravail']) ? 1 : 0,
            'date_publication' => $ch['date_publication'] ?? date('Y-m-d'), 'date_limite' => $ch['date_limite'],
            'statut' => $ar['score'] >= Reglages::entier('arnaque_verifier') ? 'a_verifier' : 'actif',
            'empreinte' => $empreinte, 'empreinte_contenu' => $contenu, 'pays' => $pays, 'origine' => $r->chercheur,
            'external_id' => ($r->structure['job_id'] ?? '') !== '' ? mb_substr((string) $r->structure['job_id'], 0, 191) : null,
            'logo' => preg_match('#^https://#', $logo) && strlen($logo) <= 600 ? $logo : null,
            'service' => $service, 'canal' => $r->canal, 'ville' => $c->ville !== '' && $n['details']['proximite'] >= 15 ? mb_substr($c->ville, 0, 120) : null,
            'contact_email' => $ch['email'], 'contact_tel' => $ch['tel'], 'contact_whatsapp' => $ch['whatsapp'],
            'note' => $n['note'], 'note_details' => json_encode($n['details'] + ['canaux' => [$r->canal], 'source' => $r->source, 'signaux' => $ar['signaux']], JSON_UNESCAPED_UNICODE),
            'fiabilite_arnaque' => $ar['score'], 'champs_service' => $champsService ? json_encode($champsService, JSON_UNESCAPED_UNICODE) : null,
            'vue_le' => now(), 'ulid' => (string) Str::ulid(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        self::lier($chasseId, $id, $r->chercheur, true, $n['note']);

        return ['valide' => true, 'motif' => '', 'offre_id' => $id, 'nouvelle' => true, 'note' => $n['note']];
    }

    private static function lier(?int $chasseId, int $offreId, string $chercheur, bool $nouvelle, ?int $note): void
    {
        if ($chasseId) {
            DB::table('chasse_offres')->insertOrIgnore(['chasse_id' => $chasseId, 'offre_id' => $offreId, 'chercheur' => $chercheur,
                'nouvelle' => $nouvelle, 'note' => $note, 'created_at' => now()]);
        }
    }
}
