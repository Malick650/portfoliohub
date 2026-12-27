<?php

namespace App\Support\Ui;

use App\Models\Setting;

/**
 * Identité publique de la plateforme (D-066) : logo, WhatsApp, réseaux sociaux, section « Suivez-nous » de l'accueil.
 * Réglée dans Administration › Paramètres : logo et nom dans Général, le reste dans Réseaux et contact. Un réseau sans adresse n'apparaît nulle part.
 */
class Plateforme
{
    /** Réseaux : clé => [nom, couleur, sites acceptés, exemple, tracé de l'icône (24 × 24)]. L'ordre est celui de l'affichage. */
    public const RESEAUX = [
        'facebook'  => ['Facebook', '#1877f2', ['facebook.com', 'fb.com', 'fb.me'], 'https://facebook.com/votre-page', 'M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z'],
        'instagram' => ['Instagram', '#e1306c', ['instagram.com'], 'https://instagram.com/votre-compte', 'M7 0h10a7 7 0 017 7v10a7 7 0 01-7 7H7a7 7 0 01-7-7V7a7 7 0 017-7zm0 2.2A4.8 4.8 0 002.2 7v10A4.8 4.8 0 007 21.8h10a4.8 4.8 0 004.8-4.8V7A4.8 4.8 0 0017 2.2H7zM12 5.9a6.1 6.1 0 110 12.2 6.1 6.1 0 010-12.2zm0 2.2a3.9 3.9 0 100 7.8 3.9 3.9 0 000-7.8zm6.4-3.7a1.45 1.45 0 110 2.9 1.45 1.45 0 010-2.9z'],
        'youtube'   => ['YouTube', '#ff0000', ['youtube.com', 'youtu.be'], 'https://youtube.com/@votre-chaine', 'M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z'],
        'tiktok'    => ['TikTok', '#000000', ['tiktok.com'], 'https://tiktok.com/@votre-compte', 'M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z'],
        'linkedin'  => ['LinkedIn', '#0a66c2', ['linkedin.com'], 'https://linkedin.com/company/votre-entreprise', 'M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 0 1-2.063-2.065 2.064 2.064 0 1 1 2.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z'],
        'x'         => ['X (Twitter)', '#000000', ['x.com', 'twitter.com'], 'https://x.com/votre-compte', 'M18.901 1.153h3.68l-8.04 9.19L24 22.846h-7.406l-5.8-7.584-6.638 7.584H.474l8.6-9.83L0 1.154h7.594l5.243 6.932ZM17.61 20.644h2.039L6.486 3.24H4.298Z'],
        'telegram'  => ['Telegram', '#26a5e4', ['t.me', 'telegram.me'], 'https://t.me/votre-canal', 'M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z'],
    ];

    private const WHATSAPP = 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z';

    private static function lire(string $cle): string
    {
        try {
            return trim((string) Setting::value($cle, ''));
        } catch (\Throwable) {
            return '';   // base indisponible : la page s'affiche quand même
        }
    }

    /** Adresse du logo enregistré, ou null. */
    public static function logo(): ?string
    {
        $v = self::lire('platform_logo');

        return preg_match('#^uploads/plateforme/[A-Za-z0-9_\-]+\.(png|jpe?g|webp|gif|avif)$#', $v) ? rtrim(defined('BASE_PATH') ? (string) BASE_PATH : '', '/') . '/' . $v : null;
    }

    /** Contenu de la pastille de marque : le logo de l'administration, sinon le logo d'origine. Jamais un dessin recoloré (D-105). */
    public static function symbole(): string
    {
        return '<img src="' . e(self::logo() ?? \App\Services\Marque::url('icone-192.png')) . '" alt="" style="display:block;width:100%;height:100%;max-width:none;object-fit:contain;background:#fff;border-radius:inherit">';
    }

    /** Réseaux renseignés : [['cle', 'nom', 'couleur', 'url'], …]. */
    public static function reseaux(): array
    {
        $r = [];
        foreach (self::RESEAUX as $cle => [$nom, $couleur]) {
            $url = self::lire('social_' . $cle);
            if ($url !== '' && self::adresse($cle, $url) !== null) {
                $r[] = ['cle' => $cle, 'nom' => $nom, 'couleur' => $couleur, 'url' => $url];
            }
        }

        return $r;
    }

    /** Lien WhatsApp, ou null. */
    public static function whatsapp(): ?string
    {
        $n = preg_replace('/\D/', '', self::lire('social_whatsapp'));

        return strlen($n) >= 8 ? 'https://wa.me/' . $n : null;
    }

    /** E-mail de contact public, ou null. */
    public static function email(): ?string
    {
        $m = self::lire('contact_email');

        return filter_var($m, FILTER_VALIDATE_EMAIL) ? $m : null;
    }

    /** « par e-mail à … » pour les pages légales ; vide tant qu'aucune adresse n'est réglée. */
    public static function phraseEmail(): string
    {
        $m = self::email();

        return $m === null ? '' : ' ou par e-mail à <a href="mailto:' . e($m) . '">' . e($m) . '</a>';
    }

    public static function icone(string $cle, int $taille = 20): string
    {
        $d = $cle === 'whatsapp' ? self::WHATSAPP : (self::RESEAUX[$cle][4] ?? '');

        return '<svg viewBox="0 0 24 24" width="' . $taille . '" height="' . $taille . '" fill="currentColor" fill-rule="evenodd" aria-hidden="true"><path d="' . $d . '"/></svg>';
    }

    /** Rangée d'icônes rondes blanches (pied de page, section « Suivez-nous ») ; vide si rien n'est renseigné. */
    public static function rangee(bool $avecWhatsapp = false): string
    {
        $l = self::reseaux();
        if ($avecWhatsapp && ($w = self::whatsapp())) {
            array_unshift($l, ['cle' => 'whatsapp', 'nom' => 'WhatsApp', 'couleur' => '#25d366', 'url' => $w]);
        }
        if (! $l) {
            return '';
        }
        $h = '';
        foreach ($l as $r) {
            $h .= '<a href="' . e($r['url']) . '" target="_blank" rel="noopener" aria-label="' . e($r['nom']) . '" title="' . e($r['nom']) . '" style="display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:50%;background:#fff;color:' . $r['couleur'] . '">' . self::icone($r['cle']) . '</a>';
        }

        return '<div class="ph-reseaux" style="display:flex;flex-wrap:wrap;gap:10px">' . $h . '</div>';
    }

    /** Titre et texte de la section « Suivez-nous », ou null si elle est masquée ou n'a rien à montrer. */
    public static function suivez(): ?array
    {
        if (self::lire('suivez_masquer') === '1' || (! self::reseaux() && self::whatsapp() === null)) {
            return null;
        }

        return ['titre' => self::lire('suivez_titre') ?: self::titreParDefaut(), 'texte' => self::lire('suivez_texte') ?: self::texteParDefaut()];
    }

    public static function titreParDefaut(): string
    {
        return 'Suivez ' . Setting::platformName();
    }

    public static function texteParDefaut(): string
    {
        return "Retrouvez nos offres d'emploi, nos conseils et nos nouveautés sur nos réseaux sociaux. Abonnez-vous, partagez nos contenus et restez connectés à l'univers " . Setting::platformName() . '.';
    }

    /** Adresse d'un réseau, complétée et vérifiée (https, bon site) ; null si elle ne convient pas. */
    public static function adresse(string $cle, string $v): ?string
    {
        $v = trim($v);
        if (! isset(self::RESEAUX[$cle]) || $v === '' || strlen($v) > 300) {
            return null;
        }
        if (! preg_match('#^[a-z][a-z0-9+.\-]*:#i', $v)) {
            $v = 'https://' . ltrim($v, '/');
        }
        $v = preg_replace('#^http://#i', 'https://', $v);
        $h = strtolower((string) parse_url($v, PHP_URL_HOST));
        if (! filter_var($v, FILTER_VALIDATE_URL) || ! str_starts_with(strtolower($v), 'https://')) {
            return null;
        }
        foreach (self::RESEAUX[$cle][2] as $site) {
            if ($h === $site || str_ends_with($h, '.' . $site)) {
                return $v;
            }
        }

        return null;
    }

    /**
     * Enregistre le formulaire « Réseaux et contact ». Renvoie la liste des erreurs ; vide = tout est enregistré.
     *
     * @return array<int,string>
     */
    public static function enregistrer(array $post): array
    {
        $err = [];
        $val = [
            'suivez_titre' => mb_substr(trim((string) ($post['suivez_titre'] ?? '')), 0, 80),
            'suivez_texte' => mb_substr(trim((string) ($post['suivez_texte'] ?? '')), 0, 400),
            'suivez_masquer' => isset($post['suivez_afficher']) ? '0' : '1',
        ];
        $m = trim((string) ($post['contact_email'] ?? ''));
        if ($m !== '' && (strlen($m) > 190 || ! filter_var($m, FILTER_VALIDATE_EMAIL))) {
            $err[] = 'E-mail de contact : cette adresse n’est pas complète. Exemple : contact@votre-site.com';
        }
        $val['contact_email'] = $m;
        $w = trim((string) ($post['social_whatsapp'] ?? ''));
        $n = preg_replace('/\D/', '', $w);
        if ($w !== '' && (strlen($n) < 8 || strlen($n) > 15)) {
            $err[] = 'WhatsApp : écrivez le numéro avec l’indicatif du pays, par exemple +229 01 00 00 00 00.';
        }
        $val['social_whatsapp'] = $w === '' ? '' : '+' . $n;
        foreach (self::RESEAUX as $cle => $r) {
            $v = trim((string) ($post['social_' . $cle] ?? ''));
            $a = $v === '' ? '' : self::adresse($cle, $v);
            if ($a === null) {
                $err[] = $r[0] . ' : cette adresse ne mène pas à ' . $r[0] . '. Exemple : ' . $r[3];
            }
            $val['social_' . $cle] = (string) $a;
        }
        if ($err) {
            return $err;
        }
        foreach ($val as $cle => $v) {
            Setting::put($cle, $v);
        }

        return [];
    }

    /** Enregistre ou retire le logo (Paramètres › Général, à côté du nom). Renvoie l'erreur, ou une chaîne vide. */
    public static function enregistrerLogo(?\Illuminate\Http\UploadedFile $logo, bool $retirer): string
    {
        if (! $logo) {
            if ($retirer) {
                Setting::put('platform_logo', '');
            }

            return '';
        }
        $err = 'Logo : choisissez une image PNG, JPG ou WebP de 3 Mo au maximum.';
        if (! $logo->isValid() || $logo->getSize() > 3 * 1024 * 1024 || ! str_starts_with((string) (new \finfo(FILEINFO_MIME_TYPE))->file($logo->getRealPath()), 'image/')) {
            return $err;
        }
        $f = app(\App\Services\MediaStore::class)->saveUpload($logo, 'plateforme', 'logo');
        if (! isset($f['path'])) {
            return $err;
        }
        Setting::put('platform_logo', $f['path']);

        return '';
    }
}
