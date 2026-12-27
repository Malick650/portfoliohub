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
            ? $this->code . ' est votre code pour changer de mot de passe'
            : $this->code . ' est votre code de vérification');
    }

    public function content(): Content
    {
        $reset = $this->purpose === 'reset';

        return \App\Services\Courriel::contenu(['titre' => $reset ? 'Choisissez un nouveau mot de passe' : 'Confirmez votre adresse',
            'intro' => $reset ? 'Voici le code à recopier sur le site pour changer votre mot de passe.' : 'Voici le code à recopier sur le site pour terminer votre inscription.',
            'code' => $this->code, 'note' => 'Il est valable ' . $this->minutes . ' minutes. Ne le donnez à personne : nous ne vous le demanderons jamais.'
                . ($reset ? ' Si vous n’avez rien demandé, ignorez cet e-mail, votre mot de passe ne change pas.' : ''),
            'pourquoi' => 'Cet e-mail a été envoyé parce que quelqu’un a saisi votre adresse sur notre site.']);
    }
}
