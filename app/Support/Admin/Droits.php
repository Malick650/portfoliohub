<?php

namespace App\Support\Admin;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Droits des administrateurs (D-108). Un seul endroit décide : super administrateur = users.super_admin ;
 * tous les autres n'ont que les lignes de admin_permissions. Aucune ligne = aucun accès.
 */
class Droits
{
    /** section => [nom, ce qu'elle permet, adresse, groupe, icône]. L'ordre est celui du menu. */
    public const SECTIONS = [
        'dashboard' => ['Tableau de bord', 'Chiffres du site et notifications', '/admin/dashboard', 'Suivi', 'M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2zM9 22V12h6v10'],
        'commande' => ['Centre de commandement', 'Ventes, visiteurs, erreurs, blocage d’adresses', '/admin/commande', 'Suivi', 'M3 12h4l3 8 4-16 3 8h4'],
        'users' => ['Utilisateurs', 'Voir, modifier, bloquer, supprimer des comptes', '/admin/users', 'Gestion', 'M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75'],
        'portfolios' => ['CV et portfolios', 'Voir et désactiver les documents', '/admin/ocean-portfolio', 'Gestion', 'M4 3h16a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V5a2 2 0 012-2M8 21h8M12 17v4'],
        'offres-emploi' => ['Offres d’emploi', 'Ajouter, modifier et contrôler les offres', '/admin/offres-emploi', 'Gestion', 'M4 7h16a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V9a2 2 0 012-2M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16'],
        'api' => ['API', 'Clés de l’IA et de la recherche d’offres', '/admin/api', 'Gestion', 'M21 2l-2 2m-7.6 7.6a5.5 5.5 0 11-7.8 7.8 5.5 5.5 0 017.8-7.8zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4'],
        'payment-history' => ['Historique des paiements', 'Voir tous les paiements reçus', '/admin/payment-history', 'Argent', 'M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zM14 2v6h6M8 13h8M8 17h5'],
        'payment-methods' => ['Moyens de paiement', 'Clés et réglages des passerelles', '/admin/payment-methods', 'Argent', 'M3 4h18a2 2 0 012 2v12a2 2 0 01-2 2H3a2 2 0 01-2-2V6a2 2 0 012-2M1 10h22'],
        'retrait' => ['Retrait', 'Voir les soldes et retirer de l’argent', '/admin/retrait', 'Argent', 'M12 19V5M5 12l7-7 7 7M5 21h14'],
        'subscriptions' => ['Abonnements', 'Formules, prix et limites', '/admin/subscriptions', 'Argent', 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z'],
        'templates' => ['Modèles', 'Modèles de CV et de portfolio', '/admin/templates', 'Contenu', 'M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2M3 9h18M9 21V9'],
        'diffusion' => ['Diffusion', 'Envoyer un message aux utilisateurs', '/admin/diffusion', 'Contenu', 'M3 11l18-8v18L3 13zM7 13v6a2 2 0 004 0v-4'],
        'support' => ['Support', 'Lire et répondre aux messages', '/admin/support', 'Contenu', 'M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z'],
        'settings' => ['Mon compte', 'Changer son propre nom, son thème et son mot de passe', '/admin/settings', 'Contenu', 'M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2M12 11a4 4 0 100-8 4 4 0 000 8'],
    ];

    /** Alertes d'un administrateur (D-152), une par une : code => [nom, explication, section nécessaire, cochée d'office pour un administrateur limité]. */
    public const ALERTES = [
        'support' => ['Messages du support', 'Pastille, son et notification sur son téléphone', 'support', true],
        'support_mail' => ['Messages du support par e-mail', 'Un e-mail quand un utilisateur écrit', 'support', true],
        'paiements' => ['Paiements reçus', 'Pastille, son et notification sur son téléphone', 'payment-history', true],
        'offres' => ['Offres à valider', 'Notification quand un recruteur envoie une offre', 'offres-emploi', true],
        'offres_mail' => ['Offres à valider par e-mail', 'Un e-mail à chaque offre envoyée, même sans être connecté', 'offres-emploi', true],
        'securite' => ['Alertes de sécurité', 'Notification quand le site est attaqué', 'commande', false],
        'securite_mail' => ['Alertes de sécurité par e-mail', 'Un e-mail avec le détail', 'commande', false],
    ];

    private static ?bool $colonne = null;

    /** Super administrateur ? Sans compte, sans rôle ou en cas de doute : non. */
    public static function estSuper(?User $u = null): bool
    {
        $u ??= auth()->user();
        if (! $u instanceof User || ! $u->isAdmin()) {
            return false;
        }

        return self::colonne() ? (int) $u->getAttribute('super_admin') === 1 : ! $u->permissions()->exists();   // ancienne règle, le temps de la mise à jour de la base
    }

    /** @return list<string> */
    public static function de(User $u): array
    {
        return self::estSuper($u) ? array_keys(self::SECTIONS)
            : array_values(array_intersect(array_keys(self::SECTIONS), $u->permissions()->pluck('permission')->all()));
    }

    public static function peut(string $section, ?User $u = null): bool
    {
        $u ??= auth()->user();

        return $u instanceof User && $u->isAdmin() && (self::estSuper($u) || $u->permissions()->where('permission', $section)->exists());
    }

    /** Choix enregistré, ou null si personne n'a encore choisi pour ce compte. @return list<string>|null */
    private static function choix(int $id): ?array
    {
        $v = json_decode((string) DB::table('settings')->where('setting_key', 'admin_alertes_' . $id)->value('setting_value'), true);

        // choix fait avant l'arrivée des alertes d'offres (D-185) : elles sont ajoutées, sinon personne ne saurait qu'une offre attend
        return is_array($v) ? array_values(array_intersect(array_keys(self::ALERTES), in_array('#offres', $v, true) ? $v : array_merge($v, ['offres', 'offres_mail']))) : null;
    }

    /** Alertes reçues par cette personne. Jamais celle d'une section qui lui est fermée, même si elle est cochée. @return list<string> */
    public static function alertes(?User $u): array
    {
        if (! $u instanceof User || ! $u->isAdmin()) {
            return [];
        }
        $super = self::estSuper($u);
        $sections = self::de($u);
        $choix = self::choix((int) $u->id) ?? array_keys($super ? self::ALERTES : array_filter(self::ALERTES, static fn (array $a): bool => $a[3]));

        return array_values(array_filter($choix, static fn (string $a): bool => in_array(self::ALERTES[$a][2], $sections, true)));
    }

    public static function alerte(string $code, ?User $u = null): bool
    {
        return in_array($code, self::alertes($u ?? auth()->user()), true);
    }

    public static function enregistrerAlertes(int $id, mixed $codes): void
    {
        $l = array_values(array_intersect(array_keys(self::ALERTES), array_filter((array) $codes, 'is_string')));
        DB::table('settings')->updateOrInsert(['setting_key' => 'admin_alertes_' . $id], ['setting_value' => json_encode([...$l, '#offres'])]);
    }

    /**
     * Administrateurs actifs qui reçoivent cette alerte. Support par e-mail : le super administrateur qui n'a rien choisi n'est prévenu
     * que si personne d'autre ne s'en occupe. @return \Illuminate\Support\Collection<int, User>
     */
    public static function destinataires(string $code): \Illuminate\Support\Collection
    {
        $tous = User::where('role', User::ROLE_ADMIN)->where('is_active', 1)->where('is_blocked', 0)->whereNotNull('email')->where('email', '!=', '')->get()
            ->filter(static fn (User $u): bool => self::alerte($code, $u))->values();
        if ($code !== 'support_mail') {
            return $tous;
        }
        $charges = $tous->filter(static fn (User $u): bool => ! self::estSuper($u) || self::choix((int) $u->id) !== null)->values();

        return $charges->isNotEmpty() ? $charges : $tous;
    }

    /** Première page ouverte à cette personne, ou null. */
    public static function accueil(User $u): ?string
    {
        $s = self::de($u)[0] ?? null;

        return $s === null ? null : self::SECTIONS[$s][2];
    }

    /** Ne garde que des sections connues : un nom inventé dans le formulaire est ignoré. @return list<string> */
    public static function valides(mixed $demandes): array
    {
        return array_values(array_intersect(array_keys(self::SECTIONS), array_filter((array) $demandes, 'is_string')));
    }

    /** Remplace les droits en une seule fois. La personne cesse d'être super administrateur. */
    public static function enregistrer(int $id, array $sections): void
    {
        DB::transaction(function () use ($id, $sections) {
            if (self::colonne()) {
                DB::table('users')->where('id', $id)->update(['super_admin' => 0]);
            }
            DB::table('admin_permissions')->where('admin_id', $id)->delete();
            foreach (self::valides($sections) as $s) {
                DB::table('admin_permissions')->insert(['admin_id' => $id, 'permission' => $s]);
            }
        });
    }

    /** Identifiants des super administrateurs. @return list<int> */
    public static function supers(): array
    {
        $q = DB::table('users')->where('role', User::ROLE_ADMIN);

        return (self::colonne() ? $q->where('super_admin', 1) : $q->whereNotIn('id', DB::table('admin_permissions')->select('admin_id')))->pluck('id')->map('intval')->all();
    }

    public static function colonne(): bool
    {
        return self::$colonne ?: self::$colonne = Schema::hasColumn('users', 'super_admin');
    }

    public static function oublier(): void
    {
        self::$colonne = null;
    }
}
