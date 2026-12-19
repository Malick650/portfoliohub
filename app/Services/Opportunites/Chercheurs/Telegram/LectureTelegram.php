<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs\Telegram;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\LecteurWeb;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Noyau\Texte;

/**
 * Lecture gratuite d'une chaîne Telegram publique (§ 7.3) : la page https://t.me/s/<nom> que Telegram publie pour tous,
 * lue par LecteurWeb (robots.txt respecté, aucune connexion, R5). Chaque bloc .tgme_widget_message donne
 * le texte (.tgme_widget_message_text), la date (time[datetime]) et le lien du message (a.tgme_widget_message_date).
 * Seuls les messages des 14 derniers jours (30 au palier 3 et plus) sont gardés.
 */
final class LectureTelegram
{
    public const MAX_MESSAGES = 20;

    public static function url(string $nom): string
    {
        return 'https://t.me/s/' . rawurlencode($nom);
    }

    /**
     * @return array{resultats:list<ResultatBrut>, liens:list<string>, bloque:bool}|null  null si la page ne répond pas
     */
    public static function lire(string $nom, Contexte $c): ?array
    {
        if (! preg_match('/^[a-z0-9_]{4,64}$/i', $nom)) {
            return null;
        }
        $page = LecteurWeb::lire(self::url($nom));
        if ($page !== null && in_array($page['code'], [401, 403, 429], true)) {
            return ['resultats' => [], 'liens' => [], 'bloque' => true];
        }
        if ($page === null || $page['code'] !== 200) {
            return null;
        }
        $jours = $c->palier >= 3 ? 30 : 14;
        $out = [];
        $liens = [];
        foreach (self::messages((string) $page['corps'], $nom) as $m) {
            if ($m['date'] !== null && strtotime($m['date']) < strtotime('-' . $jours . ' days')) {
                continue;
            }
            $liens = array_merge($liens, $m['liens']);
            if (mb_strlen($m['texte']) < 40) {
                continue;
            }
            $out[] = new ResultatBrut('telegram', 'telegram', self::titre($m['texte']), $m['texte'], $m['url'],
                ['date' => $m['date'] ?? ''], null, 't.me/' . strtolower($nom));
        }

        return ['resultats' => array_slice(array_reverse($out), 0, self::MAX_MESSAGES), 'liens' => array_values(array_unique($liens)), 'bloque' => false];
    }

    /**
     * Messages d'une page t.me/s/<nom>, dans l'ordre de la page (du plus ancien au plus récent).
     *
     * @return list<array{texte:string, date:?string, url:string, liens:list<string>}>
     */
    public static function messages(string $html, string $nom): array
    {
        if ($html === '' || ! str_contains($html, 'tgme_widget_message')) {
            return [];
        }
        $dom = new \DOMDocument();
        $avant = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($avant);
        $xp = new \DOMXPath($dom);
        $classe = fn (string $c) => "contains(concat(' ', normalize-space(@class), ' '), ' " . $c . " ')";
        $out = [];
        foreach ($xp->query('//div[' . $classe('tgme_widget_message') . ']') ?: [] as $bloc) {
            $txt = $xp->query('.//div[' . $classe('tgme_widget_message_text') . ']', $bloc)->item(0);
            if (! $txt) {
                continue;
            }
            $liens = [];
            foreach ($xp->query('.//a[@href]', $txt) ?: [] as $a) {
                $h = Texte::urlPropre((string) $a->getAttribute('href'));
                if ($h !== '') {
                    $liens[] = $h;
                }
            }
            foreach ($xp->query('.//br', $txt) ?: [] as $br) {
                $br->parentNode->replaceChild($dom->createTextNode("\n"), $br);
            }
            $texte = trim((string) preg_replace(["/[ \t]+/u", "/\n{3,}/u"], [' ', "\n\n"], html_entity_decode($txt->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            $time = $xp->query('.//time[@datetime]', $bloc)->item(0);
            $ts = $time ? strtotime((string) $time->getAttribute('datetime')) : false;
            $lien = $xp->query('.//a[' . $classe('tgme_widget_message_date') . ']', $bloc)->item(0);
            $url = $lien ? Texte::urlPropre((string) $lien->getAttribute('href')) : '';
            if ($url === '' || ! preg_match('#^https://t\.me/' . preg_quote($nom, '#') . '/\d+$#i', $url)) {
                $post = (string) ($bloc instanceof \DOMElement ? $bloc->getAttribute('data-post') : '');
                $url = preg_match('#^[a-z0-9_]{4,64}/\d+$#i', $post) ? 'https://t.me/' . $post : '';
            }
            if ($url === '' || $texte === '') {
                continue;
            }
            $out[] = ['texte' => mb_substr($texte, 0, 6000), 'date' => $ts ? date('Y-m-d', $ts) : null, 'url' => $url, 'liens' => $liens];
        }

        return $out;
    }

    /** Titre d'un message : sa première ligne utile (sans émojis ni puces), 120 caractères au plus. */
    public static function titre(string $texte): string
    {
        foreach (preg_split('/\n+/u', $texte) ?: [] as $l) {
            $l = trim((string) preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}•▪►➡✅📌🔴🔵⏰]+/u', '', $l), " \t-–—:*#|");
            if (mb_strlen($l) >= 6) {
                return mb_strlen($l) > 120 ? rtrim(mb_substr($l, 0, 117)) . '…' : $l;
            }
        }

        return mb_substr(trim($texte), 0, 120);
    }
}
