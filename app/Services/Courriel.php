<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use App\Support\Ui\NotifPrefs;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Email;

/**
 * Tous les e-mails du site ont la même forme (D-096) : un cadre sobre, une version texte, un seul bouton. Ceux que la personne n'a pas
 * demandés elle-même (rappels, annonces, offres) portent un lien de désinscription et l'en-tête « List-Unsubscribe » qu'exigent Gmail et
 * Yahoo ; une personne désinscrite n'en reçoit plus, tandis que ses codes, reçus et réponses du support continuent d'arriver.
 *
 * Contenu : ['titre', 'intro', 'texte' (plusieurs lignes), 'code', 'cites' => [[quand, texte]], 'champs' => [libellé => valeur],
 *            'liste' => [], 'image', 'bouton' => [texte, adresse], 'note', 'pourquoi'].
 */
final class Courriel
{
    /** Type d'envoi facultatif => [préférence, ce que la personne arrête de recevoir]. */
    public const TYPES = [
        'rappels' => ['mail_rappels', 'les rappels par e-mail'],
        'annonces' => ['mail_annonces', 'les annonces par e-mail'],
        'offres' => ['mail_offres', 'les offres d’emploi par e-mail'],
        'jaime' => ['mail_likes', 'les e-mails sur les « j’aime »'],
    ];

    public static function contenu(array $c): Content
    {
        $domaine = (string) preg_replace('/^www\./', '', (string) parse_url(self::site(), PHP_URL_HOST));

        // Signature (D-114) : la même sur tous les e-mails, pour qu'un message du site se reconnaisse d'une arnaque
        return new Content(view: 'emails.message', text: 'emails.message_texte', with: ['c' => $c + ['nom' => Setting::platformName(), 'site' => self::site(),
            'domaine' => $domaine, 'contact' => \App\Support\Ui\Plateforme::email(),
            'prudence' => 'Nous ne demandons jamais votre mot de passe ni votre code secret Mobile Money. Notre seul site est ' . $domaine . '.']]);
    }

    /** Adresse publique du site, même depuis une tâche planifiée. */
    public static function site(string $chemin = ''): string
    {
        return \App\Support\Seo\Referencement::adresse($chemin);
    }

    /**
     * Envoie un e-mail. Renvoie false si la personne s'est désinscrite de ce type d'envoi ou si l'adresse est mauvaise ; lève une exception en cas de panne.
     *
     * @param list<Attachment> $pieces
     */
    public static function envoyer(string $email, string $nom, string $sujet, array $c, string $type = '', int $userId = 0, array $pieces = []): bool
    {
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ($type !== '' && $userId > 0 && ! self::accepte($userId, $type))) {
            return false;
        }
        $sortie = $type !== '' && $userId > 0 ? self::site('desinscription/' . self::jeton($userId, $type)) : '';
        $c += ['sortie' => $sortie];
        Mail::to($email, self::ligne($nom) ?: null)->send(new class(self::ligne($sujet), $c, $pieces) extends \Illuminate\Mail\Mailable {
            public function __construct(private string $sujetLigne, private array $c, private array $pieces)
            {
            }

            public function envelope(): Envelope
            {
                $s = $this->c['sortie'];

                return new Envelope(subject: $this->sujetLigne, using: $s === '' ? [] : [static function (Email $m) use ($s): void {
                    $m->getHeaders()->addTextHeader('List-Unsubscribe', '<' . $s . '>');
                    $m->getHeaders()->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
                }]);
            }

            public function content(): Content
            {
                return Courriel::contenu($this->c);
            }

            public function attachments(): array
            {
                return $this->pieces;
            }
        });

        return true;
    }

    public static function accepte(int $userId, string $type): bool
    {
        // visiteur sans compte (D-040) : son adresse est inventée, un envoi reviendrait en erreur et abîmerait la réputation du site
        return (int) DB::table('users')->where('id', $userId)->value('is_guest') !== 1 && (NotifPrefs::lire($userId)[self::TYPES[$type][0]] ?? true) === true;
    }

    /** Lien personnel : il n'arrête que ce type d'envoi, pour ce compte, sans connexion. */
    public static function jeton(int $userId, string $type): string
    {
        return $type . '-' . $userId . '-' . substr(hash_hmac('sha256', "desinscription|$type|$userId", (string) config('app.key')), 0, 32);
    }

    /** @return array{0:int,1:string}|null compte et type, ou null si le lien n'est pas de nous */
    public static function lireJeton(string $jeton): ?array
    {
        return preg_match('/^([a-z]+)-(\d{1,10})-[0-9a-f]{32}$/', $jeton, $m) && isset(self::TYPES[$m[1]]) && hash_equals(self::jeton((int) $m[2], $m[1]), $jeton)
            && DB::table('users')->where('id', (int) $m[2])->exists() ? [(int) $m[2], $m[1]] : null;
    }

    /**
     * Prévient la personne d'un changement sensible sur son compte, après la réponse : si ce n'est pas elle, elle le sait aussitôt.
     * @param string $email adresse à prévenir (l'ANCIENNE quand c'est l'adresse qui change)
     */
    public static function alerteCompte(string $email, string $nom, string $quoi, string $detail = ''): void
    {
        $quand = \App\Support\Heure::date('d/m/Y à H:i');
        \Illuminate\Support\defer(static fn () => rescue(static fn () => self::envoyer($email, $nom, $quoi, ['titre' => $quoi,
            'champs' => ['Quand' => $quand . ' (heure de Cotonou)', 'Détail' => $detail],
            'texte' => 'Si c’est vous, il n’y a rien à faire. Sinon, changez votre mot de passe tout de suite et écrivez au support.',
            'bouton' => ['Changer mon mot de passe', self::site('forgot-password')]])));
    }

    public static function prenom(string $nom): string
    {
        return explode(' ', trim($nom))[0];
    }

    private static function ligne(string $s): string
    {
        return trim((string) preg_replace('/[\r\n\t]+/', ' ', $s));
    }
}
