<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Address;

/** Message d'un visiteur (formulaire de contact / newsletter) transmis au propriétaire du portfolio. Tout est échappé à l'affichage. */
class PortfolioVisitorMail extends Mailable
{
    public function __construct(public string $kind, public array $fields, private string $replyEmail, private string $replyName = '')
    {
    }

    public function envelope(): Envelope
    {
        $service = trim((string) ($this->fields['Service'] ?? ''));
        $subject = $this->kind === 'newsletter'
            ? 'Nouvel abonnement newsletter sur votre portfolio'
            : 'Nouveau message depuis votre portfolio' . ($service !== '' ? ' — ' . $service : '');

        return new Envelope(subject: str_replace(["\r", "\n"], ' ', $subject), replyTo: [new Address($this->replyEmail, str_replace(["\r", "\n"], ' ', $this->replyName))]);
    }

    public function content(): Content
    {
        $lettre = $this->kind === 'newsletter';

        return \App\Services\Courriel::contenu(['titre' => $lettre ? 'Un visiteur veut suivre vos nouvelles' : 'Un visiteur vous a écrit', 'champs' => $this->fields,
            'note' => 'Répondez directement à cet e-mail pour écrire à cette personne. Le message vient d’un formulaire public : vérifiez qui vous écrit avant de donner des informations.',
            'pourquoi' => 'Vous recevez cet e-mail parce que votre portfolio est en ligne avec un formulaire de contact.']);
    }
}
