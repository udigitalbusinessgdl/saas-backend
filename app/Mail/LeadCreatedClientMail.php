<?php

namespace App\Mail;

use App\Models\Lead;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Confirmación al cliente que envió el lead. Mensaje corto: "recibimos tu
 * solicitud, te contactaremos pronto". Se envía via TenantMailer.
 */
class LeadCreatedClientMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Lead $lead,
        public Tenant $tenant,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Recibimos tu solicitud — {$this->tenant->name}",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.leads.created-client');
    }
}
