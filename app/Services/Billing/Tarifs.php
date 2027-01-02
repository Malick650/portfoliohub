<?php

namespace App\Services\Billing;

use App\Models\User;
use App\Services\Payment\IntegritePaiements;
use App\Support\Paiement\Devises;
use App\Support\Paiement\PrixSaisis;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Services vendus à l'unité (D-144). Tout est réglé dans /admin/subscriptions et gardé dans la table « tarifs_services ».
 *  - creation_cv, creation_portfolio : paiement d'un document (prix dans « abonnements », comme avant) ; modifications comprises ensuite ;
 *  - traduction, adaptation, lettre  : achat d'un service, gardé dans « paiement_cv » (colonne service) et consommé dans « usage_service ».
 * L'analyse, les suggestions de l'IA et l'extraction ne sont jamais vendues : elles sont comprises ou non dans un plan.
 */
final class Tarifs
{
    /** code => [nom, droit du plan qu'il remplace (null = création d'un document), ce que reçoit la personne au singulier, au pluriel, mot pour recommencer] */
    public const SERVICES = [
        'creation_cv' => ['Création d’un CV', null, 'CV', 'CV'],
        'creation_portfolio' => ['Création d’un portfolio', null, 'portfolio', 'portfolios'],
        'traduction' => ['Traduction', 'traduction', 'document traduit', 'documents traduits'],
        'adaptation' => ['Adaptation d’un CV à une offre', 'adaptation', 'CV adapté à une offre', 'CV adaptés à une offre'],
        'lettre' => ['Lettre de motivation écrite par l’IA', 'lettre_ia', 'lettre écrite', 'lettres écrites'],
    ];

    /** @return array<string,array{code:string,nom:string,en_vente:bool,prix:float,devise:string,quantite:int,modifications:?int,bloque:bool}> */
    public static function tous(): array
    {
        if (! Schema::hasTable('tarifs_services')) {
            return [];
        }
        $plan = DB::table('abonnements')->orderBy('prix')->first();
        $devise = (string) ($plan->devise ?? 'XOF') ?: 'XOF';
        $lignes = DB::table('tarifs_services')->get()->keyBy('code');
        $out = [];
        foreach (self::SERVICES as $code => $s) {
            if (! $l = $lignes->get($code)) {
                continue;
            }
            $creation = $s[1] === null;
            $prix = $creation ? (float) ($plan->{'prix_' . $code} ?? 0) : (float) $l->prix;
            $out[$code] = ['code' => $code, 'nom' => $s[0], 'en_vente' => $prix > 0 && ($creation || (bool) $l->en_vente), 'prix' => $prix, 'devise' => $devise,
                'quantite' => $creation ? 1 : max(1, (int) $l->quantite), 'modifications' => $l->modifications === null ? null : (int) $l->modifications,
                'bloque' => (bool) ($l->telechargement_bloque ?? false)];
        }

        return $out;
    }

    public static function nom(string $code): string
    {
        return self::SERVICES[$code][0] ?? 'Service';
    }

    public static function un(string $code): ?array
    {
        return self::tous()[$code] ?? null;
    }

    /** Service qui remplace un droit absent ou épuisé du plan (en vente ou non : un achat déjà fait reste utilisable). */
    public static function pourDroit(string $droit): ?array
    {
        foreach (self::SERVICES as $code => $s) {
            if ($s[1] === $droit) {
                return self::un($code);
            }
        }

        return null;
    }

    /** « 1 document traduit, puis 3 modifications ». */
    public static function contenu(array $t): string
    {
        $s = self::SERVICES[$t['code']];
        $q = (int) $t['quantite'];
        $m = $t['modifications'];

        return $q . ' ' . $s[$q > 1 ? 3 : 2] . match (true) {
            $m === null => ', modifications sans limite',
            $m === 0 => ', sans modification ensuite',
            default => ', puis ' . $m . ' modification' . ($m > 1 ? 's' : '') . ($q > 1 ? ' pour chacun' : ''),
        };
    }

    /** @return list<array{0:string,1:string,2:string}> lignes [nom, prix écrit, contenu] des services en vente, pour les pages qui montrent les plans */
    public static function lignes(): array
    {
        return array_values(array_map(fn ($t) => [$t['nom'], Devises::prix($t['prix'], $t['devise']), self::contenu($t)], array_filter(self::tous(), fn ($t) => $t['en_vente'])));
    }

    /**
     * Modifications permises sur un document payé à l'unité (0 = sans limite, comme partout dans le code).
     * Sans la table (avant la migration) : la limite du plan.
     */
    public static function modifications(string $type, int $limiteDuPlan): int
    {
        $t = self::un($type === 'cv' ? 'creation_cv' : 'creation_portfolio');

        return $t === null ? $limiteDuPlan : (int) ($t['modifications'] ?? 0);
    }

    /** CV payé à l'unité : le téléchargement est-il bloqué une fois les modifications épuisées ? (D-150) Sans la table : le réglage du plan. */
    public static function cvBloque(bool $duPlan): bool
    {
        $t = self::un('creation_cv');

        return $t === null ? $duPlan : $t['bloque'];
    }

    // ───────────────────────────── Réglage par l'administrateur ─────────────────────────────

    /** Enregistre le formulaire des services. Renvoie un message de refus, ou null si tout est enregistré. */
    public static function enregistrer(array $entree): ?string
    {
        $lignes = [];
        $saisis = [];
        $tous = self::tous();
        foreach (self::SERVICES as $code => $s) {
            if (! is_array($e = $entree[$code] ?? null)) {
                continue;
            }
            $creation = $s[1] === null;
            $vente = $creation || ! empty($e['en_vente']);
            $prix = $e['prix'] ?? '';
            if (! is_numeric($prix) || (float) $prix < 0 || (float) $prix > 9999999) {
                return $s[0] . ' : écrivez un prix, par exemple 500.';
            }
            // D-157 : prix tapé dans la devise du site, gardé en francs CFA ; prix non touché = base inchangée
            $base = $tous[$code]['devise'] ?? 'XOF';
            $avant = $tous[$code]['prix'] ?? null;
            $saisi = (float) $prix;
            if (($prix = PrixSaisis::entree($saisi, $avant, $base)) !== $avant) {
                $saisis[($creation ? '' : 'service:') . $code] = [$saisi, $base];
            }
            if ($vente && (float) $prix < 1) {
                return $s[0] . ' : le prix doit être au moins 1.' . ($creation ? '' : ' Pour ne plus vendre ce service, décochez « En vente ».');
            }
            $q = $creation ? 1 : ($e['quantite'] ?? '');
            if (! ctype_digit((string) $q) || (int) $q < 1 || (int) $q > 1000) {
                return $s[0] . ' : le nombre de documents doit être entre 1 et 1000.';
            }
            $m = ! empty($e['sans_limite']) ? null : ($e['modifications'] ?? '');
            if ($m !== null && (! ctype_digit((string) $m) || (int) $m > 10000)) {
                return $s[0] . ' : écrivez le nombre de modifications, ou choisissez « Sans limite ».';
            }
            if ($creation && $m !== null && (int) $m < 1) {
                return $s[0] . ' : permettez au moins 1 modification, ou choisissez « Sans limite ».';
            }
            $lignes[$code] = ['en_vente' => $vente, 'prix' => round((float) $prix, 2), 'quantite' => (int) $q, 'modifications' => $m === null ? null : (int) $m, 'updated_at' => now()]
                + ($code === 'creation_cv' && array_key_exists('bloque', $e) && Schema::hasColumn('tarifs_services', 'telechargement_bloque') ? ['telechargement_bloque' => ! empty($e['bloque']) ? 1 : 0] : []);
        }
        if ($lignes === []) {
            return 'Rien à enregistrer.';
        }
        DB::transaction(function () use ($lignes) {
            foreach ($lignes as $code => $l) {
                if (self::SERVICES[$code][1] === null) {
                    DB::table('abonnements')->update(['prix_' . $code => $l['prix']]);
                }
                DB::table('tarifs_services')->updateOrInsert(['code' => $code], $l);
            }
        });
        foreach ($saisis as $cle => [$saisi, $base]) {
            PrixSaisis::noter($cle, $saisi, $base);
        }

        return null;
    }

    // ───────────────────────────── Achats de la personne ─────────────────────────────

    /** Achats réussis et authentiques (sceau vérifié), du plus ancien au plus récent. */
    private static function achats(int $userId, string $code, bool $verrou = false): array
    {
        if (! Schema::hasTable('usage_service') || ! Schema::hasColumn('paiement_cv', 'service')) {
            return [];
        }
        $q = DB::table('paiement_cv')->where(['user_id' => $userId, 'service' => $code, 'statut' => 'success'])->orderBy('id');

        return ($verrou ? $q->lockForUpdate() : $q)->get()->filter(fn ($p) => IntegritePaiements::valide('cv', $p))->values()->all();
    }

    /**
     * Prend une utilisation sur un achat : une modification d'un document déjà servi, sinon un nouveau document.
     * Verrou en base : des demandes simultanées ne dépassent jamais l'achat. @return int|null numéro à rendre si l'action échoue
     */
    public static function reserver(int $userId, string $code, string $cle): ?int
    {
        $cle = mb_substr($cle, 0, 80);

        return DB::transaction(function () use ($userId, $code, $cle) {
            DB::table('usage_service')->where(['user_id' => $userId, 'cle' => $cle, 'n' => 0])->delete();   // essais rendus après un échec
            $libre = null;
            foreach (self::achats($userId, $code, true) as $p) {
                $u = DB::table('usage_service')->where('paiement_id', $p->id)->where('n', '>', 0)->get()->keyBy('cle');
                // Document servi avant son premier enregistrement (« nouveau ») : c'est le même, il prend son vrai numéro.
                $ligne = $u->get($cle) ?? $u->get(self::cleNouveau($cle));
                if ($ligne && ($p->modifications === null || (int) $ligne->n < 1 + (int) $p->modifications)) {
                    DB::table('usage_service')->where('id', $ligne->id)->update(['cle' => $cle, 'n' => (int) $ligne->n + 1, 'updated_at' => now()]);

                    return (int) $ligne->id;
                }
                if (! $ligne && $libre === null && $u->count() < (int) $p->quantite) {
                    $libre = (int) $p->id;
                }
            }
            if ($libre === null) {
                return null;
            }
            return (int) DB::table('usage_service')->insertGetId(['paiement_id' => $libre, 'user_id' => $userId, 'cle' => $cle, 'n' => 1, 'updated_at' => now()]);
        });
    }

    /** L'action a échoué : rien n'est décompté. */
    public static function rendre(int $usageId): void
    {
        DB::table('usage_service')->where('id', $usageId)->where('n', '>', 0)->update(['n' => DB::raw('n - 1')]);
    }

    /** Documents encore à servir et modifications encore permises. @return array{documents:int, modifications:?int} */
    public static function solde(int $userId, string $code): array
    {
        $docs = 0;
        $mods = 0;
        foreach (self::achats($userId, $code) as $p) {
            $u = DB::table('usage_service')->where('paiement_id', $p->id)->where('n', '>', 0)->pluck('n');
            $docs += max(0, (int) $p->quantite - $u->count());
            $mods = $mods === null || $p->modifications === null && $u->isNotEmpty() ? null
                : $mods + $u->sum(fn ($n) => max(0, 1 + (int) $p->modifications - (int) $n));
        }

        return ['documents' => $docs, 'modifications' => $mods];
    }

    public static function disponible(int $userId, string $code): bool
    {
        $s = self::solde($userId, $code);

        return $s['documents'] > 0 || $s['modifications'] === null || $s['modifications'] > 0;
    }

    /** Lettres achetées : elles s'ajoutent au nombre de lettres du plan. */
    public static function lettresAchetees(int $userId): int
    {
        return (int) array_sum(array_map(fn ($p) => (int) $p->quantite, self::achats($userId, 'lettre')));
    }

    private static function cleNouveau(string $cle): string
    {
        return preg_replace('/^(cv|lettre):\d+/', '$1:0', $cle) ?? $cle;
    }

    /** Document concerné par la demande : numéro accepté seulement s'il appartient à la personne (0 = pas encore enregistré), plus la langue ou l'offre. */
    public static function cle(User $user, string $code, array $d): string
    {
        $lettre = $code === 'lettre' || ($code === 'traduction' && array_key_exists('fields', $d));
        $id = (int) ($lettre ? ($d['lettre_id'] ?? 0) : ($d['cv_id'] ?? $d['cv']['cv_id'] ?? 0));
        $table = $lettre ? 'lettres' : 'cv';
        if ($id > 0 && ! DB::table($table)->where(['id' => $id, 'user_id' => $user->id])->exists()) {
            $id = 0;
        }
        $suite = match ($code) {
            'traduction' => ':' . substr(preg_replace('/[^a-z\-]/', '', strtolower((string) ($d['lang'] ?? ''))) ?? '', 0, 10),
            'adaptation' => ':' . substr(hash('sha256', (string) ((int) ($d['offre_id'] ?? 0) ?: trim((string) ($d['offre_texte'] ?? '')))), 0, 24),
            default => '',
        };

        return ($lettre ? 'lettre:' : 'cv:') . $id . $suite;
    }
}
