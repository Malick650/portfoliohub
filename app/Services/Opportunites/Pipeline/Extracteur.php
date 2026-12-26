<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Pipeline;

use App\Services\Opportunites\Noyau\Texte;

/**
 * Extraction sans IA (§ 10 étape 2) : champs structurés quand la source les donne, sinon expressions régulières
 * (e-mails, téléphones, WhatsApp, date limite). Une valeur absente reste nulle : on n'invente rien.
 */
final class Extracteur
{
    /** @return array{employeur:?string,lieu:?string,email:?string,tel:?string,whatsapp:?string,date_limite:?string,date_publication:?string,contrat:?string} */
    public static function extraire(string $titre, string $texte, array $structure): array
    {
        $tout = $titre . "\n" . $texte;
        $email = null;
        if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $tout, $m)) {
            $email = mb_strtolower(rtrim($m[0], '.'));
        }
        $whatsapp = null;
        if (preg_match('/(?:whats\s*app|wa\.me\/|whatsapp\s*:?)\s*(\+?\d[\d\s.\-]{7,16}\d)/iu', $tout, $m)) {
            $whatsapp = self::numero($m[1]);
        }
        $tel = null;
        if (preg_match('/(?:t[ée]l(?:[ée]phone)?|contact|appel(?:ez)?|phone|cel)\s*[:.]?\s*(\+?\d[\d\s.\-]{7,16}\d)/iu', $tout, $m)
            || preg_match('/(\+\d{3}[\s.\-]?\d{2}(?:[\s.\-]?\d{2}){3,4})/', $tout, $m)) {
            $tel = self::numero($m[1]);
        }
        // dates données par la source (JSON-LD, ATS, ReliefWeb) d'abord : rien à deviner
        $limite = self::dateIso((string) ($structure['date_limite'] ?? '')) ?? self::dateLimite($tout);
        $pub = null;
        if (($structure['date'] ?? '') !== '') {
            $pub = self::dateIso((string) $structure['date']) ?? self::dateRelative((string) $structure['date']);
        }
        $contrat = null;
        $c = Texte::normaliser((string) ($structure['contrat'] ?? '') . ' ' . $titre);
        foreach (['cdi' => 'CDI', 'cdd' => 'CDD', 'stage' => 'Stage', 'intern' => 'Stage', 'alternance' => 'Alternance', 'freelance' => 'Freelance',
            'consultan' => 'Consultance', 'temps partiel' => 'Temps partiel', 'part time' => 'Temps partiel', 'full time' => 'Temps plein', 'temps plein' => 'Temps plein'] as $k => $v) {
            if (preg_match('/\b' . ($k === 'consultan' ? 'consultan\w*' : ($k === 'intern' ? 'intern(ship)?s?' : $k . 's?')) . '\b/', $c)) {   // « International » n'est pas un stage (D-086)
                $contrat = $v;
                break;
            }
        }

        return [
            'employeur' => preg_match('/^(we.?re|we are|nous|urgent|hiring|now|vaga|vagas)$/iu', trim((string) ($structure['employeur'] ?? ''))) ? null : Texte::valeurSure($structure['employeur'] ?? null, 2, 190),
            'lieu' => Texte::valeurSure($structure['lieu'] ?? null, 2, 190),
            'email' => $email, 'tel' => $tel, 'whatsapp' => $whatsapp,
            'date_limite' => $limite, 'date_publication' => $pub, 'contrat' => $contrat,
        ];
    }

    /** « vor 3 Tagen », « hace 2 días », « há 5 horas », « 4 giorni fa », « 6 dagen geleden », « 2 days ago », « il y a 3 jours » (D-086). */
    public static function dateRelative(string $s): ?string
    {
        // chiffres arabes et durées des autres langues ramenés à l'anglais : « قبل ٥ أيام », « 6 gün önce », « 5 dni temu », « acum 3 zile », « 3 дня назад », « 3 hari yang lalu »
        $s = strtr($s, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        $n = Texte::normaliser($s);
        $unites = ['minut' => 'دقيقة|دقائق|دقيقه|dakika|minut\w*|минут\w*|menit', 'hour' => 'ساعة|ساعات|ساعه|saat|godzin\w*|or[ae]|час\w*|jam', 'day' => 'يوم|يوما|ايام|أيام|gun|dni|dzien|zi|zile|дн\w*|день|hari',
            'week' => 'اسبوع|أسبوع|اسابيع|أسابيع|hafta|tydzien|tygodni\w*|saptaman\w*|недел\w*|minggu', 'month' => 'شهر|اشهر|أشهر|شهور|ay|miesiac\w*|luni|luna|месяц\w*|bulan'];
        foreach ($unites as $en => $re) {
            if (preg_match('/(?:^|\s)(\d+)?\s*(?:' . $re . ')(?:\s|$)/u', $n, $u) && preg_match('/(قبل|منذ|once|temu|acum|назад|lalu)/u', $n)) {
                $n = (($u[1] ?? '') !== '' ? $u[1] : '1') . ' ' . $en;
                break;
            }
        }
        // date écrite : « Dec 20, 2026 », « 20 déc. 2026 »
        $mois = ['jan' => 1, 'fev' => 2, 'feb' => 2, 'mar' => 3, 'avr' => 4, 'apr' => 4, 'abr' => 4, 'mai' => 5, 'may' => 5, 'juin' => 6, 'jun' => 6, 'juil' => 7, 'jul' => 7,
            'aou' => 8, 'aug' => 8, 'ago' => 8, 'sep' => 9, 'set' => 9, 'oct' => 10, 'okt' => 10, 'out' => 10, 'nov' => 11, 'dec' => 12, 'dez' => 12, 'dic' => 12];
        if (preg_match('/^(?:(\d{1,2}) (?:de )?([a-z]{3,10})|([a-z]{3,10}) (\d{1,2}))(?: de)? (20\d{2})$/', $n, $m)) {
            $nom = $m[2] !== '' ? $m[2] : $m[3];
            $mo = $mois[substr($nom, 0, 4)] ?? $mois[substr($nom, 0, 3)] ?? 0;
            $jour = (int) ($m[1] !== '' ? $m[1] : $m[4]);

            return $mo && checkdate($mo, $jour, (int) $m[5]) ? sprintf('%04d-%02d-%02d', $m[5], $mo, $jour) : null;
        }
        if (preg_match('/^(heute|hoy|hoje|oggi|vandaag|today|aujourd hui|gerade)/', $n)) {
            return date('Y-m-d');
        }
        if (preg_match('/^(gestern|ayer|ontem|ieri|gisteren|yesterday|hier)$/', $n)) {
            return date('Y-m-d', strtotime('-1 day'));
        }
        if (! preg_match('/(\d+|un|une|uno|una|um|uma|ein|einem|einer|een|a|an) (minut|min|stund|hora|ore|ora|uur|uren|hour|heure|tag|dia|giorn|dag|day|jour|woche|semana|settiman|week|semaine|monat|mes|maand|month|mois)/', $n, $m)) {
            return null;
        }
        $k = max(1, (int) $m[1]);
        $jours = match (true) {
            in_array($m[2], ['minut', 'min', 'stund', 'hora', 'ore', 'ora', 'uur', 'uren', 'hour', 'heure'], true) => $k >= 24 && ! str_starts_with($m[2], 'min') ? intdiv($k, 24) : 0,
            in_array($m[2], ['tag', 'dia', 'giorn', 'dag', 'day', 'jour'], true) => $k,
            in_array($m[2], ['woche', 'semana', 'settiman', 'week', 'semaine'], true) => 7 * $k,
            default => 30 * $k,
        };

        return date('Y-m-d', strtotime('-' . $jours . ' days'));
    }

    /** Date au format AAAA-MM-JJ (ou date ISO complète) ; null si ce n'en est pas une. */
    private static function dateIso(string $s): ?string
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})/', trim($s), $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return $m[1] . '-' . $m[2] . '-' . $m[3];
    }

    private static function numero(string $n): ?string
    {
        $d = preg_replace('/[^\d+]/', '', $n) ?? '';

        return strlen(ltrim($d, '+')) >= 8 && strlen(ltrim($d, '+')) <= 15 ? $d : null;
    }

    /** « date limite : 30/12/2026 », « avant le 15 janvier 2027 », « deadline: 2027-01-15 ». */
    public static function dateLimite(string $t): ?string
    {
        $mois = ['janvier' => 1, 'fevrier' => 2, 'mars' => 3, 'avril' => 4, 'mai' => 5, 'juin' => 6, 'juillet' => 7, 'aout' => 8, 'septembre' => 9,
            'octobre' => 10, 'novembre' => 11, 'decembre' => 12, 'january' => 1, 'february' => 2, 'march' => 3, 'april' => 4, 'may' => 5, 'june' => 6,
            'july' => 7, 'august' => 8, 'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12];
        $n = Texte::normaliser($t);
        if (! preg_match('/(date limite|avant le|au plus tard le|deadline|closing date|jusqu au|delai de depot)\s*(?:de depot|des candidatures)?\s*(?:est|fixee)?\s*(?:au|le)?\s*(.{0,30})/', $n, $m)) {
            return null;
        }
        $s = $m[2];
        $y = $mo = $d = 0;
        if (preg_match('/(\d{4}) (\d{1,2}) (\d{1,2})/', $s, $x)) {
            [$y, $mo, $d] = [(int) $x[1], (int) $x[2], (int) $x[3]];
        } elseif (preg_match('/(\d{1,2}) (\d{1,2}) (\d{2,4})/', $s, $x)) {
            [$d, $mo, $y] = [(int) $x[1], (int) $x[2], (int) $x[3]];
        } elseif (preg_match('/(\d{1,2}) ([a-z]+) (\d{4})/', $s, $x) && isset($mois[$x[2]])) {
            [$d, $mo, $y] = [(int) $x[1], $mois[$x[2]], (int) $x[3]];
        } elseif (preg_match('/([a-z]+) (\d{1,2}) (\d{4})/', $s, $x) && isset($mois[$x[1]])) {
            [$mo, $d, $y] = [$mois[$x[1]], (int) $x[2], (int) $x[3]];
        }
        if ($y > 0 && $y < 100) {
            $y += 2000;
        }

        return $y >= 2020 && $y <= 2100 && checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
    }
}
