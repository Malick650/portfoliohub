<?php

declare(strict_types=1);

namespace App\Services\Portfolio;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Page Statistiques de l'utilisateur (D-096) : visites de SES portfolios et CV, provenance, pays et conseils. Toujours filtré par propriétaire. */
final class Statistiques
{
    public const PERIODES = [7 => '7 jours', 30 => '30 jours', 90 => '3 mois', 365 => '1 an'];

    /** @return array<string,mixed> */
    public static function lire(int $userId, int $jours = 30, string $doc = ''): array
    {
        $jours = isset(self::PERIODES[$jours]) ? $jours : 30;
        $docs = self::documents($userId);
        $choisi = null;
        foreach ($docs as $d) {
            if ($d['cle'] === $doc) {
                $choisi = $d;
            }
        }
        $vus = $choisi ? [$choisi] : $docs;
        $debut = \App\Support\Heure::date('Y-m-d', strtotime('-' . ($jours - 1) . ' days'));
        $avant = \App\Support\Heure::date('Y-m-d', strtotime('-' . (2 * $jours - 1) . ' days'));

        $parJour = $parDoc = $origines = $pays = $appareils = $navigateurs = [];
        $total = $precedent = 0;
        $recentes = [];
        foreach (['p' => ['portfolio_visites', 'portfolio_id'], 'c' => ['cv_visites', 'cv_id']] as $type => [$table, $col]) {
            $ids = array_values(array_map(fn ($d) => $d['id'], array_filter($vus, fn ($d) => $d['type'] === $type)));
            if ($ids === [] || ! Schema::hasTable($table)) {
                continue;
            }
            $base = fn () => DB::table($table)->whereIn($col, $ids);
            foreach ($base()->where('visite_date', '>=', $avant)->selectRaw("visite_date j, $col d, COUNT(*) n")->groupBy('visite_date', $col)->get() as $l) {
                $j = substr((string) $l->j, 0, 10);
                if ($j < $debut) {
                    $precedent += (int) $l->n;

                    continue;
                }
                $total += (int) $l->n;
                $parJour[$j] = ($parJour[$j] ?? 0) + (int) $l->n;
                $parDoc[$type . $l->d] = ($parDoc[$type . $l->d] ?? 0) + (int) $l->n;
            }
            foreach ($base()->where('visite_date', '>=', $debut)->selectRaw('traffic_source s, referer r, COUNT(*) n')->groupBy('traffic_source', 'referer')->get() as $l) {
                self::plus($origines, self::origine((string) $l->r, (string) $l->s), (int) $l->n);
            }
            foreach ($base()->where('visite_date', '>=', $debut)->selectRaw('pays_nom p, device_type a, navigateur v, COUNT(*) n')->groupBy('pays_nom', 'device_type', 'navigateur')->get() as $l) {
                self::plus($pays, trim((string) $l->p) !== '' ? (string) $l->p : 'Pays inconnu', (int) $l->n);
                self::plus($appareils, ['mobile' => 'Téléphone', 'desktop' => 'Ordinateur', 'tablet' => 'Tablette'][(string) $l->a] ?? 'Autre', (int) $l->n);
                self::plus($navigateurs, trim((string) $l->v) !== '' ? (string) $l->v : 'Autre', (int) $l->n);
            }
            foreach ($base()->orderByDesc('id')->limit(12)->get([$col . ' as d', 'ville', 'pays_nom', 'device_type', 'referer', 'traffic_source', 'visited_at']) as $l) {
                $recentes[] = ['doc' => $docs[$type . $l->d]['nom'] ?? '', 'lieu' => implode(', ', array_filter([trim((string) $l->ville), trim((string) $l->pays_nom)])) ?: 'Lieu inconnu',
                    'appareil' => ['mobile' => 'Téléphone', 'desktop' => 'Ordinateur', 'tablet' => 'Tablette'][(string) $l->device_type] ?? '',
                    'origine' => self::origine((string) $l->referer, (string) $l->traffic_source), 'quand' => $l->visited_at ? (int) strtotime((string) $l->visited_at) : 0];
            }
        }
        usort($recentes, fn ($a, $b) => $b['quand'] <=> $a['quand']);
        arsort($origines);
        arsort($pays);
        arsort($appareils);
        arsort($navigateurs);
        if (isset($pays['Pays inconnu'])) {   // jamais en tête : ce n'est pas une information
            $x = $pays['Pays inconnu'];
            unset($pays['Pays inconnu']);
            $pays['Pays inconnu'] = $x;
        }

        $liste = array_values(array_map(fn ($d) => ['visites' => $parDoc[$d['cle']] ?? 0] + $d, $docs));
        usort($liste, fn ($a, $b) => [$b['visites'], $b['id']] <=> [$a['visites'], $a['id']]);

        return ['jours' => $jours, 'periode' => self::PERIODES[$jours], 'doc' => $choisi['cle'] ?? '', 'total' => $total, 'avant' => $precedent,
            'serie' => self::serie($parJour, $debut, $jours), 'docs' => array_map(fn ($d) => array_diff_key($d, ['contacts' => 1, 'user' => 1]), $liste),
            'origines' => self::cinq($origines), 'pays' => self::cinq($pays), 'appareils' => self::cinq($appareils), 'navigateurs' => self::cinq($navigateurs),
            'recentes' => array_slice($recentes, 0, 12), 'conseils' => self::conseils($liste, $origines, $appareils, $total, $precedent, $userId), 'lu' => time()];
    }

    /** @return array<string,array<string,mixed>> */
    private static function documents(int $userId): array
    {
        $out = [];
        $aime = Schema::hasTable('portfolio_likes');
        foreach (DB::table('portfolios')->where('user_id', $userId)->orderByDesc('id')->limit(200)->get() as $p) {
            $nom = trim((string) ($p->doc_name ?? '')) ?: (trim((string) $p->titre) ?: trim($p->prenom . ' ' . $p->nom));
            $out['p' . $p->id] = ['cle' => 'p' . $p->id, 'type' => 'p', 'id' => (int) $p->id, 'nom' => $nom !== '' ? $nom : 'Portfolio', 'public' => (int) $p->est_publie === 1 && (int) ($p->desactive_admin ?? 0) === 0,
                'aime' => 0, 'telecharge' => false, 'lien' => '/portfolio/' . $p->slug, 'modifier' => '/utilisateur/portfolios/' . $p->id . '/edit', 'contacts' => trim($p->whatsapp . $p->telephone . $p->email) !== '', 'whatsapp' => trim((string) $p->whatsapp) !== ''];
        }
        if ($aime && $out !== []) {
            foreach (DB::table('portfolio_likes')->whereIn('portfolio_id', array_column($out, 'id'))->selectRaw('portfolio_id d, COUNT(*) n')->groupBy('portfolio_id')->get() as $l) {
                $out['p' . $l->d]['aime'] = (int) $l->n;
            }
        }
        foreach (DB::table('cv')->where('user_id', $userId)->orderByDesc('id')->limit(200)->get() as $c) {
            $nom = trim((string) ($c->doc_name ?? '')) ?: (trim((string) $c->titre_poste) ?: trim($c->prenom . ' ' . $c->nom));
            $out['c' . $c->id] = ['cle' => 'c' . $c->id, 'type' => 'c', 'id' => (int) $c->id, 'nom' => $nom !== '' ? $nom : 'CV', 'public' => (int) $c->est_publie === 1 && (int) ($c->desactive_admin ?? 0) === 0,
                'aime' => 0, 'telecharge' => ! empty($c->telecharge_le), 'lien' => '/cv/' . $c->slug, 'modifier' => '/utilisateur/cv/' . $c->id . '/edit', 'contacts' => true, 'whatsapp' => true];
        }

        return $out;
    }

    /** Nom clair de la provenance : « WhatsApp », « Google », ou « Lien direct ». */
    public static function origine(string $referer, string $source = ''): string
    {
        $h = strtolower((string) parse_url($referer, PHP_URL_HOST));
        if ($h === '' && str_starts_with($referer, 'android-app://')) {
            $h = strtolower(substr($referer, 14));
        }
        foreach (['whatsapp' => 'WhatsApp', 'wa.me' => 'WhatsApp', 'facebook' => 'Facebook', 'fb.' => 'Facebook', 'messenger' => 'Messenger', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'lnkd' => 'LinkedIn',
            'tiktok' => 'TikTok', 'telegram' => 'Telegram', 't.me' => 'Telegram', 'youtube' => 'YouTube', 'twitter' => 'X', 't.co' => 'X', 'x.com' => 'X', 'google.' => 'Google', 'googlequicksearchbox' => 'Google', 'bing.' => 'Bing',
            'duckduckgo' => 'DuckDuckGo', 'yahoo' => 'Yahoo', 'chatgpt' => 'ChatGPT', 'openai' => 'ChatGPT', 'perplexity' => 'Perplexity', 'claude.ai' => 'Claude', 'gemini' => 'Gemini', 'mail.' => 'E-mail'] as $m => $nom) {
            if (str_contains($h, $m) && ! (in_array($m, ['t.co', 't.me', 'x.com', 'wa.me'], true) && $h !== $m && $h !== 'www.' . $m)) {
                return $nom;
            }
        }
        if ($h === '') {
            return $source === 'social' ? 'Réseaux sociaux' : 'Lien direct';
        }
        $ici = strtolower((string) parse_url(url('/'), PHP_URL_HOST));

        return $h === $ici || str_ends_with($h, 'alwaysdata.net') ? 'Ce site' : (string) preg_replace('/^www\./', '', $h);
    }

    private static function plus(array &$t, string $k, int $n): void
    {
        $t[$k] = ($t[$k] ?? 0) + $n;
    }

    /** @return list<array{nom:string,n:int}> */
    private static function cinq(array $t): array
    {
        $out = [];
        foreach (array_slice($t, 0, 5, true) as $k => $n) {
            $out[] = ['nom' => (string) $k, 'n' => $n];
        }
        if (($reste = array_sum(array_slice($t, 5, null, true))) > 0) {
            $out[] = ['nom' => 'Autres', 'n' => $reste];
        }

        return $out;
    }

    /** Un point par jour, par semaine au-delà de 60 jours, par mois au-delà de 200. @return list<array{du:string,au:string,n:int}> */
    private static function serie(array $parJour, string $debut, int $jours): array
    {
        $pas = $jours > 200 ? 30 : ($jours > 60 ? 7 : 1);
        $fin = \App\Support\Heure::date('Y-m-d');
        $out = [];
        for ($d = $debut; $d <= $fin; $d = date('Y-m-d', strtotime($d . ' +' . $pas . ' days'))) {
            $au = min($fin, date('Y-m-d', strtotime($d . ' +' . ($pas - 1) . ' days')));
            $n = 0;
            for ($j = $d; $j <= $au; $j = date('Y-m-d', strtotime($j . ' +1 day'))) {
                $n += $parJour[$j] ?? 0;
            }
            $out[] = ['du' => $d, 'au' => $au, 'n' => $n];
        }

        return $out;
    }

    /** Trois conseils au plus, tirés seulement de faits lus dans la base. @return list<array{titre:string,texte:string,action:string,lien:string,partage:string}> */
    private static function conseils(array $docs, array $origines, array $appareils, int $total, int $avant, int $userId): array
    {
        $c = [];
        $dire = function (string $titre, string $texte, string $action, string $lien = '', string $partage = '') use (&$c): void {
            $c[] = compact('titre', 'texte', 'action', 'lien', 'partage');
        };
        $publics = array_values(array_filter($docs, fn ($d) => $d['public']));
        if ($docs === []) {
            return [];
        }
        if ($publics === []) {
            $dire('Aucun document n\'est en ligne', 'Tant qu\'il est privé, personne ne peut le voir.', 'Publier', $docs[0]['modifier']);

            return $c;
        }
        foreach ($publics as $d) {
            if ($d['type'] === 'p' && ! $d['whatsapp']) {
                $dire('« ' . $d['nom'] . ' » n\'a pas de numéro WhatsApp', $d['visites'] > 0 ? self::n($d['visites'], 'visite') . ' sur la période : sans numéro, on ne peut pas vous écrire tout de suite.' : 'Avec un numéro, un recruteur ou un client vous écrit en un appui.', 'Ajouter', $d['modifier']);
                break;
            }
        }
        $reseaux = array_diff_key($origines, ['Lien direct' => 1, 'Ce site' => 1, 'Réseaux sociaux' => 1]);
        $oublie = null;
        foreach ($publics as $d) {
            if ($d['visites'] === 0) {
                $oublie = $d;
                break;
            }
        }
        if ($reseaux !== [] && $total >= 5) {
            $r = (string) array_key_first($reseaux);
            $cible = $oublie ?? $publics[0];
            $dire($r . ' vous amène le plus de monde', self::n((int) $reseaux[$r], 'visite') . '. Partagez-y aussi « ' . $cible['nom'] . ' ».', 'Partager', '', $cible['lien']);
        } elseif ($oublie !== null) {
            $dire('« ' . $oublie['nom'] . ' » n\'a reçu aucune visite', 'Envoyez le lien sur WhatsApp, ou mettez-le dans votre signature d\'e-mail.', 'Partager', '', $oublie['lien']);
        }
        if (count($c) < 3 && $total >= 20 && ($appareils['Téléphone'] ?? 0) / $total >= .6) {
            $dire('On vous lit surtout sur téléphone', round(100 * $appareils['Téléphone'] / $total) . ' % des visites. Vérifiez que votre page est belle sur petit écran.', 'Voir ma page', $publics[0]['lien']);
        }
        if (count($c) < 3 && $avant >= 10 && $total < $avant * .7) {
            $dire('Moins de visites qu\'avant', 'Ajoutez une réalisation récente, puis partagez de nouveau votre lien.', 'Mettre à jour', $publics[0]['modifier']);
        }

        return array_slice($c, 0, 3);
    }

    private static function n(int $n, string $mot): string
    {
        return number_format($n, 0, ',', "\u{00A0}") . ' ' . $mot . ($n > 1 ? 's' : '');
    }
}
