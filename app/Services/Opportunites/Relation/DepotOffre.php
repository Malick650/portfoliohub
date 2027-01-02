<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Relation;

use App\Services\Courriel;
use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Pipeline\Pipeline;
use App\Services\PushService;
use App\Support\Admin\Droits;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Offre déposée par un recruteur sur /publier-une-offre (§ 12.2), puis lien privé et mise en relation (§ 12.4).
 *  - pas de compte obligatoire ; le dépôt passe par le pipeline complet (anti-arnaque compris) avec canal « depot » :
 *    60 et plus rejeté, tout le reste « à vérifier » : rien n'est publié sans l'accord de l'administrateur, prévenu par e-mail (D-185) ;
 *  - le recruteur reçoit un lien privé (jeton aléatoire de 32 caractères, stocké haché, valable 30 jours) : nombre de profils
 *    correspondants et fiches anonymes (métier, compétences, ville, niveau ; aucun nom ni contact) ;
 *  - il peut demander une mise en relation ; le candidat accepte ou refuse ; seulement s'il accepte, les contacts sont échangés.
 */
final class DepotOffre
{
    public const VALIDITE_JOURS = 30;

    public const SEUIL_RECRUTEUR = 50;

    public const CONTRATS = ['CDI', 'CDD', 'Stage', 'Alternance', 'Freelance', 'Consultance', 'Concours', 'Autre'];

    public const NIVEAUX = ['Aucun diplôme exigé', 'BEPC / CAP', 'BAC', 'BAC+2 (BTS, DUT)', 'BAC+3 (Licence)', 'BAC+5 (Master, Ingénieur)', 'Doctorat'];

    public static function pret(): bool
    {
        return Schema::hasTable('depots_offres') && Schema::hasTable('mises_en_relation');
    }

    /**
     * @return array{ok:bool, message:string, erreurs?:array<string,string>, jeton?:string, statut?:string, offre_id?:int}
     */
    public static function deposer(array $d, string $ip): array
    {
        // champs laissés vides : lus dans l'annonce (même lecture qu'à l'écran, utile sans JavaScript), D-089
        $lu = AnalyseAnnonce::lire((string) ($d['description'] ?? ''), array_filter($d, 'is_scalar'))['champs'];
        foreach (['poste', 'employeur', 'pays', 'ville', 'type_contrat', 'niveau_etudes', 'experience_min', 'competences', 'contact_email', 'contact_tel', 'date_limite'] as $k) {
            if (trim((string) (is_scalar($d[$k] ?? '') ? $d[$k] ?? '' : '')) === '' && ! ($k === 'date_limite' && $lu[$k] < date('Y-m-d'))) {
                $d[$k] = $lu[$k];
            }
        }
        $e = [];
        $poste = Texte::valeurSure($d['poste'] ?? null, 3, 120);
        $employeur = Texte::valeurSure($d['employeur'] ?? null, 2, 120);
        $pays = JobSearchEngine::resolveCountry((string) ($d['pays'] ?? ''));
        $ville = trim((string) ($d['ville'] ?? '')) === '' ? '' : (string) Texte::valeurSure($d['ville'], 2, 80);
        $service = in_array($d['service'] ?? '', ['emploi', 'stage', 'bourse'], true) ? (string) $d['service'] : 'emploi';
        $description = trim(strip_tags(str_replace("\r", '', (string) ($d['description'] ?? ''))));
        $email = trim((string) ($d['contact_email'] ?? ''));
        $tel = preg_replace('/[^0-9+ ]/', '', (string) ($d['contact_tel'] ?? '')) ?? '';
        $lien = trim((string) ($d['lien'] ?? ''));
        $salaire = (string) (Texte::valeurSure($d['salaire'] ?? null, 2, 80) ?? '');
        $limite = trim((string) ($d['date_limite'] ?? ''));
        if ($poste === null) {
            $e['poste'] = 'Indiquez l\'intitulé du poste (3 à 120 caractères, sans lien).';
        }
        if ($employeur === null) {
            $e['employeur'] = 'Indiquez le nom de l\'entreprise ou de l\'organisation.';
        }
        if ($pays === null) {
            $e['pays'] = 'Choisissez le pays du poste.';
        }
        if ($ville === '' && trim((string) ($d['ville'] ?? '')) !== '') {
            $e['ville'] = 'Ville non valide.';
        }
        if (mb_strlen($description) < 80 || mb_strlen($description) > 8000) {
            $e['description'] = 'Décrivez le poste en 80 caractères au moins (missions, profil, conditions).';
        }
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $e['contact_email'] = 'Adresse e-mail non valide.';
        }
        if ($lien !== '' && (! filter_var($lien, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $lien) || strlen($lien) > 600)) {
            $e['lien'] = 'Le lien doit commencer par https://.';
        }
        if ($email === '' && $lien === '' && strlen(preg_replace('/\D/', '', $tel) ?? '') < 8) {
            $e['contact_email'] = 'Indiquez une adresse e-mail, un téléphone ou un lien pour recevoir les candidatures.';
        }
        if ($limite !== '' && (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $limite) || strtotime($limite) < strtotime(date('Y-m-d')))) {
            $e['date_limite'] = 'La date limite doit être aujourd\'hui ou plus tard.';
        }
        if (empty($d['consentement'])) {
            $e['consentement'] = 'Cochez la case pour accepter la publication de l\'offre.';
        }
        if ($e !== []) {
            return ['ok' => false, 'message' => 'Vérifiez les champs signalés.', 'erreurs' => $e];
        }
        $texte = $description . "\n\nCandidatures : " . trim($email . ($email !== '' && $tel !== '' ? ' · ' : '') . $tel)
            . ($lien !== '' ? "\nPostuler : " . $lien : '') . ($salaire !== '' && ! str_contains($description, $salaire) ? "\nSalaire : " . $salaire : '')
            . ($limite !== '' ? "\nDate limite : " . date('d/m/Y', strtotime($limite)) : '');
        $brut = new ResultatBrut('depot', 'depot', (string) $poste, $texte, '', ['employeur' => $employeur, 'lieu' => $ville !== '' ? $ville : null,
            'date_limite' => $limite !== '' ? $limite : null, 'structuree' => true, 'poste' => (string) $poste]);
        $c = new Contexte((string) $pays, $service, (string) $poste, ville: $ville);
        $r = Pipeline::traiter($brut, $c);
        if (! $r['valide'] && $r['motif'] === 'arnaque') {
            return ['ok' => false, 'message' => 'Cette offre ne peut pas être publiée : elle contient des éléments interdits sur la plateforme (frais demandés aux candidats, promesses de gains…).'];
        }
        if (! $r['valide']) {
            return ['ok' => false, 'message' => 'Cette offre n\'a pas pu être enregistrée. Vérifiez l\'intitulé et la description du poste.'];
        }
        $offreId = (int) $r['offre_id'];
        $statut = (string) DB::table('job_offers')->where('id', $offreId)->value('statut');
        if (! $r['nouvelle']) {
            // Même poste, même employeur : un second dépôt ne donne jamais de droits sur une offre déjà là (retrait, profils, mise en relation)
            if ($statut !== 'expire') {
                return ['ok' => false, 'message' => 'Cette offre est déjà sur le site ou en cours de relecture : inutile de la renvoyer. Votre premier lien privé reste valable.'];
            }
            DB::table('job_offers')->where('id', $offreId)->update(['statut' => 'a_verifier', 'canal' => 'depot', 'description' => $texte, 'lien_source' => $lien !== '' ? $lien : null,
                'date_limite' => $limite !== '' ? $limite : null, 'updated_at' => now()]);
            DB::table('depots_offres')->where('offre_id', $offreId)->where('statut', '<>', 'rejete')->update(['statut' => 'expire', 'expire_le' => now()]);
            $statut = 'a_verifier';
        }
        $maj = ['contact_email' => $email !== '' ? mb_substr($email, 0, 190) : null, 'contact_tel' => $tel !== '' ? mb_substr($tel, 0, 40) : null];
        if ($ville !== '') {
            $maj['ville'] = mb_substr($ville, 0, 120);
        }
        if (in_array($d['type_contrat'] ?? '', self::CONTRATS, true)) {
            $maj['type_contrat'] = $d['type_contrat'];
        }
        if (is_numeric($d['niveau_etudes'] ?? '') && isset(self::NIVEAUX[(int) $d['niveau_etudes']])) {
            $maj['niveau_etudes'] = (int) $d['niveau_etudes'];
        }
        if (is_numeric($d['experience_min'] ?? '') && (int) $d['experience_min'] >= 0 && (int) $d['experience_min'] <= 40) {
            $maj['experience_min'] = (int) $d['experience_min'];
        }
        $comp = array_slice(array_values(array_filter(array_map(fn ($x) => Texte::valeurSure($x, 2, 40), preg_split('/[,;]+/', (string) (is_scalar($d['competences'] ?? '') ? $d['competences'] ?? '' : '')) ?: []))), 0, 15);
        if ($comp !== []) {
            $maj['competences'] = json_encode($comp, JSON_UNESCAPED_UNICODE);
        }
        $maj['teletravail'] = empty($d['teletravail']) ? 0 : 1;
        $maj['date_publication'] = date('Y-m-d');
        if ($lien !== '') {
            $maj['lien_source'] = $lien;
        }
        DB::table('job_offers')->where('id', $offreId)->update($maj);
        $jeton = Str::random(32);
        DB::table('depots_offres')->insert(['offre_id' => $offreId, 'jeton_hash' => hash('sha256', $jeton), 'contact_nom' => mb_substr((string) $employeur, 0, 120),
            'contact_email' => $email !== '' ? mb_substr($email, 0, 190) : null, 'contact_tel' => $tel !== '' ? mb_substr($tel, 0, 40) : null,
            'ip_hash' => hash('sha256', $ip . '|' . config('app.key')), 'statut' => 'a_verifier',
            'expire_le' => now()->addDays(self::VALIDITE_JOURS), 'created_at' => now()]);
        \Illuminate\Support\defer(static fn () => rescue(static fn () => self::prevenir($offreId)));

        return ['ok' => true, 'jeton' => $jeton, 'statut' => $statut, 'offre_id' => $offreId,
            'message' => 'Votre offre est bien reçue. Notre équipe la relit avant de la publier. Gardez le lien privé ci-dessous : il montre où elle en est.'];
    }

    /** L'offre attend une décision : e-mail et notification aux administrateurs chargés des offres, même s'ils ne sont pas connectés (D-185). */
    public static function prevenir(int $offreId): int
    {
        $o = DB::table('job_offers')->where(['id' => $offreId, 'statut' => 'a_verifier'])->first();
        if (! $o) {
            return 0;
        }
        foreach (Droits::destinataires('offres') as $u) {
            rescue(static fn () => PushService::pour((int) $u->id));
        }
        // envois en rafale : dix e-mails par heure au plus, chacun dit combien d'offres attendent
        if (! \Illuminate\Support\Facades\RateLimiter::attempt('courriel-depots', 10, static fn () => true, 3600)) {
            return 0;
        }
        $attente = DB::table('job_offers')->where('statut', 'a_verifier')->count();
        $liens = LiensSuspects::lire((string) $o->description, (string) $o->lien_source);
        $louches = array_values(array_filter($liens, static fn (array $l): bool => $l['alertes'] !== []));
        $n = 0;
        foreach (Droits::destinataires('offres_mail') as $u) {
            // les adresses sont écrites sans « https:// » : rien de ce qu'envoie un inconnu n'est cliquable dans cet e-mail
            $n += (int) rescue(static fn () => Courriel::envoyer((string) $u->email, (string) $u->fullname, 'Offre à valider : ' . mb_strimwidth((string) $o->titre, 0, 80, '…'), [
                'titre' => 'Une offre attend votre accord',
                'intro' => 'Un recruteur vient d’envoyer une offre. Personne ne la voit tant que vous ne l’avez pas publiée.',
                'champs' => ['Poste' => (string) $o->titre, 'Entreprise' => (string) $o->employeur, 'Lieu' => trim($o->lieu . ' ' . ($o->pays ?? '')),
                    'Liens' => $liens === [] ? 'Aucun' : implode("\n", array_unique(array_column($liens, 'site'))),
                    'Attention' => implode("\n", array_map(static fn (array $l): string => $l['site'] . ' : ' . implode(', ', $l['alertes']), array_slice($louches, 0, 5))),
                    'En attente' => $attente > 1 ? $attente . ' offres' : ''],
                'bouton' => ['Lire et décider', Courriel::site('admin/offres-emploi?onglet=detecteur')],
                'pourquoi' => 'Vous recevez cet e-mail parce que vous validez les offres du site.']), false);
        }

        return $n;
    }

    /** Dépôt valide pour ce jeton (non expiré), ou null. */
    public static function parJeton(string $jeton): ?object
    {
        if (! self::pret() || ! preg_match('/^[A-Za-z0-9]{32}$/', $jeton)) {
            return null;
        }

        return DB::table('depots_offres')->where('jeton_hash', hash('sha256', $jeton))->where('expire_le', '>', now())->first();
    }

    /** Référence opaque d'un candidat pour un dépôt (jamais son id). */
    public static function ref(int $userId, int $depotId): string
    {
        return substr(hash_hmac('sha256', $userId . '|' . $depotId, (string) config('app.key')), 0, 20);
    }

    /**
     * Page privée du recruteur : offre, fiches anonymes des profils qui correspondent et état des demandes.
     *
     * @return array{offre:?object, total:int, fiches:list<array<string,mixed>>}
     */
    public static function tableau(object $depot): array
    {
        $offre = DB::table('job_offers')->where('id', $depot->offre_id)->first(['id', 'titre', 'employeur', 'lieu', 'pays', 'statut', 'date_limite']);
        if (! $offre) {
            return ['offre' => null, 'total' => 0, 'fiches' => []];
        }
        $profils = $offre->statut === 'actif' ? Correspondance::pourOffre((int) $offre->id, 'recruteurs', self::SEUIL_RECRUTEUR) : [];
        $relations = DB::table('mises_en_relation')->where('depot_id', $depot->id)->get()->keyBy('user_id');
        $fiches = [];
        foreach (array_slice($profils, 0, 30) as $m) {
            $p = $m['profil'];
            $top = function (string $axe, int $n) use ($p) {
                $l = $p['poids'][$axe];
                uasort($l, fn ($a, $b) => $b['p'] <=> $a['p']);

                return array_values(array_map(fn ($v) => $v['l'], array_slice(array_filter($l, fn ($v) => $v['p'] > 0), 0, $n)));
            };
            $rel = $relations[$m['user_id']] ?? null;
            $fiche = ['ref' => self::ref($m['user_id'], (int) $depot->id), 'metiers' => $top('metiers', 3), 'competences' => $top('competences', 5),
                'ville' => $top('villes', 1)[0] ?? null, 'niveau' => $p['niveau'], 'correspondance' => $m['note'], 'statut' => $rel->statut ?? null, 'contact' => null];
            if ($rel && $rel->statut === 'acceptee') {
                $u = DB::table('users')->where('id', $m['user_id'])->first();
                $fiche['contact'] = ['nom' => (string) ($u->fullname ?? ''), 'email' => (string) ($u->email ?? ''), 'tel' => (string) ($u->phone ?? '')];
            }
            $fiches[] = $fiche;
        }

        return ['offre' => $offre, 'total' => count($profils), 'fiches' => $fiches];
    }

    /** Le recruteur demande une mise en relation avec la fiche « ref ». */
    public static function demander(object $depot, string $ref): bool
    {
        if (! preg_match('/^[a-f0-9]{20}$/', $ref)) {
            return false;
        }
        if (DB::table('job_offers')->where('id', $depot->offre_id)->value('statut') !== 'actif' || $depot->statut === 'a_verifier') {
            return false;   // aucun candidat n'est contacté avant la relecture (D-185)
        }
        foreach (Correspondance::pourOffre((int) $depot->offre_id, 'recruteurs', self::SEUIL_RECRUTEUR) as $m) {
            if (hash_equals(self::ref($m['user_id'], (int) $depot->id), $ref)) {
                DB::table('mises_en_relation')->insertOrIgnore(['depot_id' => $depot->id, 'user_id' => $m['user_id'], 'statut' => 'demandee', 'created_at' => now()]);

                return true;
            }
        }

        return false;
    }

    /** Demandes reçues par un candidat (avec le contact du recruteur seulement si elle est acceptée). */
    public static function demandesCandidat(int $userId): array
    {
        if (! self::pret()) {
            return [];
        }

        return DB::table('mises_en_relation as m')->join('depots_offres as d', 'd.id', '=', 'm.depot_id')->join('job_offers as o', 'o.id', '=', 'd.offre_id')
            ->where('m.user_id', $userId)->where('d.expire_le', '>', now())->orderByDesc('m.id')->limit(20)
            ->get(['m.id', 'm.statut', 'm.created_at', 'o.id as offre_id', 'o.titre', 'o.employeur', 'o.lieu', 'd.contact_email', 'd.contact_tel'])
            ->map(fn ($r) => ['id' => (int) $r->id, 'statut' => $r->statut, 'offre_id' => (int) $r->offre_id, 'titre' => $r->titre, 'employeur' => $r->employeur, 'lieu' => $r->lieu,
                'contact' => $r->statut === 'acceptee' ? ['email' => $r->contact_email, 'tel' => $r->contact_tel] : null])->all();
    }

    public static function repondre(int $userId, int $id, bool $accepte): bool
    {
        return self::pret() && DB::table('mises_en_relation')->where(['id' => $id, 'user_id' => $userId, 'statut' => 'demandee'])
            ->update(['statut' => $accepte ? 'acceptee' : 'refusee', 'repondu_le' => now()]) === 1;
    }
}
