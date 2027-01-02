<?php

namespace App\Support\Ui;

/**
 * MENU DE L'ESPACE UTILISATEUR — prépare les données du composant « barre latérale / barre du bas ».
 *
 * Pourquoi cette classe existe : les ~15 pages de l'espace utilisateur ne nomment pas leurs variables de la même façon
 * ($user_name ou $fullName, $user_avatar_url ou $avatar, $user_plan_name ou $currentPlan['nom'], $user_initials ou $initials…).
 * Au lieu de recopier ces cas dans chaque page, ils sont tous résolus ICI, une seule fois. Le gabarit
 * (resources/views/user/partials/sidebar.php) ne reçoit que des données propres et ne contient aucune logique métier.
 *
 * Sans accès à la base de données ni au réseau : tout vient des variables déjà préparées par la page (testable seul).
 *
 * Usage (dans une page) :  <?php include resource_path('views/user/partials/sidebar.php'); ?>
 * Pour forcer l'élément actif :  $ph_nav_active = 'cv';   (sinon il est déduit de l'adresse de la page)
 * Pour masquer la barre du bas sur téléphone (éditeur plein écran) :  $ph_nav_hide_mobile = true;
 * Pour afficher le bouton flottant « + » (feuille de création) sur téléphone :  $ph_nav_fab = true;
 */
final class UserNav
{
    /**
     * @param  array<string,mixed>  $vars  variables de la page (get_defined_vars())
     * @return array<string,mixed>
     */
    public static function context(array $vars, ?string $requestPath = null): array
    {
        $cfg = (array) config('ph_nav');
        $base = self::basePath();

        $name = self::firstString($vars, ['user_name', 'fullName', 'fullname']);
        $email = self::firstString($vars, ['user_email', 'email']);
        $initials = self::firstString($vars, ['user_initials', 'initials']);
        if ($initials === '') {
            $initials = self::initialsOf($name);
        }

        $planName = self::firstString($vars, ['user_plan_name', 'user_plan_display']);
        if ($planName === '' && isset($vars['currentPlan']) && is_array($vars['currentPlan'])) {
            $planName = (string) ($vars['currentPlan']['nom'] ?? '');
        }
        if ($planName === '') {
            $planName = \App\Services\Billing\PlanService::nomDefaut();
        }
        // portfolio-editor / social fournissent le nom du plan en MAJUSCULES (« GRATUIT ») : on l'affiche en casse normale.
        if ($planName === mb_strtoupper($planName) && mb_strlen($planName) > 1) {
            $planName = mb_convert_case(mb_strtolower($planName), MB_CASE_TITLE);
        }

        $planId = $vars['user_plan_id'] ?? null;
        $premiumId = $vars['premium_plan_id'] ?? null;
        $premiumName = self::firstString($vars, ['premium_plan_nom']) ?: 'Premium';
        // « Peut encore passer à l'offre supérieure » : même règle que l'ancienne boîte « Passer au Premium »
        // (aucune offre premium connue => on propose quand même ; sinon seulement si l'abonnement actuel n'est pas le premium).
        // Page qui ne donne pas ces numéros : le nom suffit, un abonné Premium ne doit jamais lire « Passer au Premium » (D-096).
        $canUpgrade = ($premiumId === null || $planId === null) ? mb_strtolower($planName) !== mb_strtolower($premiumName) : $planId != $premiumId;

        $unread = min(1, max(0, (int) ($vars['nb_support_unread'] ?? 0))); // une seule discussion côté utilisateur

        $active = (string) ($vars['ph_nav_active'] ?? '');
        if ($active === '') {
            $active = self::detectActive((array) ($cfg['items'] ?? []), $requestPath ?? self::currentPath($base));
        }

        $icons = (array) ($cfg['icons'] ?? []);
        $items = [];
        foreach ((array) ($cfg['items'] ?? []) as $key => $it) {
            $items[$key] = [
                'key' => $key,
                'label' => (string) $it['label'],
                'barLabel' => (string) ($it['barLabel'] ?? $it['label']),
                'href' => ! empty($it['href']) ? $base.$it['href'] : null,
                'icon' => (string) ($it['icon'] ?? ''),   // NOM de l'icône ; le gabarit va chercher son dessin dans « icons »
                'group' => (string) ($it['group'] ?? ''),
                'bar' => (int) ($it['bar'] ?? 0),   // rang dans la barre du bas (0 = feuille « Menu »)
                'soon' => ! empty($it['soon']),
                'badge' => $it['badge'] ?? null,
                'active' => $key === $active,
                'outils' => ! empty($it['outils']),   // ordinateur : dans « Mes outils » (barre du haut), plus dans la barre latérale
                'desc' => (string) ($it['desc'] ?? ''),
            ];
        }

        $groups = [];
        foreach ((array) ($cfg['groups'] ?? []) as $gKey => $gLabel) {
            $groups[$gKey] = ['label' => (string) $gLabel, 'items' => array_values(array_filter($items, fn ($i) => $i['group'] === $gKey))];
        }

        $bar = array_values(array_filter($items, fn ($i) => $i['bar'] > 0));
        usort($bar, fn ($a, $b) => $a['bar'] <=> $b['bar']);
        $sheet = array_values(array_filter($items, fn ($i) => $i['bar'] === 0));

        $create = [];
        foreach ((array) ($cfg['create'] ?? []) as $c) {
            $create[] = [
                'label' => (string) $c['label'],
                'href' => ! empty($c['href']) ? $base.$c['href'] : null,
                'icon' => (string) ($c['icon'] ?? ''),
                'soon' => ! empty($c['soon']),
            ];
        }

        return [
            'base' => $base,
            'guest' => \App\Support\Visiteur::enabled() && \App\Support\Visiteur::is(function_exists('auth') ? auth()->user() : null),   // compte visiteur (D-040)
            'appName' => self::firstString($vars, ['dynamicAppName']) ?: (defined('APP_NAME') ? (string) APP_NAME : 'PortfolioHub'),
            'active' => $active,
            'user' => ['name' => $name, 'email' => $email, 'initials' => $initials, 'avatar' => self::avatarUrl(self::firstString($vars, ['user_avatar_url', 'avatar']), $base)],
            'plan' => ['name' => $planName, 'canUpgrade' => $canUpgrade, 'premiumName' => $premiumName],
            'supportUnread' => $unread,
            'groups' => $groups,
            'outils' => array_values(array_filter($items, fn ($i) => $i['outils'])),
            'espace' => array_values(array_filter($items, fn ($i) => $i['group'] === 'workspace')),
            'aide' => array_values(array_filter(array_map(fn ($a) => ['label' => (string) $a['label'], 'desc' => (string) ($a['desc'] ?? ''), 'icon' => (string) ($a['icon'] ?? 'help'),
                'externe' => ! empty($a['externe']), 'href' => empty($a['href']) ? '' : (! empty($a['externe']) ? (preg_match('#^https://#', (string) $a['href']) ? (string) $a['href'] : '') : $base.$a['href'])], (array) ($cfg['aide'] ?? [])), fn ($a) => $a['href'] !== '')),
            'bar' => $bar,
            'sheet' => $sheet,
            'sheetActive' => (bool) array_filter($sheet, fn ($i) => $i['active']),
            'hideMobile' => ! empty($vars['ph_nav_hide_mobile']),
            'fab' => ! empty($vars['ph_nav_fab']) && $create !== [],
            'create' => $create,
            'icons' => $icons,
        ];
    }

    /**
     * Élément actif = celui dont le préfixe d'adresse le plus LONG correspond (ex. /utilisateur/payer_cv/x => cv, pas portfolios).
     *
     * @param  array<string,array<string,mixed>>  $items
     */
    public static function detectActive(array $items, string $path): string
    {
        $path = '/'.trim($path, '/').'/';
        $best = '';
        $bestLen = 0;
        foreach ($items as $key => $it) {
            foreach ((array) ($it['match'] ?? []) as $prefix) {
                $p = rtrim((string) $prefix, '/').'/';
                if (str_starts_with($path, $p) && strlen($p) > $bestLen) {
                    $best = (string) $key;
                    $bestLen = strlen($p);
                }
            }
        }

        return $best;
    }

    /** Chemin de la requête courante sans le préfixe d'installation (BASE_PATH) ni la requête (?a=b). */
    public static function currentPath(string $base): string
    {
        $uri = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }

        return $uri === '' ? '/' : $uri;
    }

    /** Adresse d'avatar utilisable telle quelle : URL absolue conservée, chemin relatif rattaché à BASE_PATH. */
    public static function avatarUrl(string $raw, string $base): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }
        if (preg_match('#^(https?:)?//#i', $raw) || str_starts_with($raw, 'data:image/')) {
            return $raw;
        }

        // Chemin commençant par « / » : déjà complet si le dossier d'installation y figure (l'ancien site l'enregistrait avec BASE_PATH) ;
        // sinon on le rattache à BASE_PATH. Évite le doublon « /site/site/uploads/… » qui cassait l'avatar.
        if (str_starts_with($raw, '/')) {
            return $base !== '' && ! str_starts_with($raw, $base.'/') ? $base.$raw : $raw;
        }

        return $base.'/'.$raw;
    }

    public static function initialsOf(string $name): string
    {
        $out = '';
        foreach (preg_split('/\s+/u', trim($name)) ?: [] as $part) {
            if ($part !== '') {
                $out .= mb_strtoupper(mb_substr($part, 0, 1));
            }
        }

        return mb_substr($out, 0, 2) ?: 'U';
    }

    private static function basePath(): string
    {
        return rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/');
    }

    /** Première variable non vide parmi plusieurs noms possibles, convertie en texte. */
    private static function firstString(array $vars, array $names): string
    {
        foreach ($names as $n) {
            if (isset($vars[$n]) && is_scalar($vars[$n]) && trim((string) $vars[$n]) !== '') {
                return trim((string) $vars[$n]);
            }
        }

        return '';
    }
}
