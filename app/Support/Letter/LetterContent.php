<?php

namespace App\Support\Letter;

/**
 * Contenu d'une lettre de motivation : structure, valeurs par défaut, nettoyage et textes fixes par langue.
 *
 * Tout ce qui vient du navigateur passe par normalize() AVANT d'être enregistré ou affiché : texte brut uniquement (balises retirées),
 * longueurs bornées, e-mail et date vérifiés. Le rendu (LetterTemplates) échappe encore chaque valeur : deux protections indépendantes.
 *
 * Structure (toutes les clés sont toujours présentes) :
 *   sender    { prenom, nom, poste, poste_titre, photo, adresse, cp, ville, email, telephone }   expéditeur
 *             (`nom` seul = ancienne lettre où il contenait « Prénom Nom » ; `poste` = emploi recherché ; `poste_titre` = l'afficher comme titre
 *              sous le nom ; `photo` = chemin relatif d'une image du site, jamais une adresse extérieure)
 *   recipient { entreprise, nom (personne à contacter), fonction, adresse, cp, ville }  destinataire
 *   lieu, date (AAAA-MM-JJ)                                  « Cotonou, le 7 décembre 2026 »
 *   objet, salutation, body (paragraphes séparés par une ligne vide ; **gras**, *italique*, listes « - » / « 1. » et titres « ## » admis), closing
 *   signature { mode: 'image'|'texte'|'aucune', image (PNG data-URI), text, font: 'dancing'|'vibes'|'kaushan' }
 *   pj        pièce jointe annoncée (ex. « CV ») ; '' = aucune
 *   ctx       { poste, entreprise, annonce, offre, cv_name, cv_text }          contexte donné à l'assistant IA (jamais affiché dans la lettre) ;
 *             `offre` = intitulé de l'offre choisie dans « Sélectionner une offre » (sert à réafficher le bouton au rechargement)
 */
final class LetterContent
{
    public const LANGS = [
        'fr' => 'Français',
        'en' => 'English',
        'es' => 'Español',
        'de' => 'Deutsch',
        'pt' => 'Português',
        'it' => 'Italiano',
        'nl' => 'Nederlands',
        'pl' => 'Polski',
        'ro' => 'Română',
        'ru' => 'Русский',
        'uk' => 'Українська',
        'tr' => 'Türkçe',
        'sv' => 'Svenska',
        'da' => 'Dansk',
        'no' => 'Norsk',
        'fi' => 'Suomi',
        'cs' => 'Čeština',
        'sk' => 'Slovenčina',
        'hu' => 'Magyar',
        'el' => 'Ελληνικά',
        'bg' => 'Български',
        'hr' => 'Hrvatski',
        'id' => 'Bahasa Indonesia',
        'sw' => 'Kiswahili',
    ];

    public const MAX_BODY = 6000;
    public const MAX_ANNONCE = 4000;
    public const SIGNATURE_FONTS = ['dancing' => 'Dancing Script', 'vibes' => 'Great Vibes', 'kaushan' => 'Kaushan Script'];

    private const MONTHS = [
        'fr' => ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'],
        'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        'es' => ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'],
        'de' => ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'],
        'pt' => ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'],
        'it' => ['gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'],
        'nl' => ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'],
        'pl' => ['stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca', 'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia'],
        'ro' => ['ianuarie', 'februarie', 'martie', 'aprilie', 'mai', 'iunie', 'iulie', 'august', 'septembrie', 'octombrie', 'noiembrie', 'decembrie'],
        'ru' => ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'],
        'uk' => ['січня', 'лютого', 'березня', 'квітня', 'травня', 'червня', 'липня', 'серпня', 'вересня', 'жовтня', 'листопада', 'грудня'],
        'tr' => ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'],
        'sv' => ['januari', 'februari', 'mars', 'april', 'maj', 'juni', 'juli', 'augusti', 'september', 'oktober', 'november', 'december'],
        'da' => ['januar', 'februar', 'marts', 'april', 'maj', 'juni', 'juli', 'august', 'september', 'oktober', 'november', 'december'],
        'no' => ['januar', 'februar', 'mars', 'april', 'mai', 'juni', 'juli', 'august', 'september', 'oktober', 'november', 'desember'],
        'fi' => ['tammikuuta', 'helmikuuta', 'maaliskuuta', 'huhtikuuta', 'toukokuuta', 'kesäkuuta', 'heinäkuuta', 'elokuuta', 'syyskuuta', 'lokakuuta', 'marraskuuta', 'joulukuuta'],
        'cs' => ['ledna', 'února', 'března', 'dubna', 'května', 'června', 'července', 'srpna', 'září', 'října', 'listopadu', 'prosince'],
        'sk' => ['januára', 'februára', 'marca', 'apríla', 'mája', 'júna', 'júla', 'augusta', 'septembra', 'októbra', 'novembra', 'decembra'],
        'hu' => ['január', 'február', 'március', 'április', 'május', 'június', 'július', 'augusztus', 'szeptember', 'október', 'november', 'december'],
        'el' => ['Ιανουαρίου', 'Φεβρουαρίου', 'Μαρτίου', 'Απριλίου', 'Μαΐου', 'Ιουνίου', 'Ιουλίου', 'Αυγούστου', 'Σεπτεμβρίου', 'Οκτωβρίου', 'Νοεμβρίου', 'Δεκεμβρίου'],
        'bg' => ['януари', 'февруари', 'март', 'април', 'май', 'юни', 'юли', 'август', 'септември', 'октомври', 'ноември', 'декември'],
        'hr' => ['siječnja', 'veljače', 'ožujka', 'travnja', 'svibnja', 'lipnja', 'srpnja', 'kolovoza', 'rujna', 'listopada', 'studenoga', 'prosinca'],
        'id' => ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
        'sw' => ['Januari', 'Februari', 'Machi', 'Aprili', 'Mei', 'Juni', 'Julai', 'Agosti', 'Septemba', 'Oktoba', 'Novemba', 'Desemba'],
    ];

    /** Phrases fixes de la lettre dans chaque langue (la langue de la lettre, pas celle de l'interface). */
    private const TEXTS = [
        'fr' => ['subject' => 'Objet :', 'salutation' => 'Madame, Monsieur,', 'closing' => "Je vous prie d'agréer, Madame, Monsieur, l'expression de mes salutations distinguées.", 'pj' => 'Pièce jointe : ', 'on' => 'le', 'apply' => 'Candidature au poste de ', 'cv' => 'CV'],
        'en' => ['subject' => 'Subject:', 'salutation' => 'Dear Sir or Madam,', 'closing' => 'Yours faithfully,', 'pj' => 'Enclosure: ', 'on' => '', 'apply' => 'Application for the position of ', 'cv' => 'CV'],
        'es' => ['subject' => 'Asunto:', 'salutation' => 'Estimados señores:', 'closing' => 'Atentamente,', 'pj' => 'Adjunto: ', 'on' => '', 'apply' => 'Candidatura al puesto de ', 'cv' => 'CV'],
        'de' => ['subject' => 'Betreff:', 'salutation' => 'Sehr geehrte Damen und Herren,', 'closing' => 'Mit freundlichen Grüßen', 'pj' => 'Anlage: ', 'on' => '', 'apply' => 'Bewerbung als ', 'cv' => 'Lebenslauf'],
        'pt' => ['subject' => 'Assunto:', 'salutation' => 'Exmos. Senhores,', 'closing' => 'Com os melhores cumprimentos,', 'pj' => 'Anexo: ', 'on' => '', 'apply' => 'Candidatura ao cargo de ', 'cv' => 'CV'],
        'it' => ['subject' => 'Oggetto:', 'salutation' => 'Gentili signori,', 'closing' => 'Distinti saluti,', 'pj' => 'Allegato: ', 'on' => '', 'apply' => 'Candidatura per la posizione di ', 'cv' => 'CV'],
        'nl' => ['subject' => 'Betreft:', 'salutation' => 'Geachte heer/mevrouw,', 'closing' => 'Met vriendelijke groet,', 'pj' => 'Bijlage: ', 'on' => '', 'apply' => 'Sollicitatie naar de functie van ', 'cv' => 'CV'],
        'pl' => ['subject' => 'Temat:', 'salutation' => 'Szanowni Państwo,', 'closing' => 'Z poważaniem', 'pj' => 'Załącznik: ', 'on' => '', 'apply' => 'Aplikacja na stanowisko: ', 'cv' => 'CV'],
        'ro' => ['subject' => 'Subiect:', 'salutation' => 'Stimată doamnă, stimate domn,', 'closing' => 'Cu stimă,', 'pj' => 'Anexă: ', 'on' => '', 'apply' => 'Candidatură pentru postul de ', 'cv' => 'CV'],
        'ru' => ['subject' => 'Тема:', 'salutation' => 'Уважаемые дамы и господа!', 'closing' => 'С уважением,', 'pj' => 'Приложение: ', 'on' => '', 'apply' => 'Отклик на вакансию: ', 'cv' => 'Резюме'],
        'uk' => ['subject' => 'Тема:', 'salutation' => 'Шановні пані та панове!', 'closing' => 'З повагою,', 'pj' => 'Додаток: ', 'on' => '', 'apply' => 'Відгук на вакансію: ', 'cv' => 'Резюме'],
        'tr' => ['subject' => 'Konu:', 'salutation' => 'Sayın Yetkili,', 'closing' => 'Saygılarımla,', 'pj' => 'Ek: ', 'on' => '', 'apply' => 'Başvurulan pozisyon: ', 'cv' => 'Özgeçmiş'],
        'sv' => ['subject' => 'Ärende:', 'salutation' => 'Hej,', 'closing' => 'Med vänliga hälsningar,', 'pj' => 'Bilaga: ', 'on' => '', 'apply' => 'Ansökan om tjänsten som ', 'cv' => 'CV'],
        'da' => ['subject' => 'Vedrørende:', 'salutation' => 'Kære hr./fru,', 'closing' => 'Med venlig hilsen', 'pj' => 'Bilag: ', 'on' => '', 'apply' => 'Ansøgning til stillingen som ', 'cv' => 'CV'],
        'no' => ['subject' => 'Emne:', 'salutation' => 'Til den det måtte angå,', 'closing' => 'Med vennlig hilsen', 'pj' => 'Vedlegg: ', 'on' => '', 'apply' => 'Søknad på stillingen som ', 'cv' => 'CV'],
        'fi' => ['subject' => 'Aihe:', 'salutation' => 'Hyvä vastaanottaja,', 'closing' => 'Ystävällisin terveisin', 'pj' => 'Liite: ', 'on' => '', 'apply' => 'Hakemus tehtävään: ', 'cv' => 'Ansioluettelo'],
        'cs' => ['subject' => 'Předmět:', 'salutation' => 'Vážení,', 'closing' => 'S pozdravem', 'pj' => 'Příloha: ', 'on' => '', 'apply' => 'Žádost o pracovní místo: ', 'cv' => 'Životopis'],
        'sk' => ['subject' => 'Predmet:', 'salutation' => 'Vážení,', 'closing' => 'S pozdravom', 'pj' => 'Príloha: ', 'on' => '', 'apply' => 'Žiadosť o pracovné miesto: ', 'cv' => 'Životopis'],
        'hu' => ['subject' => 'Tárgy:', 'salutation' => 'Tisztelt Hölgyem/Uram!', 'closing' => 'Tisztelettel:', 'pj' => 'Melléklet: ', 'on' => '', 'apply' => 'Jelentkezés a következő állásra: ', 'cv' => 'Önéletrajz'],
        'el' => ['subject' => 'Θέμα:', 'salutation' => 'Αξιότιμοι κύριοι,', 'closing' => 'Με εκτίμηση,', 'pj' => 'Συνημμένο: ', 'on' => '', 'apply' => 'Αίτηση για τη θέση: ', 'cv' => 'Βιογραφικό'],
        'bg' => ['subject' => 'Относно:', 'salutation' => 'Уважаеми дами и господа,', 'closing' => 'С уважение,', 'pj' => 'Приложение: ', 'on' => '', 'apply' => 'Кандидатура за длъжност: ', 'cv' => 'Автобиография'],
        'hr' => ['subject' => 'Predmet:', 'salutation' => 'Poštovani,', 'closing' => 'S poštovanjem,', 'pj' => 'Prilog: ', 'on' => '', 'apply' => 'Prijava za radno mjesto: ', 'cv' => 'Životopis'],
        'id' => ['subject' => 'Perihal:', 'salutation' => 'Yth. Bapak/Ibu,', 'closing' => 'Hormat saya,', 'pj' => 'Lampiran: ', 'on' => '', 'apply' => 'Lamaran untuk posisi ', 'cv' => 'CV'],
        'sw' => ['subject' => 'Yah:', 'salutation' => 'Mheshimiwa,', 'closing' => 'Wako mwaminifu,', 'pj' => 'Kiambatisho: ', 'on' => '', 'apply' => 'Maombi ya nafasi ya kazi ya ', 'cv' => 'CV'],
    ];

    /** Dictionnaire de l'éditeur pour une langue : texte français => traduction (vide en français). @return array<string,string> */
    public static function ui(string $lang): array
    {
        $i = array_search($lang, ['en', 'es', 'de', 'pt', 'it'], true);
        if ($lang === 'fr' || ! isset(self::LANGS[$lang])) {
            return [];
        }
        $textes = array_map(static fn (string $v): string => explode('|', $v)[$i === false ? 0 : $i], require resource_path('lettre-ui.php'));
        if ($i !== false) {
            return $textes;
        }
        // Autres langues : les textes communs avec l'éditeur de CV, sinon l'anglais.
        $cv = \App\Support\Cv\CvI18n::ui($lang);
        foreach ($textes as $fr => $v) {
            $textes[$fr] = $cv[\App\Support\Cv\CvI18n::key($fr)] ?? $v;
        }

        return $textes;
    }

    public static function lang(mixed $code): string
    {
        $c = strtolower(substr((string) $code, 0, 2));

        return isset(self::LANGS[$c]) ? $c : 'fr';
    }

    /** Phrases fixes de la lettre pour `$lang`. @return array<string,string> */
    public static function texts(string $lang): array
    {
        return self::TEXTS[self::lang($lang)];
    }

    /** « Candidature au poste de comptable », « … d'assistante » : formule de la langue et métier. */
    public static function objet(string $poste, string $lang): string
    {
        $debut = self::texts($lang)['apply'];
        if (self::lang($lang) === 'fr' && preg_match('/^[aeiouyhéèêàâîôû]/iu', $poste)) {
            $debut = "Candidature au poste d'";
        }

        return mb_substr($debut . $poste, 0, 200);
    }

    /** Lettre vide : formules de la langue, date du jour. */
    public static function defaults(string $lang = 'fr'): array
    {
        $t = self::texts($lang);

        return [
            'sender' => ['prenom' => '', 'nom' => '', 'poste' => '', 'poste_titre' => '', 'photo' => '', 'adresse' => '', 'cp' => '', 'ville' => '', 'email' => '', 'telephone' => ''],
            'recipient' => ['entreprise' => '', 'nom' => '', 'fonction' => '', 'adresse' => '', 'cp' => '', 'ville' => ''],
            'lieu' => '',
            'date' => date('Y-m-d'),
            'objet' => '',
            'salutation' => $t['salutation'],
            'body' => '',
            'closing' => $t['closing'],
            'signature' => ['mode' => 'aucune', 'image' => '', 'text' => '', 'font' => 'dancing'],
            'pj' => '',
            'ctx' => ['poste' => '', 'entreprise' => '', 'annonce' => '', 'offre' => '', 'cv_name' => '', 'cv_text' => ''],
        ];
    }

    /**
     * Nettoie une charge utile quelconque (JSON décodé, anciennes versions incluses) et la complète avec les valeurs par défaut.
     * Ne lève jamais d'exception : une donnée inutilisable est simplement remplacée par la valeur par défaut.
     */
    public static function normalize(mixed $in, string $lang = 'fr'): array
    {
        $in = is_array($in) ? $in : [];
        $d = self::defaults($lang);
        $s = static fn (mixed $v, int $max): string => self::line($v, $max);
        $blk = static fn (string $k, array $keys, array $max) => array_combine($keys, array_map(
            fn ($key, $m) => $s(is_array($in[$k] ?? null) ? ($in[$k][$key] ?? '') : '', $m), $keys, $max
        ));

        $sender = $blk('sender', ['prenom', 'nom', 'poste', 'adresse', 'cp', 'ville', 'email', 'telephone'], [80, 80, 160, 160, 20, 100, 160, 40]);
        $sender['poste_titre'] = self::flag(is_array($in['sender'] ?? null) ? ($in['sender']['poste_titre'] ?? '') : '');
        $sender['photo'] = self::photoPath(is_array($in['sender'] ?? null) ? ($in['sender']['photo'] ?? '') : '');
        $sender['email'] = filter_var($sender['email'], FILTER_VALIDATE_EMAIL) ? $sender['email'] : '';
        $sender['telephone'] = trim((string) preg_replace('/[^0-9+()\-.\s]/', '', $sender['telephone']));

        $sig = is_array($in['signature'] ?? null) ? $in['signature'] : [];
        $date = (string) ($in['date'] ?? '');
        $validDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));

        $out = [
            'sender' => $sender,
            'recipient' => $blk('recipient', ['entreprise', 'nom', 'fonction', 'adresse', 'cp', 'ville'], [140, 120, 120, 160, 20, 100]),
            'lieu' => $s($in['lieu'] ?? '', 100),
            'date' => $validDate ? $date : $d['date'],
            'objet' => $s($in['objet'] ?? '', 200),
            'salutation' => $s($in['salutation'] ?? $d['salutation'], 120),
            'body' => self::paragraphs($in['body'] ?? '', self::MAX_BODY),
            'closing' => $s($in['closing'] ?? $d['closing'], 240),
            'signature' => self::signature($sig, $s),
            'pj' => $s($in['pj'] ?? '', 80),
            'ctx' => [
                'poste' => $s(is_array($in['ctx'] ?? null) ? ($in['ctx']['poste'] ?? '') : '', 160),
                'entreprise' => $s(is_array($in['ctx'] ?? null) ? ($in['ctx']['entreprise'] ?? '') : '', 140),
                'offre' => $s(is_array($in['ctx'] ?? null) ? ($in['ctx']['offre'] ?? '') : '', 160),
                'annonce' => self::paragraphs(is_array($in['ctx'] ?? null) ? ($in['ctx']['annonce'] ?? '') : '', self::MAX_ANNONCE),
                // CV importé (onglet « Importer un CV ») : nom du fichier et texte lu, donnés à l'IA comme données, jamais affichés dans la lettre
                'cv_name' => $s(is_array($in['ctx'] ?? null) ? ($in['ctx']['cv_name'] ?? '') : '', 80),
                'cv_text' => self::paragraphs(is_array($in['ctx'] ?? null) ? ($in['ctx']['cv_text'] ?? '') : '', CvFileText::MAX),
            ],
        ];

        return $out;
    }

    /**
     * Signature : `image` = PNG dessiné / tapé / importé dans la fenêtre « Signature » (même contrôle que pour les CV :
     * PNG réellement décodable, 1200 × 600 px et 150 Ko au plus) ; `texte` = nom écrit dans une police manuscrite (anciennes lettres) ; `aucune`.
     */
    private static function signature(array $sig, callable $s): array
    {
        $image = \App\Support\Cv\CvSections::cleanSignature($sig['image'] ?? null) ?? '';
        $mode = (string) ($sig['mode'] ?? '');
        // « image » sans image valide → aucune signature ; « texte » reste lu pour les lettres créées avant la fenêtre « Signature ».
        $mode = $mode === 'image' ? ($image !== '' ? 'image' : 'aucune') : ($mode === 'aucune' ? 'aucune' : 'texte');

        return [
            'mode' => $mode,
            'image' => $mode === 'image' ? $image : '',
            'text' => $s($sig['text'] ?? '', 80),
            'font' => isset(self::SIGNATURE_FONTS[$sig['font'] ?? '']) ? $sig['font'] : 'dancing',
        ];
    }

    /** Nom complet de l'expéditeur : « Prénom Nom » (ou le seul `nom` d'une ancienne lettre). */
    public static function fullName(array $sender): string
    {
        return trim(trim((string) ($sender['prenom'] ?? '')) . ' ' . trim((string) ($sender['nom'] ?? '')));
    }

    /** Case à cocher : '1' / 'on' / true → '1', sinon ''. */
    public static function flag(mixed $v): string
    {
        return in_array($v, [true, 1, '1', 'on', 'true'], true) ? '1' : '';
    }

    /**
     * Photo : chemin RELATIF d'une image déjà hébergée par le site (dossier uploads/), jamais une adresse extérieure, jamais « .. ».
     * Tout ce qui n'a pas cette forme est ignoré (chaîne vide).
     */
    public static function photoPath(mixed $v): string
    {
        $p = ltrim(trim((string) $v), '/');
        if ($p === '' || strlen($p) > 300 || str_contains($p, '..') || str_contains($p, '//') || str_contains($p, '\\')) {
            return '';
        }

        return preg_match('#^uploads/[A-Za-z0-9_\-./ %]+\.(?:jpe?g|png|webp|gif)$#i', $p) === 1 ? $p : '';
    }

    /**
     * Mise en forme minimale du texte : « **gras** », « *italique* » et « ***gras italique*** ».
     * À appliquer sur un texte DÉJÀ échappé (htmlspecialchars) : les seules balises produites sont <strong> et <em>,
     * toujours bien imbriquées (le contenu d'un italique ne peut pas contenir de balise).
     */
    public static function inlineHtml(string $escaped): string
    {
        $h = preg_replace('/\*\*\*(?=[^\s*])([^<]+?)(?<=[^\s*])\*\*\*/u', '<strong><em>$1</em></strong>', $escaped) ?? $escaped;
        $h = preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/us', '<strong>$1</strong>', $h) ?? $h;

        return preg_replace('/(?<![*\w])\*(?=[^\s*])([^<]+?)(?<=[^\s*])\*(?![*\w])/u', '<em>$1</em>', $h) ?? $h;
    }

    /**
     * Un paragraphe (texte DÉJÀ échappé, lignes séparées par « \n ») → HTML : lignes « - texte » / « • texte » = liste à puces,
     * « 1. texte » = liste numérotée, « ## texte » = titre ; les autres lignes forment un paragraphe (retours à la ligne conservés).
     * Le gras / l'italique (inlineHtml) s'applique ligne par ligne. Seules les balises p, br, ul, ol, li, h3, strong et em peuvent sortir.
     */
    public static function blocksHtml(string $escaped): string
    {
        $out = '';
        $text = [];
        $items = [];
        $list = null;
        $start = 1;
        $flushText = static function () use (&$out, &$text): void {
            if ($text) {
                $out .= '<p>' . implode('<br>', array_map([self::class, 'inlineHtml'], $text)) . '</p>';
                $text = [];
            }
        };
        $flushList = static function () use (&$out, &$list, &$items, &$start): void {
            if ($list !== null && $items) {
                $out .= '<' . $list . ($list === 'ol' && $start !== 1 ? ' start="' . $start . '"' : '') . '>'
                    . implode('', array_map(static fn (string $i): string => '<li>' . self::inlineHtml($i) . '</li>', $items)) . '</' . $list . '>';
            }
            $list = null;
            $items = [];
            $start = 1;
        };
        foreach (explode("\n", $escaped) as $line) {
            if (preg_match('/^(?:[-•]|\*(?=\s))\s+(\S.*)$/u', $line, $m)) {
                $flushText();
                if ($list !== 'ul') { $flushList(); $list = 'ul'; }
                $items[] = $m[1];
            } elseif (preg_match('/^(\d{1,3})[.)]\s+(\S.*)$/u', $line, $m)) {
                $flushText();
                if ($list !== 'ol') { $flushList(); $list = 'ol'; $start = (int) $m[1]; }
                $items[] = $m[2];
            } elseif (preg_match('/^#{1,3}\s+(\S.*)$/u', $line, $m)) {
                $flushText();
                $flushList();
                $out .= '<h3 class="lt-h">' . self::inlineHtml($m[1]) . '</h3>';
            } else {
                $flushList();
                $text[] = $line;
            }
        }
        $flushText();
        $flushList();

        return $out;
    }

    /** Texte sans aucun balisage (puces, numéros, titres, gras, italique) : extraits de la liste. */
    public static function plain(string $text): string
    {
        $t = preg_replace('/^[ ]*(?:#{1,3}\s+|(?:[-•]|\*(?=\s))\s+|\d{1,3}[.)]\s+)/mu', '', $text) ?? $text;

        return self::stripInline($t);
    }

    /** Même balisage, retiré (extraits de la liste : on n'y montre pas les astérisques). */
    public static function stripInline(string $text): string
    {
        $t = preg_replace('/\*\*\*(?=[^\s*])(.+?)(?<=[^\s*])\*\*\*/us', '$1', $text) ?? $text;
        $t = preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/us', '$1', $t) ?? $t;

        return preg_replace('/(?<![*\w])\*(?=[^\s*])(.+?)(?<=[^\s*])\*(?![*\w])/us', '$1', $t) ?? $t;
    }

    /** « 2026-12-07 » → « 7 décembre 2026 » (ou « December 7, 2026 »…). Chaîne vide si la date est invalide. */
    public static function formatDate(string $iso, string $lang): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $iso, $m) !== 1 || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return '';
        }
        $lang = self::lang($lang);
        $month = self::MONTHS[$lang][(int) $m[2] - 1];
        [$y, $d] = [(int) $m[1], (int) $m[3]];

        return match ($lang) {
            'en' => "$month $d, $y",
            'es', 'pt' => "$d de $month de $y",
            'de', 'da', 'no', 'fi', 'cs', 'sk', 'hr' => "$d. $month $y" . ($lang === 'hr' ? '.' : ''),
            'hu' => "$y. $month $d.",
            'ru' => "$d $month $y г.",
            'uk' => "$d $month $y р.",
            'bg' => "$d $month $y г.",
            default => ($d === 1 && $lang === 'fr' ? '1er' : (string) $d) . " $month $y",
        };
    }

    /** Ligne de texte brut : balises et caractères de contrôle retirés, espaces réduits, longueur bornée. */
    public static function line(mixed $v, int $max): string
    {
        $t = preg_replace('#<(script|style)\b.*?</\1\s*>#is', '', (string) $v) ?? '';
        $t = strip_tags($t);
        $t = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $t) ?? '';

        return trim(mb_substr(trim(preg_replace('/\s+/u', ' ', $t) ?? ''), 0, $max));
    }

    /** Texte brut en paragraphes : sauts de ligne conservés (3 maximum de suite), balises retirées, longueur bornée. */
    public static function paragraphs(mixed $v, int $max): string
    {
        $t = preg_replace('#<(script|style)\b.*?</\1\s*>#is', '', (string) $v) ?? '';
        $t = preg_replace('#<\s*br\s*/?>|</p>#i', "\n", $t) ?? '';
        $t = html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $t = str_replace(["\r\n", "\r"], "\n", $t);
        $t = preg_replace('/[^\P{C}\n]+/u', '', $t) ?? '';              // caractères de contrôle (sauf \n)
        $t = preg_replace('/[ \t]+/u', ' ', $t) ?? '';
        $t = preg_replace('/ ?\n ?/', "\n", $t) ?? '';
        $t = preg_replace('/\n{3,}/', "\n\n", $t) ?? '';

        return trim(mb_substr(trim($t), 0, $max));
    }
}
