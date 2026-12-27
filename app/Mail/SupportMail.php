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
        return new Envelope(subject: $this->mode === 'to_user'
            ? 'Le support vous a répondu'
            : str_replace(["\r", "\n"], ' ', 'Message au support : ' . $this->fromUser));
    }

    public function content(): Content
    {
        $moi = $this->mode === 'to_user';

        return \App\Services\Courriel::contenu(['titre' => $moi ? 'Le support vous a répondu' : 'Nouveau message au support',
            'intro' => $moi ? 'Bonjour ' . \App\Services\Courriel::prenom($this->recipientName) . ', voici la réponse à votre demande.' : $this->fromUser . ' attend une réponse.',
            'cites' => array_map(fn ($m) => [$m['time'], $m['text']], $this->messages), 'bouton' => [$moi ? 'Voir et répondre' : 'Répondre', $this->actionUrl],
            'note' => 'Pour répondre, utilisez le bouton : votre message arrive directement au support.',
            'pourquoi' => $moi ? 'Vous recevez cet e-mail parce que vous avez écrit au support.' : 'Vous recevez cet e-mail parce que vous répondez au support.']);
    }
}
