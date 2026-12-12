<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OtpMail extends Mailable
{
    public function __construct(public string $code, public string $purpose = 'verify', public int $minutes = 15)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->purpose === 'reset'
            ? 'Code de réinitialisation de votre mot de passe'
            : 'Votre code de vérification');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.otp');
    }
}
