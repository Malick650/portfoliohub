<?php

use App\Support\Cv\CvRichText;

/**
 * Mise en forme des textes du portfolio. Le champ d'origine garde le TEXTE SIMPLE (modèles, recherche, méta) ;
 * la version mise en forme est rangée à part : [{t: texte simple, h: HTML assaini, k: champ, n: rang}] et remise en
 * place au rendu. « k » et « n » désignent le champ d'origine (n = rang parmi les champs de même liste ayant le même
 * texte) : deux textes identiques gardent chacun leur mise en forme. Avant le modèle, le champ concerné reçoit un
 * repère invisible (1 caractère), retiré de la page après la mise en forme. Rien de ce repère n'est enregistré.
 */
const PF_RICHES_CHAMPS = ['bio' => null, 'pourquoi_moi' => 'description', 'projets' => 'description', 'services' => 'description',
    'formations_proposees' => 'description', 'temoignages' => 'texte', 'faq' => 'reponse'];

function pfRichesCle(string $t): string
{
    return trim(preg_replace('/\s+/u', ' ', $t) ?? $t);
}

/** Repère de l'entrée n° $i : sélecteur de variante U+E0100 et suivants (invisible, inutilisé en français). */
function pfRichesRepere(int $i): string
{
    return mb_chr(0xE0100 + $i, 'UTF-8');
}

/** Pose les repères dans les données passées au modèle. $riches : liste déjà nettoyée. */
function pfRichesMarquer(array &$donnees, array $riches): void
{
    $voulus = [];
    foreach ($riches as $i => $r) {
        if (isset($r['k'])) {
            $voulus[$r['k']][$r['n']][pfRichesCle($r['t'])] = pfRichesRepere($i);
        }
    }
    foreach (PF_RICHES_CHAMPS as $champ => $propriete) {
        if (empty($voulus[$champ]) || empty($donnees[$champ])) {
            continue;
        }
        if ($propriete === null) {
            $repere = is_string($donnees[$champ]) ? ($voulus[$champ][0][pfRichesCle($donnees[$champ])] ?? null) : null;
            if ($repere !== null) {
                $donnees[$champ] = rtrim($donnees[$champ]) . $repere;
            }
            continue;
        }
        $liste = is_string($donnees[$champ]) ? json_decode($donnees[$champ], true) : $donnees[$champ];
        if (! is_array($liste)) {
            continue;
        }
        $vus = [];
        foreach ($liste as $j => $element) {
            $texte = is_array($element) ? ($element[$propriete] ?? null) : null;
            if (! is_string($texte) || ($cle = pfRichesCle($texte)) === '') {
                continue;
            }
            $rang = $vus[$cle] ?? 0;
            $vus[$cle] = $rang + 1;
            if (isset($voulus[$champ][$rang][$cle])) {
                $liste[$j][$propriete] = rtrim($texte) . $voulus[$champ][$rang][$cle];
            }
        }
        $donnees[$champ] = is_string($donnees[$champ]) ? json_encode($liste, JSON_UNESCAPED_UNICODE) : $liste;
    }
}

/** Retire tous les repères de la page, y compris ceux recopiés dans un script (JSON) ou une adresse. */
function pfRichesDemarquer(string $html): string
{
    return preg_replace(['/[\x{E0100}-\x{E01EF}]/u', '/\\\\udb40\\\\udd[0-9a-f]{2}/i', '/%F3%A0%8[4-7]%[89AB][0-9A-F]/i'], '', $html) ?? $html;
}
function pfRichesNettoyer(mixed $liste): array
{
    if (is_string($liste)) {
        $liste = json_decode($liste, true);
    }
    $out = [];
    foreach (array_slice(is_array($liste) ? $liste : [], 0, 100) as $e) {
        $t = is_array($e) ? trim((string) ($e['t'] ?? '')) : '';
        $h = is_array($e) ? CvRichText::sanitize((string) ($e['h'] ?? '')) : '';
        if ($t !== '' && CvRichText::isHtml($h)) {
            $entree = ['t' => mb_substr($t, 0, CvRichText::MAX_LENGTH), 'h' => $h];
            if (array_key_exists((string) ($e['k'] ?? ''), PF_RICHES_CHAMPS)) {
                $entree += ['k' => (string) $e['k'], 'n' => max(0, (int) ($e['n'] ?? 0))];
            }
            $out[] = $entree;
        }
    }

    return $out;
}

/** Remplace, dans la page rendue, chaque texte simple occupant tout un élément par sa version mise en forme. */
function pfRichesAppliquer(string $html, array $riches): string
{
    if (! $riches) {
        return $html;
    }
    // Les blocs deviennent des <span> : un <div> ou une <ul> fermerait le <p> du modèle.
    $enLigne = static function (string $h): string {
        $h = preg_replace('#<(div|p|ul|ol|li)\b([^>]*)>#i', '<span class="pfr-$1"$2>', $h) ?? $h;

        return preg_replace('#</(div|p|ul|ol|li)>#i', '</span>', $h) ?? $h;
    };
    // script, style, textarea et title ne sont jamais touchés
    $morceaux = preg_split('#(<(script|style|textarea|title)\b.*?</\2>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$html];
    $remplace = false;
    foreach (array_values($riches) as $rang => $r) {
        $lignes = array_values(array_filter(array_map('trim', preg_split('/\R/u', $r['t']) ?: []), 'strlen'));
        if (! $lignes) {
            continue;
        }
        $motif = implode('(?:\s|<br\s*/?>)+', array_map(
            static fn ($l) => preg_quote(htmlspecialchars($l, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '#'), $lignes));
        if (isset($r['k'])) {
            $motif .= '\s*' . pfRichesRepere($rang);   // seulement le champ repéré, pas un texte identique ailleurs
        }
        $riche = $enLigne($r['h']);
        for ($i = 0; $i < count($morceaux); $i++) {
            if (preg_match('#^<(script|style|textarea|title)\b#i', $morceaux[$i])) {
                $i++; // le morceau suivant est le nom de la balise capturée
                continue;
            }
            $morceaux[$i] = preg_replace_callback('#(>\s*)' . $motif . '(\s*</)#u',
                static function ($m) use ($riche, &$remplace) {
                    $remplace = true;

                    return $m[1] . '<span class="pfr">' . $riche . '</span>' . $m[2];
                }, $morceaux[$i]) ?? $morceaux[$i];
        }
    }
    if (! $remplace) {
        return $html;
    }
    $out = '';
    for ($i = 0; $i < count($morceaux); $i++) {
        $out .= $morceaux[$i];
        if (preg_match('#^<(script|style|textarea|title)\b#i', $morceaux[$i])) {
            $i++;
        }
    }
    $css = '<style>.pfr,.pfr-div,.pfr-p,.pfr-ul,.pfr-ol{display:block}.pfr-ul,.pfr-ol{padding-left:1.3em;text-align:left}'
        . '.pfr-li{display:list-item;list-style:disc}.pfr-ol{counter-reset:pfr}.pfr-ol>.pfr-li{list-style:decimal}.pfr a{color:inherit;text-decoration:underline}</style>';

    return str_contains($out, '</head>') ? str_replace('</head>', $css . '</head>', $out) : $css . $out;
}
