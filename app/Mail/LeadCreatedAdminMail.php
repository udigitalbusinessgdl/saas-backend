<?php

namespace App\Mail;

use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Notificación al admin del tenant: nuevo lead capturado.
 * Se envía via TenantMailer (SMTP del propio tenant).
 */
class LeadCreatedAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Lead $lead,
        public string $adminUrl,
    ) {}

    public function envelope(): Envelope
    {
        $product = $this->lead->product?->esTranslation?->name;
        $subject = $product
            ? "Nuevo lead: {$this->lead->name} – {$product}"
            : "Nuevo lead: {$this->lead->name}";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.leads.created-admin');
    }
}
