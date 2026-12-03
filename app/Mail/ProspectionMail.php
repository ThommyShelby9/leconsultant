<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/** Présentation du Consultant à une entreprise des marchés publics (prospection, 02/12/2026). */
class ProspectionMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param object[] $apercu quelques offres ouvertes (avec autName) */
    public function __construct(public object $prospect, public array $apercu, public int $total, public bool $relance,
        public string $urlEssai, public string $urlStop) {}

    public function envelope(): Envelope
    {
        $nom = $this->prospect->raison_sociale;
        return new Envelope(
            from: new Address((string) config('prospection.from'), (string) config('prospection.from_nom')),
            replyTo: array_filter([config('legal.editeur.email') ? new Address((string) config('legal.editeur.email'), 'Le Consultant') : null]),
            subject: $this->relance ? "{$nom} : {$this->total} appels d'offres ouverts en ce moment au Bénin"
                : "{$nom} : recevez chaque matin les appels d'offres du Bénin",
            tags: ['prospection'], // regroupées dans les statistiques Brevo
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<' . $this->urlStop . '>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.prospection');
    }
}
