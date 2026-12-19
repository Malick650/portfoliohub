<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Sources;

use App\Services\Opportunites\Chercheurs\SitesWebChercheur;
use App\Services\Opportunites\Noyau\Reglages;

/**
 * Une adresse vue dans un résultat → la source qu'elle représente (spécification § 7.9.2), ou null si elle ne doit
 * jamais être récoltée (agrégateur, moteur de recherche, vidéo, magasin d'applications, lien raccourci).
 *  - web : domaine enregistrable (emploi.bj, societe.co.sn), sauf sous-domaine « emploi / job / career / recrutement… »
 *    gardé entier (recrutement.societe.sn), car c'est souvent la vraie page d'offres ;
 *  - Facebook : facebook.com/groups/<id> ou facebook.com/<page>, sans /posts, /permalink, /photos ;
 *  - Telegram : nom de chaîne en minuscules (t.me/s/<nom> et t.me/<nom> sont la même source) ;
 *  - LinkedIn : entreprise de linkedin.com/company/<x> (une offre linkedin.com/jobs/view n'est pas une source) ;
 *  - X, Instagram, TikTok : le compte.
 * Aucune lecture réseau ici : les liens raccourcis ne sont jamais suivis pendant la récolte.
 */
final class Normaliseur
{
    /** Deuxièmes niveaux courants des suffixes nationaux (com.bj, co.sn, gouv.ci, ac.ma…), sans liste externe. */
    private const SECOND_NIVEAU = ['co', 'com', 'gov', 'gouv', 'org', 'net', 'ac', 'edu', 'or', 'ne', 'go', 'info', 'biz', 'mil', 'sch'];

    /** @return array{canal:string, identifiant:string, url:string, type:string}|null */
    public static function source(string $url): ?array
    {
        $url = trim($url);
        if (! preg_match('#^https?://#i', $url)) {
            return null;
        }
        $p = parse_url($url);
        $hote = strtolower((string) ($p['host'] ?? ''));
        $hote = (string) preg_replace('/^(www|m|mobile|amp|fr|en|web)\./', '', $hote);
        if ($hote === '' || filter_var($hote, FILTER_VALIDATE_IP) || ! str_contains($hote, '.')) {
            return null;
        }
        $chemin = trim((string) ($p['path'] ?? ''), '/');
        $seg = $chemin === '' ? [] : explode('/', $chemin);

        if (preg_match('/(^|\.)(facebook\.com|fb\.com)$/', $hote)) {
            if (($seg[0] ?? '') === 'groups' && ($seg[1] ?? '') !== '') {
                $id = strtolower(preg_replace('/[^A-Za-z0-9._-]/', '', $seg[1]) ?? '');

                return $id === '' ? null : ['canal' => 'facebook', 'identifiant' => 'groups/' . $id, 'url' => 'https://www.facebook.com/groups/' . $id, 'type' => 'groupe'];
            }
            $page = strtolower((string) ($seg[0] ?? ''));
            if ($page === '' || in_array($page, ['profile.php', 'permalink.php', 'story.php', 'watch', 'events', 'photo', 'photos', 'share', 'sharer', 'login', 'help', 'hashtag', 'marketplace', 'reel', 'pages', 'people', 'public', 'search'], true)) {
                return null;
            }
            $page = preg_replace('/[^a-z0-9._-]/', '', $page) ?? '';

            return $page === '' ? null : ['canal' => 'facebook', 'identifiant' => $page, 'url' => 'https://www.facebook.com/' . $page, 'type' => 'page'];
        }
        if (in_array($hote, ['t.me', 'telegram.me'], true)) {
            $nom = strtolower((string) (($seg[0] ?? '') === 's' ? ($seg[1] ?? '') : ($seg[0] ?? '')));
            $nom = preg_replace('/[^a-z0-9_]/', '', $nom) ?? '';

            return strlen($nom) < 4 || in_array($nom, ['joinchat', 'share', 'addstickers', 'proxy', 'iv'], true) ? null
                : ['canal' => 'telegram', 'identifiant' => $nom, 'url' => 'https://t.me/s/' . $nom, 'type' => 'chaine'];
        }
        if (preg_match('/(^|\.)linkedin\.com$/', $hote)) {
            if (($seg[0] ?? '') === 'company' && ($seg[1] ?? '') !== '') {
                $id = strtolower(preg_replace('/[^A-Za-z0-9._-]/', '', $seg[1]) ?? '');

                return $id === '' ? null : ['canal' => 'linkedin', 'identifiant' => $id, 'url' => 'https://www.linkedin.com/company/' . $id, 'type' => 'page'];
            }

            return null;
        }
        foreach (['x' => '/(^|\.)(x\.com|twitter\.com)$/', 'instagram' => '/(^|\.)instagram\.com$/', 'tiktok' => '/(^|\.)tiktok\.com$/'] as $canal => $motif) {
            if (preg_match($motif, $hote)) {
                $compte = strtolower(ltrim((string) ($seg[0] ?? ''), '@'));
                $compte = preg_replace('/[^a-z0-9._]/', '', $compte) ?? '';
                if ($compte === '' || in_array($compte, ['search', 'explore', 'hashtag', 'i', 'intent', 'share', 'p', 'reel', 'tag', 'discover', 'home', 'login'], true)) {
                    return null;
                }

                return ['canal' => $canal, 'identifiant' => $compte, 'url' => 'https://' . ($canal === 'x' ? 'x.com' : $canal . '.com') . '/' . ($canal === 'tiktok' ? '@' : '') . $compte, 'type' => 'page'];
            }
        }

        $id = self::domaine($hote);
        if ($id === '' || self::exclu($id) || self::exclu($hote)) {
            return null;
        }

        return ['canal' => 'web', 'identifiant' => $id, 'url' => 'https://' . $id . '/', 'type' => self::estSpecialise($id) ? 'job_board' : 'carriere'];
    }

    /** Domaine enregistrable ; un sous-domaine qui contient un mot d'offre est gardé entier. */
    public static function domaine(string $hote): string
    {
        $hote = strtolower(trim($hote, '.'));
        $hote = (string) preg_replace('/^(www|m|mobile|amp)\./', '', $hote);
        $l = explode('.', $hote);
        $n = count($l);
        if ($n < 2) {
            return '';
        }
        $garde = (strlen($l[$n - 1]) === 2 && in_array($l[$n - 2], self::SECOND_NIVEAU, true) && $n >= 3) ? 3 : 2;
        $base = implode('.', array_slice($l, -$garde));
        if ($n > $garde) {
            $sous = implode('.', array_slice($l, 0, $n - $garde));
            foreach (['emploi', 'job', 'career', 'carriere', 'recrutement', 'recrut', 'talent', 'rh', 'stage', 'bourse'] as $mot) {
                if (preg_match('/(^|[.-])' . $mot . '/', $sous)) {
                    return $sous . '.' . $base;
                }
            }
        }

        return $base;
    }

    /** Agrégateur ou hôte sans offres (moteurs, encyclopédies, vidéos, magasins, liens raccourcis). */
    public static function exclu(string $domaine): bool
    {
        if (SitesWebChercheur::estAgregateur($domaine)) {
            return true;
        }
        foreach ((array) Reglages::get('hotes_exclus', []) as $h) {
            $h = (string) $h;
            if ($h === '') {
                continue;
            }
            if (str_ends_with($h, '.') ? (str_starts_with($domaine, $h) || str_contains($domaine, '.' . $h)) : ($domaine === $h || str_ends_with($domaine, '.' . $h))) {
                return true;
            }
        }

        return false;
    }

    /** Nom qui contient un mot d'offre (emploi, job, recrut, stage, bourse, carrière…). */
    public static function estSpecialise(string $identifiant): bool
    {
        $n = strtolower($identifiant);
        foreach ((array) Reglages::get('mots_offre', []) as $m) {
            if ($m !== '' && str_contains($n, (string) $m)) {
                return true;
            }
        }

        return false;
    }
}
