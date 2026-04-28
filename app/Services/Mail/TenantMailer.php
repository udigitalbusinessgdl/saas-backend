<?php

namespace App\Services\Mail;

use App\Models\Tenant;
use App\Models\TenantSmtpCredential;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Symfony\Component\Mailer\Transport;

/**
 * Envía emails usando las credenciales SMTP del tenant.
 *
 * Cada llamada construye un mailer dinámico con las creds del tenant. No
 * tocamos config global de Laravel, así que no afecta otros tenants ni el
 * mailer de testing.
 *
 * Si el tenant no tiene SMTP configurado (o disabled), tira excepción.
 * El caller decide si silenciarla (Order emails) o propagarla (test connection).
 */
class TenantMailer
{
    public function send(Tenant $tenant, string $to, Mailable $mailable): void
    {
        $creds = $this->credsFor($tenant);

        $config = [
            'transport'  => 'smtp',
            'host'       => $creds->host,
            'port'       => $creds->port,
            'encryption' => $creds->encryption !== '' ? $creds->encryption : null,
            'username'   => $creds->username,
            'password'   => $creds->password,
            'timeout'    => 15,
            'from'       => [
                'address' => $creds->from_address,
                'name'    => $creds->from_name ?? $tenant->name,
            ],
        ];

        // Registrar mailer custom para este send. Laravel mantiene un Manager
        // de mailers; aquí inyectamos uno temporal con las creds del tenant.
        /** @var MailManager $manager */
        $manager = app('mail.manager');
        $manager->purge('tenant_dynamic');
        config(['mail.mailers.tenant_dynamic' => $config]);

        Mail::mailer('tenant_dynamic')->to($to)->send($mailable);
    }

    /**
     * Test connection: intenta SMTP handshake con las creds dadas sin enviar
     * un email real. Útil para validar al guardar en el módulo Integraciones.
     *
     * @throws \RuntimeException si la conexión falla
     */
    public function testConnection(array $credsArray): void
    {
        $dsn = sprintf(
            'smtp://%s:%s@%s:%d',
            urlencode($credsArray['username']),
            urlencode($credsArray['password']),
            $credsArray['host'],
            (int) $credsArray['port']
        );

        try {
            $transport = Transport::fromDsn($dsn);
            $transport->start();
            $transport->stop();
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo conectar al SMTP: '.$e->getMessage(), previous: $e);
        }
    }

    private function credsFor(Tenant $tenant): TenantSmtpCredential
    {
        $creds = TenantSmtpCredential::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->first();

        if (! $creds || ! $creds->enabled) {
            throw new RuntimeException("Tenant {$tenant->slug} sin SMTP configurado o deshabilitado.");
        }

        return $creds;
    }
}
