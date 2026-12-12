<?php

namespace PHPMailer\PHPMailer;

use Illuminate\Support\Facades\Mail;

/**
 * Compatibilité : les scripts hérités (diffusion, support) utilisent l'API de PHPMailer.
 * Cette classe en reprend la surface utile mais envoie via le système de courriel de Laravel
 * (réglages MAIL_* du .env). Les paramètres SMTP posés par les scripts sont ignorés volontairement.
 */
class Exception extends \Exception
{
}

class SMTP
{
    public const DEBUG_OFF = 0;
}

class PHPMailer
{
    public const ENCRYPTION_STARTTLS = 'tls';
    public const ENCRYPTION_SMTPS = 'ssl';

    public string $Host = '';
    public string $Username = '';
    public string $Password = '';
    public $SMTPAuth = true;
    public $SMTPSecure = '';
    public $Port = 587;
    public $SMTPDebug = 0;
    public string $CharSet = 'UTF-8';
    public string $Subject = '';
    public string $Body = '';
    public string $AltBody = '';
    public string $ErrorInfo = '';
    public array $SMTPOptions = [];

    private array $to = [];
    private array $replyTo = [];
    private array $attachments = [];
    private ?array $from = null;
    private bool $html = false;

    public function __construct(private bool $exceptions = false)
    {
    }

    public function isSMTP(): void
    {
    }

    public function isHTML(bool $html = true): void
    {
        $this->html = $html;
    }

    public function setFrom(string $address, string $name = '', bool $auto = true): bool
    {
        $this->from = [$address, $name];

        return true;
    }

    public function addAddress(string $address, string $name = ''): bool
    {
        if (! filter_var($address, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $this->to[] = [$address, str_replace(["\r", "\n"], ' ', $name)];

        return true;
    }

    public function addReplyTo(string $address, string $name = ''): bool
    {
        if (! filter_var($address, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $this->replyTo[] = [$address, str_replace(["\r", "\n"], ' ', $name)];

        return true;
    }

    public function addAttachment(string $path, string $name = ''): bool
    {
        if (! is_file($path)) {
            return false;
        }
        $this->attachments[] = [$path, $name];

        return true;
    }

    public function clearAddresses(): void
    {
        $this->to = [];
    }

    public function clearAttachments(): void
    {
        $this->attachments = [];
    }

    public function send(): bool
    {
        try {
            if (! $this->to) {
                throw new Exception('Aucun destinataire.');
            }
            $subject = str_replace(["\r", "\n"], ' ', $this->Subject);
            $body = $this->Body;
            $alt = $this->AltBody;
            $html = $this->html;

            Mail::send([], [], function ($m) use ($subject, $body, $alt, $html) {
                $m->subject($subject);
                foreach ($this->to as [$a, $n]) {
                    $m->to($a, $n ?: null);
                }
                foreach ($this->replyTo as [$a, $n]) {
                    $m->replyTo($a, $n ?: null);
                }
                if ($this->from) {
                    $m->from($this->from[0], $this->from[1] ?: null);
                }
                $html ? $m->html($body) : $m->text($body);
                if ($html && $alt !== '') {
                    $m->text($alt);
                }
                foreach ($this->attachments as [$p, $n]) {
                    $m->attach($p, array_filter(['as' => $n ?: null]));
                }
            });

            return true;
        } catch (\Throwable $e) {
            $this->ErrorInfo = $e->getMessage();
            if ($this->exceptions) {
                throw new Exception($e->getMessage());
            }

            return false;
        }
    }
}
