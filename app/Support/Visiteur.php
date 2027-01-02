<?php

namespace App\Support;

use App\Models\Abonnement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * COMPTES VISITEURS (D-040, 13/12/2026)
 * ─────────────────────────────────────
 * On peut créer un CV, un portfolio ou une lettre, et consulter les offres, SANS s'inscrire. Au premier passage sur l'une de ces pages,
 * un compte temporaire est créé et ouvert en silence (users.is_guest = 1, aucun e-mail réel, aucun mot de passe) : les éditeurs
 * enregistrent comme d'habitude, rien n'est perdu en quittant la page.
 *
 *   • Ce qui demande un vrai compte (enregistrer pour de bon, télécharger, publier, partager, IA, paiement, paramètres…) : voir
 *     ALLOWED ci-dessous ; tout le reste répond « créez votre compte » (App\Http\Middleware\VisitorLimits + public/js/ph-guest.js).
 *   • Inscription depuis un compte visiteur : le compte visiteur DEVIENT le compte réel (upgrade) — tout le travail est déjà là.
 *   • Connexion à un compte existant : le travail du visiteur (CV, portfolios, lettres, offres sauvegardées) lui est transféré (adopt),
 *     puis le compte visiteur est supprimé.
 *   • Comptes visiteurs inactifs depuis PURGE_DAYS jours : supprimés avec leur contenu (purge), par petits lots.
 */
final class Visiteur
{
    /** Jours d'inactivité après lesquels un compte visiteur et son contenu sont supprimés. */
    public const PURGE_DAYS = 30;

    /** Comptes visiteurs qu'une même adresse IP peut ouvrir par heure (protection contre les robots). */
    public const PER_IP_HOUR = 20;

    /** Pages qui ouvrent un compte visiteur quand on y arrive sans être connecté. */
    public const ENTRY = '#^utilisateur/(cv|portfolios|lettres|offres-emploi)$#';

    /**
     * Ce qu'un visiteur peut faire (chemins sans « / » initial). Tout le reste demande un vrai compte.
     * Pages : listes et éditeurs, aperçus. API : enregistrement automatique, aperçus en direct, recherche d'offres.
     */
    public const ALLOWED = [
        // pages
        '#^utilisateur/cv$#', '#^utilisateur/cv/\d+/(edit|preview)$#', '#^utilisateur/cv/preview-template/[^/]+$#',
        '#^utilisateur/portfolios$#', '#^utilisateur/portfolios/\d+/edit$#',
        '#^utilisateur/lettres$#', '#^utilisateur/lettres/\d+/(edit|preview)$#', '#^utilisateur/lettres/modele/[a-z]+$#',
        '#^utilisateur/offres-emploi$#', '#^utilisateur/social$#',   // regarder seulement : aimer demande un compte (D-121)
        '#^template/[^/]+/(preview/\d+|live)$#',
        // API : CV
        '#^api/utilisateur/cv/(save|preview|rename|delete|duplicate)$#',
        // API : portfolio
        '#^api/utilisateur/portfolio/(save|check-slug|upload-media)$#',
        // API : lettres
        '#^api/utilisateur/lettres/(create|preview|photo|offres)$#', '#^api/utilisateur/lettres/offres/\d+$#', '#^api/utilisateur/lettres/cv/\d+$#',
        '#^api/utilisateur/lettres/\d+/(save|rename|duplicate|delete)$#',
        // API : offres. Recherche et détail dans la base seulement : un visiteur ne déclenche aucune chasse (détecteur, R1, correction 8) ;
        // « collecte » (chasses) et « recommandées » demandent un compte.
        // « alerte » : accord donné à l'avis de vigilance ; refusé, l'avis et la fenêtre « compte » reviennent sans fin.
        '#^api/utilisateur/offres/(recherche|detail/\d+)$#', '#^api/utilisateur/offres/alerte$#', '#^api/offres-emploi/live$#',
        // rafraîchissement en direct, compteurs (réponses vides pour un visiteur)
        '#^api/utilisateur/live/summary$#', '#^api/utilisateur/notifications/count$#', '#^api/ai/extract/progress$#',
    ];

    public static function enabled(): bool
    {
        static $ok = null;

        return $ok ??= Schema::hasTable('users') && Schema::hasColumn('users', 'is_guest');
    }

    public static function is(?User $u): bool
    {
        return $u !== null && (int) ($u->is_guest ?? 0) === 1;
    }

    public static function allowed(string $path): bool
    {
        $path = trim($path, '/');
        foreach (self::ALLOWED as $re) {
            if (preg_match($re, $path)) {
                return true;
            }
        }

        return false;
    }

    /** Navigateur ordinaire (pas un robot d'indexation, un aperçu de lien ou un outil en ligne de commande). */
    public static function looksHuman(Request $r): bool
    {
        $ua = (string) $r->userAgent();

        return $ua !== '' && preg_match('#Mozilla/|Opera#', $ua) === 1
            && ! preg_match('#bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|headless|lighthouse|curl|wget|python|httpclient|java/|go-http#i', $ua);
    }

    /** Ouvre un compte visiteur et le connecte (session + « se souvenir de moi » : le travail reste sur cet appareil). */
    public static function start(Request $r): User
    {
        $tag = Str::lower(Str::random(20));
        $u = new User([
            'fullname' => 'Visiteur',
            'email' => 'visiteur-' . $tag . '@visiteur.invalid',   // domaine réservé (.invalid) : jamais une vraie adresse
            'username' => 'visiteur_' . substr($tag, 0, 12),
            'auth_method' => 'form',
            'plan' => Abonnement::orderBy('prix')->value('id') ?? 0,
        ]);
        $u->role = User::ROLE_USER;
        $u->is_active = true;
        $u->is_blocked = false;
        $u->forceFill(['is_guest' => 1]);
        $u->save();
        \App\Services\Payment\IntegritePaiements::scellerFormule((int) $u->id);

        Auth::login($u, true);
        $r->session()->regenerate();

        return $u;
    }

    /** Adresse à écrire dans un document : celle d'un essai sans compte n'est pas une vraie adresse, elle n'apparaît jamais (D-133). */
    public static function emailPublic(?string $email): string
    {
        $email = trim((string) $email);

        return str_ends_with(strtolower($email), '@visiteur.invalid') ? '' : $email;
    }

    /**
     * Inscription depuis un compte visiteur : le compte visiteur devient le vrai compte (identifiant inchangé, tout le travail reste).
     *
     * @param  array{fullname:string,email:string,username:string,password_hash:string}  $data
     */
    public static function upgrade(User $guest, array $data): User
    {
        $guest->fill(['fullname' => $data['fullname'], 'email' => $data['email'], 'username' => $data['username'], 'email_verified_at' => now()]);
        $guest->setRawAttributes(array_merge($guest->getAttributes(), ['password' => $data['password_hash']]));
        $guest->forceFill(['is_guest' => 0]);
        $guest->save();

        return $guest;
    }

    /** Connexion à un compte existant : le travail du visiteur passe sur ce compte, puis le compte visiteur est supprimé. */
    public static function adopt(?User $guest, User $real): int
    {
        if (! self::is($guest) || (int) $guest->id === (int) $real->id) {
            return 0;
        }
        $from = (int) $guest->id;
        $to = (int) $real->id;
        $moved = 0;
        try {
            DB::transaction(function () use ($from, $to, &$moved) {
                foreach (['cv', 'portfolios', 'lettres'] as $t) {
                    if (Schema::hasTable($t)) {
                        $moved += DB::table($t)->where('user_id', $from)->update(['user_id' => $to]);
                    }
                }
                // offres sauvegardées : on garde celles que le compte n'a pas déjà
                if (Schema::hasTable('job_user_actions')) {
                    $has = DB::table('job_user_actions')->where('user_id', $to)->pluck('offer_id')->all();
                    DB::table('job_user_actions')->where('user_id', $from)->whereIn('offer_id', $has ?: [0])->delete();
                    $moved += DB::table('job_user_actions')->where('user_id', $from)->update(['user_id' => $to]);
                }
                DB::table('users')->where('id', $from)->where('is_guest', 1)->delete();
            });
        } catch (\Throwable $e) {
            Log::error('Rattachement du travail du visiteur ' . $from . ' au compte ' . $to . ' impossible : ' . $e->getMessage());
        }

        return $moved;
    }

    /**
     * Supprime les comptes visiteurs inactifs depuis PURGE_DAYS jours, avec leurs CV, portfolios, lettres et offres sauvegardées
     * (les fichiers téléversés restent sur le disque : public/uploads n'est jamais vidé automatiquement).
     */
    public static function purge(int $limit = 50): int
    {
        if (! self::enabled()) {
            return 0;
        }
        $ids = DB::table('users')->where('is_guest', 1)->where('updated_at', '<', now()->subDays(self::PURGE_DAYS))->limit($limit)->pluck('id')->all();
        foreach ($ids as $id) {
            try {
                DB::transaction(function () use ($id) {
                    if (Schema::hasTable('portfolios') && Schema::hasTable('portfolio_medias') && Schema::hasColumn('portfolio_medias', 'portfolio_id')) {
                        DB::table('portfolio_medias')->whereIn('portfolio_id', DB::table('portfolios')->where('user_id', $id)->pluck('id')->all() ?: [0])->delete();
                    }
                    foreach (['cv', 'portfolios', 'lettres', 'job_user_actions', 'portfolio_notifications'] as $t) {
                        if (Schema::hasTable($t)) {
                            DB::table($t)->where('user_id', $id)->delete();
                        }
                    }
                    if (Schema::hasTable('sessions')) {
                        DB::table('sessions')->where('user_id', $id)->delete();
                    }
                    DB::table('users')->where('id', $id)->where('is_guest', 1)->delete();
                });
            } catch (\Throwable $e) {
                Log::warning('Purge du compte visiteur ' . $id . ' impossible : ' . $e->getMessage());
            }
        }

        return count($ids);
    }

    /** Adresse de retour après inscription / connexion : seulement un chemin du site (jamais une autre adresse). */
    public static function safeNext(?string $next): ?string
    {
        $next = (string) $next;

        return preg_match('#^/(?!/)[A-Za-z0-9/_\-?=&%.\#]*$#', $next) ? $next : null;
    }
}
