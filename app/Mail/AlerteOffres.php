<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** E-mail d'alerte : les nouvelles offres qui correspondent aux alertes d'un client, en un seul message. */
class AlerteOffres extends Mailable
{
    use Queueable, SerializesModels;

    /** @param object $user ligne users ; @param object[] $offres lignes offres (avec autName) */
    public function __construct(public object $user, public array $offres) {}

    public function envelope(): Envelope
    {
        $n = count($this->offres);
        return new Envelope(subject: $n > 1 ? "{$n} nouveaux appels d'offres pour vous" : 'Nouvel appel d\'offres : ' . mb_strimwidth($this->offres[0]->titre, 0, 70, '…'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.alerte-offres');
    }
}
