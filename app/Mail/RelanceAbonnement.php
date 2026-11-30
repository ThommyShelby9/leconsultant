<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Relance d'un inscrit sans abonnement : aperçu des offres ouvertes qui correspondent à ses alertes. */
class RelanceAbonnement extends Mailable
{
    use Queueable, SerializesModels;

    /** @param object[] $apercu quelques offres (avec autName) ; $total offres ouvertes correspondantes */
    public function __construct(public object $user, public array $apercu, public int $total, public int $numero,
        public ?int $prixMin, public string $urlAbonner, public string $urlStop) {}

    public function envelope(): Envelope
    {
        $sujet = $this->total > 1
            ? "{$this->total} appels d'offres correspondent à votre alerte"
            : "Un appel d'offres correspond à votre alerte";
        return new Envelope(subject: $this->numero > 1 ? "Toujours ouverts : " . lcfirst($sujet) : $sujet);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.relance-abonnement');
    }
}
