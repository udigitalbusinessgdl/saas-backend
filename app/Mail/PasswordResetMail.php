<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Correo de reset de contraseña enviado SIEMPRE desde el mailer del SISTEMA
 * (Udigital). El tenant SMTP no se usa aquí — para super-admins no aplica
 * tenant, y para tenant users el SMTP del tenant podría estar mal configurado.
 * Mantener un solo path simplifica troubleshooting.
 */
class PasswordResetMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $resetUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Restablece tu contraseña — '.config('app.name'),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.auth.password-reset');
    }
}
