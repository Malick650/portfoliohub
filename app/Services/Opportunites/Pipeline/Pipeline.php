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
use Illuminate\Support\Facades\Schema;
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
    /**
     * Titre qui ne nomme aucun poste (19/12/2026, recherche « infirmier » au Togo) : « null », un simple appel à postuler avec un lien
     * (« 🔥 Postulez ici 👉 https://… »), ou une rubrique de CVthèque (« Recrutement Togo : CV santé »).
     */
    public static function titreVide(string $titre): bool
    {
        $t = trim($titre);
        if (preg_match('/^(null|none|undefined|n\/?a|nan)$/i', $t) || preg_match_all('/\p{L}/u', $t) < 3) {
            return true;
        }
        if (preg_match('/^[^\p{L}]*(postulez|postuler|candidatez|cliquez|inscrivez[- ]vous)\b.{0,40}https?:\/\//iu', $t)) {
            return true;
        }

        return (bool) preg_match('/^\s*recrutement\s+[\p{L}\s\x27’-]{2,40}:\s*cv\b/iu', $t);
    }

    /** Titre abîmé par le site d'origine : « JobTitle": "Comptable", "locationName… » → « Comptable » ; un numéro de téléphone placé devant est retiré (D-095). */
    public static function titrePropre(string $titre): string
    {
        if (preg_match('/(?:job ?title|"?title|"?name)"\s*:\s*"([^"]{3,})/iu', $titre, $m)) {
            $titre = $m[1];
        }

        return trim((string) preg_replace('/^\s*\+?\d(?:[\s.\-]?\d){7,14}\s*[:|,–—-]?\s+(?=\p{L}{2,})/u', '', $titre));
    }

    public static function traiter(ResultatBrut $r, Contexte $c, ?int $chasseId = null): array
    {
        $non = fn (string $motif) => ['valide' => false, 'motif' => $motif, 'offre_id' => null, 'nouvelle' => false, 'note' => 0];
        // poste lu par l'IA dans une publication (« Avis de recrutement » → « Comptable ») : il devient le titre
        $poste = trim((string) ($r->structure['poste'] ?? ''));
        if (preg_match('/^(null|none|undefined|n\/?a|nan|-+)$/i', $poste)) {
            $poste = '';   // l'IA renvoie parfois le texte « null » : on garde le titre d'origine (offre « null » vue le 19/12/2026)
        }
        $texte = trim(strip_tags($r->texte));
        $titre = Texte::casse(Qualite::titre(self::titrePropre(strip_tags($poste !== '' ? $poste : $r->titre)), $texte));
        $structuree = ($r->structure['structuree'] ?? false) === true;

        // 1. pré-filtre (gratuit)
        if ($r->url !== '' && ! preg_match('#^https?://#i', $r->url)) {
            return $non('url');
        }
        if ($titre === '' || mb_strlen($titre . ' ' . $texte) < 40) {
            return $non('trop_court');
        }
        if (self::titreVide($titre)) {
            return $non('pas_une_offre');
        }
        // « Offre d'emploi : comptable » (une annonce) n'est pas « Offres d'emploi comptable » (une page de liste) : le préfixe suivi de « : » est retiré pour ce contrôle
        $titreListe = (string) preg_replace('/^\s*(offre|avis)\s+(d[\x27’]\s*emploi|de\s+recrutement|de\s+stage)\s*[:\-–—]\s*(?=\S)/iu', '', $titre);
        if (! empty($r->structure['ia_pas_offre']) || ($r->url !== '' ? JobSearchEngine::isListingPage($titreListe, $r->url) : JobSearchEngine::listingTitle($titreListe)) || JobSearchEngine::notAnOffer($titre)) {
            return $non('pas_une_offre');
        }
        // offre sans adresse publique (dépôt d'un recruteur, message WhatsApp, lot 6) : seul le titre est contrôlé, pas l'adresse
        // une page atteinte par un lien d'offre d'un site d'emploi connu (lecture directe) n'a pas besoin de mot déclencheur
        // l'IA a lu la publication et confirmé une offre : le titre d'origine (« Avis de recrutement ») porte le signal, pas le poste
        if (! $structuree && empty($r->structure['lien_offre']) && empty($r->structure['ia']) && Services::signalMax($titre, $texte) < 30) {
            return $non('signal');
        }

        // vraie offre ? (D-132) CV de candidat, appel d'offres, page de site, publication sans métier : jamais enregistrés
        $sure = $structuree || ! empty($r->structure['ia']) || $r->canal === 'google_jobs';
        if (Qualite::refus($titre, $texte, $r->canal, $r->url, Services::classer($titre, $texte, $c->service), $sure) !== '') {
            return $non('pas_une_offre');
        }

        // TikTok : l'extrait de Google mélange les vidéos voisines ; seul le titre dit si c'est une offre (D-096)
        if ($r->canal === 'tiktok' && empty($r->structure['ia']) && Services::signalMax($titre, '') < 30) {
            return $non('pas_une_offre');
        }

        // titre daté d'une année passée et d'aucune année en cours (« Bourse Eiffel 2024 ») : terminée (D-086)
        if (self::anneePassee($titre) || self::datePassee($titre)) {
            return $non('ancienne');
        }

        // une source structurée qui situe l'offre dans un AUTRE pays : pas pour cette chasse (correction 5, rien n'est rangé d'office)
        $paysAnnonce = trim((string) ($r->structure['pays_annonce'] ?? ''));
        if ($paysAnnonce !== '' && ($code = JobSearchEngine::resolveCountry($paysAnnonce)) !== null && $code !== $c->pays) {
            return $non('autre_pays');
        }

        // site national d'un autre pays (« .be » en cherchant en Haïti) sans aucune mention du pays cherché (D-086)
        if (in_array($r->chercheur, ['sites_web', 'linkedin'], true) && self::siteDAilleurs($r->url, $titre . ' ' . ($r->structure['lieu'] ?? '') . ' ' . mb_substr($texte, 0, 1500), $c)) {
            return $non('autre_pays');
        }

        // 2. extraction
        $ch = Extracteur::extraire($titre, $texte, $r->structure);
        if ($ch['date_publication'] && strtotime($ch['date_publication']) < strtotime('-60 days')) {
            return $non('ancienne');
        }

        // 3. normalisation et service
        $service = Services::classer($titre, $texte, $c->service);
        $employeur = Qualite::employeur((string) ($ch['employeur'] ?? ''));
        if (preg_match('/^\d{6,}$/', trim($employeur))) {
            $employeur = '';   // numéro d'un groupe Facebook pris pour l'employeur (D-048)
        }
        $lieu = (string) ($ch['lieu'] ?? '');
        $pays = $c->pays;
        // ville et pays (D-048) : lieu complété depuis le titre (« Comptable – Lomé ») ; une offre située dans une ville d'un autre pays
        // (« … – Cotonou » trouvée en cherchant au Togo) est rangée dans le pays de sa ville, jamais montrée au mauvais pays
        $passage = $r->canal === 'facebook' && $r->chercheur !== 'depot' ? LectureReseaux::passage($titre, $texte) : $texte;
        $ville = \App\Services\Opportunites\Noyau\Villes::detecter($lieu) ?? \App\Services\Opportunites\Noyau\Villes::detecter($titre)
            ?? ($lieu === '' ? \App\Services\Opportunites\Noyau\Villes::detecter(mb_substr($passage, 0, 300)) : null);
        if ($ville !== null) {
            if ($lieu === '' || mb_strtolower(trim($lieu)) === mb_strtolower(\App\Services\Opportunites\Noyau\Pays::nom($pays))) {
                $lieu = $ville[0];
            }
            $pays = $ville[1];
        } elseif ($lieu === '' && ($autre = self::paysDuTitre($titre)) !== null) {
            $pays = $autre;   // « Driver jobs in Kuwait » trouvée en cherchant en Inde : rangée au Koweït (D-086)
        }
        // offre à distance ouverte à plusieurs pays (D-086) : rangée pour tous ces pays, jamais dans une ville
        $ouverts = (string) ($r->structure['pays_ouverts'] ?? '');
        if ($ouverts !== '') {
            $lieu = (string) ($ch['lieu'] ?? 'Télétravail');
            $pays = preg_match('/^,([A-Z]{2}),$/', $ouverts, $un) ? $un[1] : null;
        }
        $champsService = Services::get($service)->champs($titre, $texte);

        // bourse ouverte à l'Afrique ou à tous les pays : proposée dans tous ces pays (D-086)
        $eligibles = $ouverts;
        if ($service === 'bourse' && $eligibles === '') {
            $eligibles = match ($champsService['ouvert_a'] ?? '') {
                'tous' => '*',
                'afrique' => ',' . implode(',', \App\Services\Opportunites\Noyau\Pays::afrique()) . ',',
                default => '',
            };
        }

        // 4. dédoublonnage
        $empreinte = Dedoublonneur::empreinte($r->url, $r->structure, $titre, $employeur, $lieu);
        $contenu = Dedoublonneur::empreinteContenu($titre, $employeur, $pays ?? 'XX');
        $existe = Dedoublonneur::trouver($empreinte, $contenu, $employeur !== '');
        if ($existe) {
            Dedoublonneur::revue($existe, $r->canal, $r->url, $texte, $ch);
            // offre déjà connue, mieux adaptée à cette recherche : sa note monte, jamais l'inverse (D-086)
            $revue = Notation::noter($c, $titre, $texte, $ch, 0, $r->chercheur, self::fiabiliteSource($r->url, $c), $passage);
            $avant = json_decode((string) DB::table('job_offers')->where('id', $existe->id)->value('note_details'), true);
            if ($existe->note !== null && $revue['note'] > (int) $existe->note && $revue['details']['pertinence'] > (int) ($avant['pertinence'] ?? 0)) {
                DB::table('job_offers')->where('id', $existe->id)->where('fiabilite_arnaque', '<', 40)->update(['note' => $revue['note']]);
            }
            self::lier($chasseId, (int) $existe->id, $r->chercheur, false, null, $r->formuleId);

            return ['valide' => true, 'motif' => 'deja_connue', 'offre_id' => (int) $existe->id, 'nouvelle' => false, 'note' => 0];
        }

        // 5. anti-arnaque
        $fiabilite = self::fiabiliteSource($r->url, $c);
        $ar = AntiArnaque::evaluer($titre, $texte, $employeur ?: null, $ch['whatsapp'], $fiabilite, AntiArnaque::employeurAilleurs($employeur, $pays ?? $c->pays, $r->canal));
        if ($ar['score'] >= Reglages::entier('arnaque_rejet')) {
            return $non('arnaque');
        }

        // 6. notation
        $n = Notation::noter($c, $titre, $texte, $ch, $ar['score'], $r->chercheur, $fiabilite, $passage);

        // 7. stockage
        $logo = (string) ($r->structure['logo'] ?? '');
        $id = (int) DB::table('job_offers')->insertGetId([
            'titre' => mb_substr($titre, 0, 255), 'employeur' => $employeur !== '' ? mb_substr($employeur, 0, 255) : null,
            'lieu' => $lieu !== '' ? mb_substr($lieu, 0, 255) : null, 'type_contrat' => $ch['contrat'],
            'description' => mb_substr($texte, 0, 20000), 'lien_source' => $r->url !== '' ? mb_substr($r->url, 0, 600) : null,
            'lien_origine' => $r->url !== '' ? mb_substr($r->url, 0, 600) : null,
            'teletravail' => ! empty($r->structure['teletravail']) ? 1 : 0,
            'date_publication' => $ch['date_publication'],   // inconnue = vide : jamais « aujourd'hui » inventé (D-086)
            'date_limite' => $ch['date_limite'],
            // déposée par un recruteur : jamais en ligne avant la relecture de l'administrateur (D-185)
            'statut' => $r->canal === 'depot' || $ar['score'] >= Reglages::entier('arnaque_verifier') ? 'a_verifier' : 'actif',
            'empreinte' => $empreinte, 'empreinte_contenu' => $contenu, 'pays' => $pays, 'origine' => $r->chercheur,
            'external_id' => ($r->structure['job_id'] ?? '') !== '' ? mb_substr((string) $r->structure['job_id'], 0, 191) : null,
            'logo' => preg_match('#^https://#', $logo) && strlen($logo) <= 600 ? $logo : null,
            'service' => $service, 'canal' => $r->canal, 'ville' => $c->ville !== '' && $n['details']['proximite'] >= 15 ? mb_substr($c->ville, 0, 120) : null,
            'contact_email' => $ch['email'], 'contact_tel' => $ch['tel'], 'contact_whatsapp' => $ch['whatsapp'],
            'note' => $n['note'], 'note_details' => json_encode($n['details'] + ['canaux' => [$r->canal], 'source' => $r->source, 'signaux' => $ar['signaux']], JSON_UNESCAPED_UNICODE),
            'fiabilite_arnaque' => $ar['score'], 'champs_service' => $champsService ? json_encode($champsService, JSON_UNESCAPED_UNICODE) : null,
            'vue_le' => now(), 'ulid' => (string) Str::ulid(), 'created_at' => now(), 'updated_at' => now(),
        ] + ($eligibles !== '' && Schema::hasColumn('job_offers', 'pays_ouverts') ? ['pays_ouverts' => mb_substr($eligibles, 0, 900)] : []));
        self::lier($chasseId, $id, $r->chercheur, true, $n['note'], $r->formuleId);
        // référentiel des intitulés (§ 10 ter) : intitulé connu, ou titre observé pour apprendre les nouveaux métiers
        try {
            \App\Services\Opportunites\Classement\Intitules::classerOffre($id, $titre, $pays ?? $c->pays, $employeur, $r->url !== '' ? (string) parse_url($r->url, PHP_URL_HOST) : $r->canal);
        } catch (\Throwable) {
        }

        return ['valide' => true, 'motif' => '', 'offre_id' => $id, 'nouvelle' => true, 'note' => $n['note']];
    }

    /** « … recrute - 09/01/2026 » relu en décembre : la date écrite dans le titre a plus de deux mois (D-096). */
    public static function datePassee(string $titre): bool
    {
        if (! preg_match_all('#(?<!\d)(0?[1-9]|[12]\d|3[01])[/.\-](0?[1-9]|1[0-2])[/.\-](20[2-3]\d)(?!\d)#', $titre, $m, PREG_SET_ORDER)) {
            return false;
        }

        return max(array_map(fn ($x) => (int) mktime(12, 0, 0, (int) $x[2], (int) $x[1], (int) $x[3]), $m)) < strtotime('-60 days');
    }

    public static function anneePassee(string $titre): bool
    {
        if (! preg_match_all('/(?<!\d)20[12]\d(?!\d)/', $titre, $m)) {
            return false;
        }

        return max(array_map('intval', $m[0])) < (int) date('Y');
    }

    public static function siteDAilleurs(string $url, string $texte, Contexte $c): bool
    {
        $dom = Texte::domaine($url);
        // « www.linkedin.com » ne dit pas le pays : sans ville ni pays écrits, l'offre n'est pas d'ici (D-096)
        if ($dom === 'linkedin.com' && str_contains($url, '/jobs/view') && preg_match('#//(www\.)?linkedin\.com#i', $url) && \App\Services\Opportunites\Noyau\Villes::detecter($texte) === null) {
            $n = Texte::normaliser($texte);

            return ! str_contains($n, Texte::normaliser(\App\Services\Opportunites\Noyau\Pays::nom($c->pays))) && ! str_contains($n, Texte::normaliser(\App\Services\Opportunites\Noyau\Pays::localisation($c->pays)));
        }
        $fin = strtoupper((string) substr((string) strrchr($dom, '.'), 1));
        if (preg_match('/^([a-z]{2})\.linkedin\.com$/', $dom, $m)) {
            $fin = strtoupper($m[1]);   // « in.linkedin.com » : offre publiée en Inde
        }
        $fin = $fin === 'UK' ? 'GB' : $fin;
        // terminaisons de deux lettres vendues dans le monde entier : elles ne disent rien du pays
        if (strlen($fin) !== 2 || $fin === $c->pays || in_array($fin, ['CO', 'IO', 'AI', 'ME', 'TV', 'CC', 'LY', 'EU', 'TO', 'GG', 'SO', 'FM', 'LA', 'GA', 'ML', 'CF', 'TK', 'WS', 'NU', 'SH'], true) && ! str_contains($dom, 'linkedin.')
            || JobSearchEngine::countryName($fin) === $fin) {
            return false;
        }
        $n = Texte::normaliser($texte);
        foreach (array_merge([\App\Services\Opportunites\Noyau\Pays::nom($c->pays), \App\Services\Opportunites\Noyau\Pays::localisation($c->pays)], \App\Services\Opportunites\Noyau\Villes::duPays($c->pays)) as $nom) {
            if (str_contains($n, Texte::normaliser($nom))) {
                return false;
            }
        }

        return true;
    }

    /** Pays nommé après « in », « au », « jobs »… dans un titre ; null si aucun. */
    private static function paysDuTitre(string $titre): ?string
    {
        if (! preg_match('/\b(?:in|au|aux|jobs?|vacancy|emplois?)\s+(?:the\s+)?(\p{Lu}[\p{L}\x27’-]+(?:\s\p{Lu}[\p{L}\x27’-]+){0,2})/u', $titre, $m)) {
            return null;
        }

        return JobSearchEngine::resolveCountry($m[1]) ?? JobSearchEngine::resolveCountry(explode(' ', $m[1])[0]);
    }

    /** Fiabilité (0-100) de la source de cette offre dans le répertoire ; null si la source est nouvelle. */
    public static function fiabiliteSource(string $url, Contexte $c): ?int
    {
        if ($url === '' || ! \App\Services\Opportunites\Sources\Repertoire::disponible()) {
            return null;
        }
        $src = \App\Services\Opportunites\Sources\Normaliseur::source($url);
        $s = $src ? \App\Services\Opportunites\Sources\Repertoire::trouver($src['canal'], $src['identifiant'], $c->pays, $c->service) : null;

        return $s ? (int) round((float) $s->fiabilite) : null;
    }

    private static function lier(?int $chasseId, int $offreId, string $chercheur, bool $nouvelle, ?int $note, ?int $formuleId = null): void
    {
        if ($chasseId) {
            DB::table('chasse_offres')->insertOrIgnore(['chasse_id' => $chasseId, 'offre_id' => $offreId, 'chercheur' => $chercheur,
                'nouvelle' => $nouvelle, 'note' => $note, 'created_at' => now()]
                + ($formuleId && Schema::hasColumn('chasse_offres', 'formule_id') ? ['formule_id' => $formuleId] : []));
        }
    }
}
