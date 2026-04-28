<?php

namespace App\Mail;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Bienvenida al admin del tenant recién creado.
 *
 * Se envía vía mailer DEL SISTEMA (Udigital, no del tenant). Si la password
 * fue autogenerada, va incluida en el correo con recomendación de cambiarla.
 * Si fue manual, solo se envía URL de acceso — la password ya la conoce
 * quien creó la cuenta y se la pasó al admin por el medio que prefiera.
 */
class TenantWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Tenant $tenant,
        public User $adminUser,
        public ?string $generatedPassword,
        public string $loginUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Bienvenido a '.$this->tenant->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.tenant.welcome',
        );
    }
}
