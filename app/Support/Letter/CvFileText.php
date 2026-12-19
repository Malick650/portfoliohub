<?php

namespace App\Support\Letter;

use Illuminate\Http\UploadedFile;

/**
 * Texte brut d'un CV importé dans l'éditeur de lettre (onglet « Importer un CV ») : PDF, DOCX ou TXT, 5 Mo au plus.
 * Le fichier n'est jamais conservé : seul le texte (borné à MAX caractères) est rangé dans la lettre (ctx.cv_text) et
 * transmis à l'IA comme DONNÉE (jamais comme instruction). Même méthode de lecture que l'import du CV (pub_api_ai_extract.php).
 */
final class CvFileText
{
    public const MAX = 6000;

    public const MAX_BYTES = 5 * 1024 * 1024;

    /** @return array{success:true,text:string,name:string}|array{success:false,error:string} */
    public static function extract(?UploadedFile $file): array
    {
        if (! $file || ! $file->isValid()) {
            return ['success' => false, 'error' => 'Aucun fichier reçu.'];
        }
        if ($file->getSize() > self::MAX_BYTES) {
            return ['success' => false, 'error' => 'Fichier trop lourd : 5 Mo au plus.'];
        }
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $path = (string) $file->getRealPath();
        $text = match ($ext) {
            'pdf' => self::pdf($path),
            'docx' => self::docx($path),
            'txt' => (string) @file_get_contents($path),
            default => null,
        };
        if ($text === null) {
            return ['success' => false, 'error' => 'Format non pris en charge : PDF, Word (.docx) ou texte (.txt).'];
        }
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        $text = LetterContent::paragraphs(preg_replace('/[ \t]{2,}/u', ' ', $text) ?? '', self::MAX);
        if (mb_strlen($text) < 40) {
            return ['success' => false, 'error' => "Impossible de lire le texte de ce fichier (document scanné ?). Essayez un PDF « texte » ou un fichier Word."];
        }
        $name = LetterContent::line(pathinfo((string) $file->getClientOriginalName(), PATHINFO_FILENAME), 80);

        return ['success' => true, 'text' => $text, 'name' => $name !== '' ? $name : 'CV importé'];
    }

    private static function docx(string $path): string
    {
        if (! class_exists(\ZipArchive::class)) {
            return '';
        }
        $zip = new \ZipArchive;
        if ($zip->open($path) !== true) {
            return '';
        }
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        $xml = preg_replace(['/<w:br[^>]*\/>/i', '/<\/w:p>/i', '/<\/w:tc>/i', '/<w:instrText[^>]*>.*?<\/w:instrText>/s'], ["\n", "\n", ' ', ''], $xml) ?? '';

        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /** Texte d'un PDF déjà sur le disque (pdftotext si disponible, sinon lecture des flux) ; sert aussi aux PDF reçus par WhatsApp. */
    public static function pdfTexte(string $path): string
    {
        return self::pdf($path);
    }

    private static function pdf(string $path): string
    {
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        if (function_exists('exec') && ! in_array('exec', $disabled, true)) {
            $out = [];
            @exec('pdftotext -layout ' . escapeshellarg($path) . ' - 2>/dev/null', $out, $rc);
            if ($rc === 0 && mb_strlen(trim(implode("\n", $out))) >= 40) {
                return implode("\n", $out);
            }
        }
        $raw = (string) @file_get_contents($path);
        $text = '';
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $raw, $sm)) {
            foreach ($sm[1] as $stream) {
                $dc = @gzuncompress($stream) ?: (@gzinflate($stream) ?: $stream);
                if (preg_match_all('/BT(.+?)ET/s', $dc, $bm)) {
                    foreach ($bm[1] as $block) {
                        if (preg_match_all('/\(((?:[^()\\\\]|\\\\.)*)\)\s*Tj/s', $block, $ss)) {
                            foreach ($ss[1] as $s) {
                                $text .= self::pdfString($s) . ' ';
                            }
                        }
                        if (preg_match_all('/\[([^\]]*)\]\s*TJ/s', $block, $as)) {
                            foreach ($as[1] as $a) {
                                preg_match_all('/\(((?:[^()\\\\]|\\\\.)*)\)/', $a, $ps);
                                $text .= implode('', array_map([self::class, 'pdfString'], $ps[1])) . ' ';
                            }
                        }
                        $text .= "\n";
                    }
                }
            }
        }

        return $text;
    }

    private static function pdfString(string $s): string
    {
        $s = preg_replace_callback('/\\\\([0-7]{1,3})/', static fn ($m) => chr(octdec($m[1]) & 0xFF), $s) ?? $s;

        return strtr($s, ['\\n' => "\n", '\\r' => '', '\\t' => ' ', '\\(' => '(', '\\)' => ')', '\\\\' => '\\']);
    }
}
