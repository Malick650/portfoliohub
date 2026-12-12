<?php

namespace App\Support\Cv;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Texte enrichi des champs du CV (gras, italique, souligné, liens, listes, alignement).
 *
 *  • sanitize() — à l'ENREGISTREMENT (et au rendu, par défense en profondeur) : liste blanche stricte.
 *  • render()   — à l'AFFICHAGE dans les modèles. Un texte brut ancien (sans balise) est rendu EXACTEMENT comme
 *                 avant (nl2br(htmlspecialchars())) ; seul un texte enrichi passe par le HTML assaini.
 *  • toPlain()  — texte sans balise (méta-description, aperçus…).
 *
 * Balises autorisées : b i u ul ol li br p div span a. Attributs autorisés : href (http/https/mailto/tel) sur <a>,
 * et style="text-align:…" sur les blocs. Tout le reste est supprimé ; script/style/iframe… le sont avec leur contenu.
 */
final class CvRichText
{
    public const MAX_LENGTH = 20000;

    private const ALLOWED = ['b', 'i', 'u', 'ul', 'ol', 'li', 'br', 'p', 'div', 'span', 'a'];
    private const ALIASES = ['strong' => 'b', 'em' => 'i'];
    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'noscript', 'template', 'head', 'title', 'meta', 'link'];
    private const ALIGN = ['left', 'center', 'right', 'justify'];

    /** Vrai si la chaîne contient du balisage de mise en forme (donc produite par l'éditeur riche). */
    public static function isHtml(?string $text): bool
    {
        return $text !== null && $text !== '' && preg_match('#</?(?:b|i|u|ul|ol|li|br|p|div|span|a|strong|em)\b[^>]*>#i', $text) === 1;
    }

    /** HTML assaini (liste blanche). Un texte brut est renvoyé tel quel (échappé à l'affichage par render()). */
    public static function sanitize(?string $text): string
    {
        $text = trim((string) $text);
        if ($text === '' || ! self::isHtml($text)) {
            return mb_substr($text, 0, self::MAX_LENGTH);
        }
        $text = mb_substr($text, 0, self::MAX_LENGTH);

        $doc = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        // L'en-tête XML force l'UTF-8 ; <body> sert de racine technique.
        $doc->loadHTML('<?xml encoding="UTF-8"><body>' . $text . '</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $body = $doc->getElementsByTagName('body')->item(0);
        if (! $body) {
            return htmlspecialchars(strip_tags($text), ENT_QUOTES, 'UTF-8');
        }
        self::cleanChildren($body);

        $out = '';
        foreach ($body->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        // Retire les blocs vides laissés par l'éditeur (<div><br></div> en fin de texte).
        $out = preg_replace('#(?:<(?:div|p)>\s*(?:<br\s*/?>)?\s*</(?:div|p)>\s*)+$#i', '', trim($out)) ?? $out;

        return trim($out);
    }

    /** Rendu pour un modèle : texte brut → comme avant ; texte enrichi → HTML assaini dans <div class="cv-rich">. */
    public static function render(?string $text): string
    {
        $text = (string) $text;
        if (trim($text) === '') {
            return '';
        }
        if (! self::isHtml($text)) {
            return nl2br(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        }
        $clean = self::sanitize($text);

        return $clean === '' ? '' : '<div class="cv-rich">' . $clean . '</div>';
    }

    /** Texte sans balise, retours à la ligne conservés pour les blocs et les éléments de liste. */
    public static function toPlain(?string $text): string
    {
        $text = (string) $text;
        if (! self::isHtml($text)) {
            return trim($text);
        }
        $text = preg_replace('#<\s*(?:br\s*/?|/p|/div|/li|/ul|/ol)\s*>#i', "\n", $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text);
    }

    /** Style de base des listes / alignements (spécificité minimale : les styles propres à un modèle gagnent). */
    public static function styleBlock(): string
    {
        return '<style id="cv-rich-base">'
            . ':where(.cv-rich){overflow-wrap:anywhere}'
            . ':where(.cv-rich) :where(p,div){margin:0}'
            . ':where(.cv-rich) :where(ul,ol){margin:.25em 0;padding-left:1.3em}'
            . ':where(.cv-rich) ul{list-style:disc}:where(.cv-rich) ol{list-style:decimal}'
            . ':where(.cv-rich) li{margin:.1em 0}'
            . ':where(.cv-rich) a{color:inherit;text-decoration:underline}'
            . '</style>' . "\n";
    }

    /* ──────────────────────────── assainissement (interne) ──────────────────────────── */

    private static function cleanChildren(DOMNode $parent): void
    {
        // Copie la liste : on la modifie pendant le parcours.
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node->nodeType === XML_COMMENT_NODE || $node->nodeType === XML_PI_NODE) {
                $parent->removeChild($node);
                continue;
            }
            if (! $node instanceof DOMElement) {
                continue; // texte : conservé tel quel (échappé à la sérialisation)
            }
            $name = strtolower($node->nodeName);
            $name = self::ALIASES[$name] ?? $name;

            if (in_array($name, self::DROP_WITH_CONTENT, true)) {
                $parent->removeChild($node);
                continue;
            }
            self::cleanChildren($node);

            if (! in_array($name, self::ALLOWED, true)) {
                // Balise inconnue : on garde son contenu, pas la balise.
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }
            if ($name !== strtolower($node->nodeName)) {
                $node = self::rename($node, $name);
            }
            self::cleanAttributes($node, $name);
        }
    }

    private static function rename(DOMElement $node, string $name): DOMElement
    {
        $new = $node->ownerDocument->createElement($name);
        while ($node->firstChild) {
            $new->appendChild($node->firstChild);
        }
        $node->parentNode->replaceChild($new, $node);

        return $new;
    }

    private static function cleanAttributes(DOMElement $el, string $name): void
    {
        $keep = [];
        if ($name === 'a') {
            $href = trim((string) $el->getAttribute('href'));
            if (preg_match('#^(https?://|mailto:|tel:)#i', $href) && ! preg_match('#[\x00-\x1f\s]#', $href)) {
                $keep['href'] = $href;
                $keep['target'] = '_blank';
                $keep['rel'] = 'noopener noreferrer nofollow';
            }
        }
        if (in_array($name, ['p', 'div', 'li', 'ul', 'ol', 'span'], true)) {
            $style = (string) $el->getAttribute('style');
            if (preg_match('/text-align\s*:\s*(left|center|right|justify)\b/i', $style, $m) && in_array(strtolower($m[1]), self::ALIGN, true)) {
                $keep['style'] = 'text-align:' . strtolower($m[1]);
            }
        }
        // Supprime TOUS les attributs puis remet la liste blanche.
        foreach (iterator_to_array($el->attributes) as $attr) {
            $el->removeAttribute($attr->nodeName);
        }
        foreach ($keep as $k => $v) {
            $el->setAttribute($k, $v);
        }
        // Un lien sans href valide n'a pas lieu d'être : on garde seulement son texte.
        if ($name === 'a' && ! $el->hasAttribute('href')) {
            while ($el->firstChild) {
                $el->parentNode->insertBefore($el->firstChild, $el);
            }
            $el->parentNode->removeChild($el);
        }
    }
}
