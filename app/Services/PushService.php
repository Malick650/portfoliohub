<?php

namespace App\Services;

use App\Models\User;
use App\Support\Paiement\PaiementNotifs;
use App\Support\Ui\NotifPrefs;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

/** Notifications « Web Push » sans bibliothèque : signal signé (VAPID), le texte est lu ensuite par sw.js. */
class PushService
{
    private const HOTES = '#(^|\.)(fcm\.googleapis\.com|push\.services\.mozilla\.com|push\.apple\.com|notify\.windows\.com)$#';

    private static function lire(string $k): array
    {
        return (array) json_decode((string) DB::table('settings')->where('setting_key', $k)->value('setting_value'), true);
    }

    private static function ecrire(string $k, array $v): void
    {
        DB::table('settings')->updateOrInsert(['setting_key' => $k], ['setting_value' => json_encode($v)]);
    }

    private static function b64(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    /** Paire de clés créée au premier usage (clé privée chiffrée avec APP_KEY). */
    public static function cles(): array
    {
        $v = self::lire('push_vapid');
        if (empty($v['pub'])) {
            $k = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
            if (! $k || ! openssl_pkey_export($k, $pem)) {   // réglage d'OpenSSL absent (poste Windows) : pas de notification, jamais d'erreur
                return ['pub' => '', 'prive' => ''];
            }
            $ec = openssl_pkey_get_details($k)['ec'];
            $pub = "\x04" . str_pad($ec['x'], 32, "\0", STR_PAD_LEFT) . str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);
            $v = ['pub' => self::b64($pub), 'prive' => Crypt::encryptString($pem)];
            self::ecrire('push_vapid', $v);
        }

        return $v;
    }

    private static function contact(): string
    {
        $url = \App\Support\Seo\Referencement::adresse();

        return str_starts_with($url, 'https://') && ! str_contains($url, 'localhost') ? $url : 'mailto:' . config('mail.from.address');
    }

    private static function envoyer(string $url): int
    {
        $v = self::cles();
        if ($v['pub'] === '') {
            return 0;
        }
        $p = parse_url($url);
        $jwt = self::b64(json_encode(['typ' => 'JWT', 'alg' => 'ES256'])) . '.' . self::b64(json_encode(['aud' => 'https://' . $p['host'], 'exp' => time() + 3600, 'sub' => self::contact()]));
        openssl_sign($jwt, $der, Crypt::decryptString($v['prive']), OPENSSL_ALGO_SHA256);
        // Signature DER → r||s (64 octets)
        $i = 3;
        $sig = '';
        for ($n = 0; $n < 2; $n++) {
            $len = ord($der[$i]);
            $sig .= str_pad(ltrim(substr($der, $i + 1, $len), "\0"), 32, "\0", STR_PAD_LEFT);
            $i += $len + 2;
        }
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => '', CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 4,
            CURLOPT_HTTPHEADER => ['Authorization: vapid t=' . $jwt . '.' . self::b64($sig) . ', k=' . $v['pub'], 'TTL: 86400', 'Urgency: high', 'Content-Length: 0']]);
        curl_exec($c);
        $code = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        curl_close($c);
        if ($code < 200 || $code >= 300) {
            Log::warning('Push refusé', ['service' => $p['host'], 'code' => $code]);
        }

        return $code;
    }

    /** Montant et nom réservés aux administrateurs qui ont accès à l'historique des paiements. */
    private static function texteAdmin(User $u): string
    {
        return \App\Support\Admin\Droits::peut('payment-history', $u) && ($t = PaiementNotifs::dernierAdmin()['texte']) !== ''
            ? $t : 'Vous avez reçu un nouveau paiement.';
    }

    /** Titre de la dernière annonce reçue. */
    private static function annonce(int $uid): string
    {
        $t = (string) DB::table('broadcast_recipients as r')->join('broadcasts as b', 'b.id', '=', 'r.broadcast_id')->where('r.user_id', $uid)->orderByDesc('r.sent_at')->orderByDesc('r.id')->value('b.title');

        $t = trim(Diffusion::pour($t, (string) DB::table('users')->where('id', $uid)->value('fullname')));   // {prénom} (D-184)

        return $t !== '' ? 'Annonce : ' . mb_strimwidth($t, 0, 100, '…') : 'Vous avez une nouvelle annonce.';
    }

    private static function etat(User $u): array
    {
        if ($u->isAdmin()) {
            // D-152 : seulement les alertes cochées pour lui, dans les sections qui lui sont ouvertes
            $ev = array_intersect_key(['support' => static fn () => (int) DB::table('support_messages')->where('sender', 'user')->max('id'),
                'paiements' => static fn () => (int) DB::table('admin_payment_notifications')->max('id'),
                'depots' => static fn () => (int) rescue(static fn () => DB::table('depots_offres')->max('id'), 0, false),
                'securite' => static fn () => \App\Services\Commande\Garde::derniere()['id']], array_flip(array_map(static fn (string $a): string => $a === 'offres' ? 'depots' : $a, \App\Support\Admin\Droits::alertes($u))));

            return ['ev' => array_map(static fn ($f) => $f(), $ev), 'rappels' => [], 'prefs' => NotifPrefs::lire($u->id)];
        }
        $e = NotifPrefs::etat($u);
        $p = $e['prefs'];
        $types = array_keys(array_filter(['like' => $p['likes'], 'visit' => $p['visites_portfolio'], 'cv_visit' => $p['visites_cv']]));
        $e['ev']['activite'] = (int) DB::table('portfolio_notifications')->where('user_id', $u->id)->whereIn('type', $types)->max('id');
        if ($p['support']) {
            $e['ev']['support'] = (int) DB::table('support_messages')->where(['user_id' => $u->id, 'sender' => 'admin'])->max('id');
        }

        return $e;
    }

    private static function pousser(int $uid, array $d, array $message): void
    {
        $d['message'] = $message;
        self::ecrire('push_abo_' . $uid, $d);
        foreach ($d['appareils'] as $i => $url) {
            if (in_array(self::envoyer($url), [404, 410], true)) {
                unset($d['appareils'][$i]);
                self::ecrire('push_abo_' . $uid, $d);
            }
        }
    }

    public static function abonner(User $u, string $url): bool
    {
        $p = parse_url($url);
        if (($p['scheme'] ?? '') !== 'https' || isset($p['port']) || ! preg_match(self::HOTES, $p['host'] ?? '') || strlen($url) > 1000) {
            return false;
        }
        // Un appareil n'appartient qu'au dernier compte qui l'a activé. Le compte courant est exclu : s'y retirer faisait passer
        // l'appareil pour « nouveau » à chaque page (confirmation en boucle).
        $connu = false;
        foreach (DB::table('settings')->where('setting_key', 'like', 'push\_abo\_%')->pluck('setting_key') as $k) {
        $d = self::lire($k);
            if (in_array($url, $d['appareils'] ?? [], true)) {
                $connu = true;
                if ($k === 'push_abo_' . $u->id) {
                    continue;
                }
                $d['appareils'] = array_values(array_diff($d['appareils'], [$url]));
                self::ecrire($k, $d);
            }
        }
        $d = self::lire('push_abo_' . $u->id);
        $d['appareils'] = array_slice(array_values(array_unique(array_merge($d['appareils'] ?? [], [$url]))), -5);
        $d['repere'] ??= self::etat($u)['ev'];
        $d['rappel'] ??= time();
        // Confirmation une seule fois par appareil, envoyée à lui seul (pas aux autres appareils du compte).
        if (! $connu) {
            $d['message'] = ['texte' => 'Les notifications sont activées sur cet appareil.', 'url' => '/'];
        }
        self::ecrire('push_abo_' . $u->id, $d);
        if (! $connu) {
            self::envoyer($url);
        }

        return true;
    }

    /** Essai demandé dans les paramètres : seulement vers un appareil déjà relié à ce compte. */
    public static function essai(User $u, string $url): bool
    {
        $d = self::lire('push_abo_' . $u->id);
        if (! in_array($url, $d['appareils'] ?? [], true)) {
            return false;
        }
        $d['message'] = ['texte' => 'Essai réussi : cet appareil reçoit vos notifications.', 'url' => '/'];
        self::ecrire('push_abo_' . $u->id, $d);
        $code = self::envoyer($url);

        return $code >= 200 && $code < 300;
    }

    /** L'adresse de l'appareil, connue de lui seul, sert de clé : pas besoin de session ouverte. */
    public static function message(string $appareil): array
    {
        foreach (DB::table('settings')->where('setting_key', 'like', 'push\_abo\_%')->pluck('setting_key') as $k) {
        $d = self::lire($k);
            if ($appareil !== '' && in_array($appareil, $d['appareils'] ?? [], true)) {
                return ($d['message'] ?? []) + ['titre' => \App\Models\Setting::platformName()];
            }
        }

        return [];
    }

    public static function balayer(): void
    {
        $verrou = Cache::lock('push-verrou', 300);
        if (! $verrou->get()) {
            return;
        }
        try {
            self::parcourir();
        } finally {
            $verrou->release();
        }
    }

    private static function parcourir(): void
    {
        $debut = microtime(true);   // D-083 : 4 secondes au plus par passage, la suite 30 secondes après
        foreach (DB::table('settings')->where('setting_key', 'like', 'push\_abo\_%')->inRandomOrder()->pluck('setting_key') as $k) {
            if (microtime(true) - $debut > 4) {
                return;
            }
            self::traiter($k);
        }
    }

    /** Notifie une seule personne, tout de suite (offres trouvées pour elle). */
    public static function pour(int $uid): void
    {
        self::traiter('push_abo_' . $uid);
    }

    private static function traiter(string $k): void
    {
        $d = self::lire($k);
            $u = User::find((int) substr($k, 9));
            if (! $u || empty($d['appareils'])) {
                return;
            }
            $e = self::etat($u);
            if (($e['prefs']['push'] ?? true) === false) {
                return;
            }
            $admin = $u->isAdmin();
            $textes = [
                'securite' => [$admin ? \App\Services\Commande\Garde::derniere()['texte'] : '', '/admin/commande'],
                'support' => [$admin ? 'Nouveau message au support.' : 'Le support vous a répondu.', $admin ? '/admin/support' : '/utilisateur/support'],
                'paiements' => $admin
                    ? [self::texteAdmin($u), '/admin/notifications']
                    : [$e['paiement']['texte'] ?? '', $e['paiement']['url'] ?? '/utilisateur/notifications'],
                'depots' => ['Une offre de recruteur attend votre accord.', '/admin/offres-emploi?onglet=detecteur'],
                'activite' => ['Nouvelle visite ou nouveau « j’aime ».', '/utilisateur/notifications'],
                'offres' => [($e['offre']['texte'] ?? '') !== '' ? $e['offre']['texte'] : 'De nouvelles offres correspondent à votre profil.', '/utilisateur/offres-emploi'],
                'annonces' => [self::annonce($u->id), '/utilisateur/notifications'],
            ];
            $message = null;
            foreach ($e['ev'] as $t => $n) {
                if ($n > ($d['repere'][$t] ?? $n)) {
                    $message = ['texte' => trim(($message['texte'] ?? '') . ' ' . $textes[$t][0]), 'url' => $message['url'] ?? $textes[$t][1]];
                }
            }
            // Rappel : au plus une fois tous les 3 jours.
            if (! $message && $e['rappels'] && time() - ($d['rappel'] ?? 0) > 259200) {
                $message = ['texte' => $e['rappels'][0], 'url' => '/utilisateur/dashboard'];
                $d['rappel'] = time();
            }
            $d['repere'] = $e['ev'];
            $message ? self::pousser($u->id, $d, $message) : self::ecrire($k, $d);
    }
}
