<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Support\Otp;
use App\Support\Securite\CleAcces;
use App\Support\Securite\RefusCle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;

/**
 * Deuxième vérification des administrateurs (D-188). Le mot de passe ne suffit plus : clé d'accès de l'appareil, code par e-mail ou code de secours.
 * Elle s'active quand l'administrateur a recopié un code reçu par e-mail : personne ne peut être enfermé dehors par une adresse morte.
 */
final class DoubleAdmin
{
    private const SESSION = 'double_admin';
    private const TEMOIN = 'ph_double';
    private const ENTREE = 43200;        // une confirmation ouvre l'administration 12 heures sur cet appareil
    public const RECENTE = 600;         // retraits, clés de paiement, droits : confirmation de moins de 10 minutes
    private const CODE = 600;
    private const ESSAIS = 8;
    public const SECOURS = 8;

    /** Écritures qui demandent une confirmation récente. */
    private const SENSIBLES = ['api/admin/retraits/create', 'api/admin/soldes/cle', 'api/admin/payment_methods/*'];
    private const REGLAGES = ['add_admin', 'update_permissions', 'update_alertes', 'change_admin_password', 'change_password'];

    private static ?bool $table = null;

    public static function table(): bool
    {
        return self::$table ??= (bool) rescue(static fn () => Schema::hasTable('cles_admin'), false, false);
    }

    public static function oublier(): void
    {
        self::$table = null;
    }

    private static function lignes(int $userId, string $type): \Illuminate\Database\Query\Builder
    {
        return DB::table('cles_admin')->where('user_id', $userId)->where('type', $type);
    }

    public static function active(User $u): bool
    {
        return self::table() && DB::table('cles_admin')->where('user_id', $u->id)->whereIn('type', ['courriel', 'cle'])->exists();
    }

    /* ───────── Confirmation ───────── */

    private static function preuve(User $u): string
    {
        return hash_hmac('sha256', 'double|' . $u->id . '|' . $u->getAuthPassword(), (string) config('app.key'));   // mot de passe changé : tout est à refaire
    }

    /** Heure de la dernière confirmation valable, ou 0. */
    public static function quand(Request $r, User $u): int
    {
        $v = $r->hasSession() ? $r->session()->get(self::SESSION) : null;
        $c = json_decode(is_string($c = $r->cookie(self::TEMOIN)) ? $c : '', true);
        $t = 0;
        foreach ([$v, $c] as $x) {
            if (is_array($x) && is_string($x['p'] ?? null) && hash_equals(self::preuve($u), $x['p']) && ($q = (int) ($x['t'] ?? 0)) <= now()->getTimestamp()) {
                $t = max($t, $q);
            }
        }

        return now()->getTimestamp() - $t <= self::ENTREE ? $t : 0;
    }

    public static function confirmer(Request $r, User $u, string $moyen): void
    {
        $x = ['p' => self::preuve($u), 't' => now()->getTimestamp()];
        $r->session()->migrate(true);   // nouvel identifiant de session, même jeton de formulaire : l'action interrompue peut repartir
        $r->session()->put(self::SESSION, $x);
        $r->session()->forget(['double_code', 'double_defi', 'double_plus_tard']);
        Cookie::queue(self::TEMOIN, (string) json_encode($x), intdiv(self::ENTREE, 60));
        RateLimiter::clear('double-essai:' . $u->id);
        JournalSecurite::noter('double_ok', 1, $moyen, $u->id);
    }

    public static function fermer(): void
    {
        Cookie::queue(Cookie::forget(self::TEMOIN));
    }

    public static function recente(Request $r, User $u): bool
    {
        return now()->getTimestamp() - self::quand($r, $u) <= self::RECENTE;
    }

    /** '' : passe ; 'entrer' : confirmation à faire ; 'geste' : confirmation trop ancienne pour cette action. */
    public static function manque(Request $r, User $u): string
    {
        if (! $u->isAdmin() || ! self::active($u)) {
            return '';
        }
        if (self::quand($r, $u) === 0) {
            return 'entrer';
        }
        $action = $r->input('action');
        $sensible = ! $r->isMethodSafe() && (self::viseAdmin($r) || $r->is(...self::SENSIBLES) || ($r->is('admin/settings') && in_array(is_string($action) ? $action : '', self::REGLAGES, true)));

        return $sensible && ! self::recente($r, $u) ? 'geste' : '';
    }

    /** Modifier ou supprimer le compte d'un administrateur : son adresse reçoit les codes. */
    private static function viseAdmin(Request $r): bool
    {
        $id = $r->input('id') ?? $r->input('user_id');

        return $r->is('api/admin/users/*') && is_numeric($id) && DB::table('users')->where('id', (int) $id)->value('role') == User::ROLE_ADMIN;
    }

    /* ───────── Code par e-mail ───────── */

    /** @return string message d'erreur, vide si l'e-mail est parti */
    public static function envoyerCode(Request $r, User $u): string
    {
        $cle = 'double-envoi:' . $u->id;
        if (RateLimiter::tooManyAttempts($cle, 6)) {
            return 'Six codes ont déjà été envoyés en une heure. Utilisez votre appareil ou un code de secours, ou attendez un peu.';
        }
        RateLimiter::hit($cle, 3600);
        $code = Otp::generate();
        try {
            Courriel::envoyer((string) $u->email, (string) $u->fullname, $code . ' est votre code pour entrer dans l’administration', ['titre' => 'Entrer dans l’administration',
                'intro' => 'Voici le code à recopier sur la page où vous venez de donner votre mot de passe.', 'code' => $code,
                'note' => 'Il est valable 10 minutes. Ne le donnez à personne, même à quelqu’un qui dit travailler pour le site. Cet e-mail ne contient aucun lien : un message qui vous demande de cliquer pour « sécuriser » le site est faux.',
                'champs' => ['Demandé depuis' => 'adresse ' . $r->ip()],
                'texte' => 'Vous n’avez rien demandé ? Quelqu’un connaît votre mot de passe : changez-le tout de suite.',
                'pourquoi' => 'Vous recevez cet e-mail parce que vous administrez le site.']);
        } catch (\Throwable $e) {
            report($e);

            return 'L’e-mail n’a pas pu partir. Utilisez votre appareil ou un code de secours, ou réessayez dans un instant.';
        }
        $r->session()->put('double_code', ['h' => Otp::hash($u->id . '|' . $code), 'fin' => now()->getTimestamp() + self::CODE, 'n' => 0]);

        return '';
    }

    public static function essaisEpuises(User $u): bool
    {
        return RateLimiter::tooManyAttempts('double-essai:' . $u->id, self::ESSAIS);
    }

    private static function refus(User $u, string $moyen): void
    {
        RateLimiter::hit('double-essai:' . $u->id, 1800);
        JournalSecurite::noter('double_refus', JournalSecurite::GRAVE, $moyen, $u->id);
    }

    public static function verifierCode(Request $r, User $u, string $code): bool
    {
        $c = $r->session()->get('double_code');
        if (! is_array($c) || $c['fin'] < now()->getTimestamp() || $c['n'] >= 5 || ! preg_match('/^\d{6}$/', $code) || ! hash_equals($c['h'], Otp::hash($u->id . '|' . $code))) {
            if (is_array($c)) {
                $r->session()->put('double_code.n', $c['n'] + 1);
            }
            self::refus($u, 'code par e-mail');

            return false;
        }
        $r->session()->forget('double_code');
        $premiere = ! self::active($u);
        if (self::table()) {
            DB::table('cles_admin')->insertOrIgnore(['user_id' => $u->id, 'type' => 'courriel', 'empreinte' => hash('sha256', mb_strtolower((string) $u->email)), 'nom' => 'E-mail', 'created_at' => now()]);
        }
        self::confirmer($r, $u, 'code par e-mail');
        if ($premiere) {
            Courriel::alerteCompte((string) $u->email, (string) $u->fullname, 'Deuxième vérification activée pour l’administration');
        }

        return true;
    }

    /* ───────── Codes de secours ───────── */

    private static function empreinteSecours(int $userId, string $code): string
    {
        return hash_hmac('sha256', 'secours|' . $userId . '|' . $code, (string) config('app.key'));
    }

    /** @return list<string> nouveaux codes, montrés une seule fois ; les anciens ne marchent plus */
    public static function nouveauxSecours(User $u): array
    {
        $codes = [];
        while (count($codes) < self::SECOURS) {
            $c = '';
            for ($i = 0; $i < 10; $i++) {
                $c .= 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'[random_int(0, 30)];
            }
            $codes[$c] = $c;
        }
        DB::transaction(static function () use ($u, $codes) {
            self::lignes($u->id, 'secours')->delete();
            foreach ($codes as $c) {
                DB::table('cles_admin')->insert(['user_id' => $u->id, 'type' => 'secours', 'empreinte' => self::empreinteSecours($u->id, $c), 'created_at' => now()]);
            }
        });
        JournalSecurite::noter('double_modifie', 1, 'nouveaux codes de secours', $u->id);

        return array_map(static fn (string $c): string => substr($c, 0, 5) . '-' . substr($c, 5), array_values($codes));
    }

    public static function secoursRestants(User $u): int
    {
        return self::table() ? self::lignes($u->id, 'secours')->count() : 0;
    }

    public static function verifierSecours(Request $r, User $u, string $code): bool
    {
        $code = (string) preg_replace('/[^A-Z0-9]/', '', strtoupper($code));
        // Effacé en une seule opération : le même code envoyé deux fois en même temps ne marche qu'une fois.
        if (strlen($code) !== 10 || ! self::table() || self::lignes($u->id, 'secours')->where('empreinte', self::empreinteSecours($u->id, $code))->delete() !== 1) {
            self::refus($u, 'code de secours');

            return false;
        }
        self::confirmer($r, $u, 'code de secours');
        Courriel::alerteCompte((string) $u->email, (string) $u->fullname, 'Un code de secours a servi pour entrer dans l’administration', 'Il en reste ' . self::secoursRestants($u) . '.');

        return true;
    }

    /* ───────── Clés d'accès ───────── */

    /** @return list<object> */
    public static function cles(User $u): array
    {
        return self::table() ? self::lignes($u->id, 'cle')->orderBy('id')->get(['id', 'identifiant', 'cle_publique', 'compteur', 'nom', 'utilise_le', 'created_at'])->all() : [];
    }

    private static function origine(Request $r): string
    {
        return $r->getSchemeAndHttpHost();
    }

    /** Demande à signer par l'appareil : au hasard, valable 5 minutes, une seule fois. */
    public static function defi(Request $r, User $u, bool $ajouter): array
    {
        $defi = CleAcces::b64(random_bytes(32));
        $r->session()->put('double_defi', ['d' => $defi, 'a' => $ajouter, 'fin' => now()->getTimestamp() + 300]);
        $cles = array_map(static fn ($c): array => ['type' => 'public-key', 'id' => $c->identifiant], self::cles($u));
        $commun = ['challenge' => $defi, 'timeout' => 120000];

        return $ajouter ? $commun + ['rp' => ['id' => $r->getHost(), 'name' => \App\Models\Setting::platformName()],
            'user' => ['id' => CleAcces::b64(hash_hmac('sha256', 'cle|' . $u->id, (string) config('app.key'), true)), 'name' => (string) $u->email, 'displayName' => (string) $u->fullname],
            'pubKeyCredParams' => array_map(static fn (int $a): array => ['type' => 'public-key', 'alg' => $a], CleAcces::ALGOS), 'excludeCredentials' => $cles,
            'authenticatorSelection' => ['userVerification' => 'required', 'residentKey' => 'preferred'], 'attestation' => 'none']
            : $commun + ['rpId' => $r->getHost(), 'allowCredentials' => $cles, 'userVerification' => 'required'];
    }

    private static function prendreDefi(Request $r, bool $ajouter): string
    {
        $d = $r->session()->pull('double_defi');
        if (! is_array($d) || $d['a'] !== $ajouter || $d['fin'] < now()->getTimestamp()) {
            throw new RefusCle('demande expirée');
        }

        return (string) $d['d'];
    }

    public static function ajouterCle(Request $r, User $u, array $reponse, string $nom): bool
    {
        try {
            $c = CleAcces::enregistrer($reponse, self::prendreDefi($r, true), self::origine($r), $r->getHost());
        } catch (RefusCle $e) {
            JournalSecurite::noter('double_refus', 2, 'ajout d’une clé : ' . $e->getMessage(), $u->id);

            return false;
        }
        if (count(self::cles($u)) >= 10) {
            return false;
        }
        $nom = mb_substr(trim((string) preg_replace('/[^\p{L}\p{N} .,’\'()-]/u', '', $nom)), 0, 60) ?: 'Appareil';
        DB::table('cles_admin')->insertOrIgnore(['user_id' => $u->id, 'type' => 'cle', 'empreinte' => hash('sha256', $c['id']), 'identifiant' => $c['id'], 'cle_publique' => $c['cle'], 'compteur' => $c['compteur'], 'nom' => $nom, 'created_at' => now()]);
        JournalSecurite::noter('double_modifie', 1, 'appareil ajouté', $u->id);
        Courriel::alerteCompte((string) $u->email, (string) $u->fullname, 'Un appareil peut maintenant ouvrir l’administration', $nom);

        return true;
    }

    public static function verifierCle(Request $r, User $u, array $reponse): bool
    {
        try {
            $defi = self::prendreDefi($r, false);
            $id = is_string($reponse['id'] ?? null) ? $reponse['id'] : '';
            $c = self::table() ? self::lignes($u->id, 'cle')->where('empreinte', hash('sha256', $id))->first() : null;   // seulement les clés de CE compte
            if (! $c) {
                throw new RefusCle('appareil inconnu');
            }
            $n = CleAcces::verifier($reponse, $defi, self::origine($r), $r->getHost(), (string) $c->cle_publique, (int) $c->compteur);
        } catch (RefusCle $e) {
            self::refus($u, 'appareil : ' . $e->getMessage());

            return false;
        }
        DB::table('cles_admin')->where('id', $c->id)->update(['compteur' => $n, 'utilise_le' => now()]);
        self::confirmer($r, $u, 'appareil');

        return true;
    }

    public static function retirerCle(User $u, int $id): bool
    {
        if (self::lignes($u->id, 'cle')->where('id', $id)->delete() !== 1) {
            return false;
        }
        JournalSecurite::noter('double_modifie', 1, 'appareil retiré', $u->id);
        Courriel::alerteCompte((string) $u->email, (string) $u->fullname, 'Un appareil ne peut plus ouvrir l’administration');

        return true;
    }

    /** Dépannage depuis le serveur, ou par un super administrateur pour un autre : tout est à refaire au prochain passage. */
    public static function remettreAZero(int $userId): int
    {
        $n = self::table() ? DB::table('cles_admin')->where('user_id', $userId)->delete() : 0;
        RateLimiter::clear('double-essai:' . $userId);
        RateLimiter::clear('double-envoi:' . $userId);
        JournalSecurite::noter('double_modifie', 2, 'remise à zéro, compte n° ' . $userId, $userId);

        return $n;
    }
}
