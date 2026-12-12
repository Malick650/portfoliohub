<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Courriels du support : réponse de l'équipe à l'utilisateur, ou nouveau message d'un utilisateur aux admins. */
class SupportMail extends Mailable
{
    public function __construct(public string $mode, public string $recipientName, public array $messages, public string $actionUrl, public ?string $fromUser = null)
    {
    }

    public function envelope(): Envelope
    {
        $app = \App\Models\Setting::platformName();

        return new Envelope(subject: $this->mode === 'to_user'
            ? "[{$app}] Le support vous a répondu"
            : "[{$app}] Nouveau message de {$this->fromUser} — Support");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.support');
    }
}
