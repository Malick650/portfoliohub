<?php

namespace App\Support\Ui;

use App\Models\Setting;

/**
 * Carnet des services extérieurs (D-099) : quel compte ouvre quel service, où le gérer, quand le renouveler.
 * Aucun mot de passe ni aucune clé ici : les textes qui y ressemblent sont refusés à l'enregistrement.
 * Une seule ligne de réglages (`services_exterieurs`, JSON), modifiable par le super administrateur.
 */
final class ServicesExterieurs
{
    private const REGLAGE = 'services_exterieurs';

    /** @var array<string,array{nom:string,role:string,console:string}> */
    public const LISTE = [
        'google' => ['nom' => 'Connexion Google', 'role' => 'Le bouton « Continuer avec Google » et la photo du compte', 'console' => 'https://console.cloud.google.com/auth/clients'],
        'facebook' => ['nom' => 'Connexion Facebook', 'role' => 'Le bouton « Continuer avec Facebook »', 'console' => 'https://developers.facebook.com/apps/'],
        'cloudflare' => ['nom' => 'Cloudflare Turnstile', 'role' => 'La case « Je ne suis pas un robot » des pages de connexion', 'console' => 'https://dash.cloudflare.com/?to=/:account/turnstile'],
        'moneroo' => ['nom' => 'Moneroo', 'role' => 'Les paiements des utilisateurs et vos retraits', 'console' => 'https://app.moneroo.io'],
        'pawapay' => ['nom' => 'PawaPay', 'role' => 'Mobile Money, un portefeuille par pays', 'console' => 'https://dashboard.pawapay.io/'],
        'fedapay' => ['nom' => 'FedaPay', 'role' => 'Mobile Money et cartes, relié à Moneroo', 'console' => 'https://live.fedapay.com/'],
        'kkiapay' => ['nom' => 'KKiaPay', 'role' => 'Mobile Money et cartes, relié à Moneroo', 'console' => 'https://app.kkiapay.me/'],
        'paydunya' => ['nom' => 'PayDunya', 'role' => 'Mobile Money, relié à Moneroo', 'console' => 'https://paydunya.com/'],
        'openrouter' => ['nom' => 'OpenRouter', 'role' => 'L’intelligence artificielle : lecture de CV, textes, traductions', 'console' => 'https://openrouter.ai/settings/keys'],
        'serpapi' => ['nom' => 'SerpApi', 'role' => 'La recherche des offres d’emploi', 'console' => 'https://serpapi.com/dashboard'],
        'hebergement' => ['nom' => 'Hébergement (alwaysdata)', 'role' => 'Le serveur, la base de données, les e-mails et la tâche planifiée', 'console' => 'https://admin.alwaysdata.com'],
        'domaine' => ['nom' => 'Nom de domaine (LWS)', 'role' => 'L’adresse du site. S’il expire, le site n’est plus joignable', 'console' => 'https://panel.lws.fr'],
        'searchconsole' => ['nom' => 'Google Search Console', 'role' => 'La présence du site dans Google', 'console' => 'https://search.google.com/search-console'],
        'bing' => ['nom' => 'Bing Webmaster Tools', 'role' => 'La présence du site dans Bing', 'console' => 'https://www.bing.com/webmasters'],
        'courriel' => ['nom' => 'Boîte e-mail du site', 'role' => 'L’adresse qui ouvre les comptes Google et Facebook de l’application', 'console' => 'https://mail.google.com/'],
        'github' => ['nom' => 'GitHub', 'role' => 'Le code du site et son historique', 'console' => 'https://github.com'],
    ];

    /** @return array<string,array{compte:string,lien:string,renouvellement:string,notes:string}> */
    public static function fiches(): array
    {
        $lu = json_decode((string) Setting::value(self::REGLAGE, ''), true);
        $r = [];
        foreach (self::LISTE as $cle => $s) {
            $f = is_array($lu[$cle] ?? null) ? $lu[$cle] : [];
            $r[$cle] = ['compte' => (string) ($f['compte'] ?? ''), 'lien' => (string) ($f['lien'] ?? '') ?: $s['console'],
                'renouvellement' => (string) ($f['renouvellement'] ?? ''), 'notes' => (string) ($f['notes'] ?? '')];
        }

        return $r;
    }

    /** Enregistre une fiche. @return string message d'erreur, vide si tout va bien */
    public static function enregistrer(array $p): string
    {
        $cle = is_string($p['service'] ?? null) ? $p['service'] : '';
        if (! isset(self::LISTE[$cle])) {
            return 'Service inconnu.';
        }
        $t = static fn (string $n, int $max): string => mb_substr(trim(strip_tags(is_string($p[$n] ?? null) ? $p[$n] : '')), 0, $max);
        $f = ['compte' => $t('compte', 190), 'lien' => $t('lien', 300), 'renouvellement' => $t('renouvellement', 10), 'notes' => $t('notes', 1000)];
        foreach ($f as $v) {
            if (self::ressembleAUnSecret($v)) {
                return 'Ce texte ressemble à une clé ou à un mot de passe. Retirez-le : ce carnet garde seulement où se connecter.';
            }
        }
        if ($f['lien'] !== '' && (! str_starts_with($f['lien'], 'https://') || ! filter_var($f['lien'], FILTER_VALIDATE_URL))) {
            return 'Le lien doit commencer par https://';
        }
        if ($f['renouvellement'] !== '') {
            $d = \DateTime::createFromFormat('!Y-m-d', $f['renouvellement']);
            if (! $d || $d->format('Y-m-d') !== $f['renouvellement']) {
                return 'La date de renouvellement n’est pas valide.';
            }
        }
        $tout = array_intersect_key(self::fiches(), self::LISTE);
        $tout[$cle] = $f;
        Setting::put(self::REGLAGE, (string) json_encode($tout, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return '';
    }

    /** Débuts de clés connus, mot de passe annoncé, ou longue suite sans espace mêlant lettres et chiffres (hors adresses web). */
    public static function ressembleAUnSecret(string $v): bool
    {
        if (preg_match('/\b(GOCSPX-|sk-|pvk_|whsec_|gh[pousr]_|github_pat_|AIza)/', $v)
            || preg_match('/\b(mot de passe|mdp|password|secret)\s*[:=]\s*\S/iu', $v)) {
            return true;
        }
        foreach (preg_split('/\s+/u', (string) preg_replace('#https?://\S+#', '', $v)) ?: [] as $mot) {
            if (preg_match('/^[A-Za-z0-9_+\/=-]{28,}$/', $mot) && preg_match('/[A-Za-z]/', $mot) && preg_match('/\d/', $mot)) {
                return true;
            }
        }

        return false;
    }

    /** État vu par le site, sans jamais montrer une clé. @return array{ok:?bool,texte:string} (null = rien à vérifier ici) */
    public static function etat(string $cle): array
    {
        $la = static fn (mixed $v): bool => is_string($v) && trim($v) !== '';
        $r = static fn (bool $ok, string $oui, string $non): array => ['ok' => $ok, 'texte' => $ok ? $oui : $non];
        try {
            return match ($cle) {
                'google', 'facebook' => $r($la(config("portfoliohub.oauth.$cle.client_id")) && $la(config("portfoliohub.oauth.$cle.client_secret")), 'Clé en place', 'Clé manquante'),
                'cloudflare' => $r(\App\Support\VerificationRobot::active(), 'Vérification active', 'Clés à renseigner'),
                'moneroo' => $r($la(config('portfoliohub.moneroo.webhook_secret')), 'Confirmation des paiements en place', 'Confirmation directe des paiements à régler'),
                'openrouter', 'serpapi' => self::etatCles($cle),
                'domaine' => ($d = \App\Support\Seo\Referencement::domaine()) !== '' ? $r(true, $d, '') : $r(false, '', 'Aucun domaine principal choisi'),
                'searchconsole' => $la(Setting::value('verification_google')) ? $r(true, 'Code en place', '') : ['ok' => null, 'texte' => ''],
                'bing' => $la(Setting::value('verification_bing')) ? $r(true, 'Code en place', '') : ['ok' => null, 'texte' => ''],
                default => ['ok' => null, 'texte' => ''],
            };
        } catch (\Throwable) {
            return ['ok' => null, 'texte' => ''];
        }
    }

    /** @return array{ok:bool,texte:string} */
    private static function etatCles(string $cle): array
    {
        $cles = array_filter(\App\Services\ApiKeyStore::list($cle), static fn ($k) => $k['active']);
        if ($cles === []) {
            return trim(\App\Services\ApiKeyStore::envKey($cle)) !== '' ? ['ok' => true, 'texte' => 'Clé en place'] : ['ok' => false, 'texte' => 'Aucune clé active'];
        }

        return array_filter($cles, static fn ($k) => $k['state'] !== 'limit') !== [] ? ['ok' => true, 'texte' => 'Clé en place'] : ['ok' => false, 'texte' => 'Limite atteinte'];
    }

    /** Date à surveiller. @return array{jours:int,texte:string}|null */
    public static function echeance(string $date, ?string $aujourdhui = null): ?array
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($date === '' || ! $d) {
            return null;
        }
        $j = (int) (new \DateTimeImmutable($aujourdhui ?? date('Y-m-d')))->diff($d)->format('%r%a');
        $texte = match (true) {
            $j < 0 => 'Date passée le ' . $d->format('d/m/Y'),
            $j === 0 => 'À renouveler aujourd’hui',
            $j === 1 => 'À renouveler demain',
            $j <= 30 => 'À renouveler dans ' . $j . ' jours',
            default => 'Jusqu’au ' . $d->format('d/m/Y'),
        };

        return ['jours' => $j, 'texte' => $texte];
    }
}
