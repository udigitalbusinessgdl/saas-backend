<?php

namespace App\Services\Crm;

use App\Mail\AppointmentRequestedAdminMail;
use App\Mail\AppointmentRequestedClientMail;
use App\Mail\LeadCreatedAdminMail;
use App\Mail\LeadCreatedClientMail;
use App\Models\Appointment;
use App\Models\Lead;
use App\Models\Tenant;
use App\Models\TenantSmtpCredential;
use App\Services\Mail\TenantMailer;
use Illuminate\Support\Facades\Log;

/**
 * Envía las notificaciones de leads y citas. Encapsula el manejo de errores
 * para que la creación del registro NO falle si el SMTP del tenant no está
 * configurado o falla — solo se loggea warning.
 *
 * El destino del correo al admin es la `from_address` del SMTP del tenant
 * (decisión cerrada en el sprint: el tenant ya configuró ese buzón como
 * remitente y se asume que él también lo lee).
 */
class CrmNotifier
{
    public function __construct(private readonly TenantMailer $mailer) {}

    public function notifyLeadCreated(Lead $lead): void
    {
        $tenant = $lead->tenant ?? Tenant::find($lead->tenant_id);
        if (! $tenant) {
            return;
        }

        $adminUrl = route('admin.leads.show', $lead->id);

        // 1. Aviso al admin del tenant (a la from_address del SMTP).
        $this->safeSend(
            tenant: $tenant,
            to: $this->adminInbox($tenant),
            mailable: new LeadCreatedAdminMail($lead, $adminUrl),
            context: ['lead_id' => $lead->id, 'kind' => 'admin_lead'],
        );

        // 2. Confirmación al cliente.
        $this->safeSend(
            tenant: $tenant,
            to: $lead->email,
            mailable: new LeadCreatedClientMail($lead, $tenant),
            context: ['lead_id' => $lead->id, 'kind' => 'client_lead'],
        );
    }

    public function notifyAppointmentRequested(Appointment $appointment): void
    {
        $tenant = $appointment->tenant ?? Tenant::find($appointment->tenant_id);
        if (! $tenant) {
            return;
        }

        $adminUrl = route('admin.appointments.show', $appointment->id);

        $this->safeSend(
            tenant: $tenant,
            to: $this->adminInbox($tenant),
            mailable: new AppointmentRequestedAdminMail($appointment, $adminUrl),
            context: ['appointment_id' => $appointment->id, 'kind' => 'admin_appointment'],
        );

        $this->safeSend(
            tenant: $tenant,
            to: $appointment->email,
            mailable: new AppointmentRequestedClientMail($appointment, $tenant),
            context: ['appointment_id' => $appointment->id, 'kind' => 'client_appointment'],
        );
    }

    /**
     * Resuelve el buzón al que llegan notificaciones del admin del tenant.
     * Decisión: la `from_address` del SMTP que el tenant configuró. Si no
     * tiene SMTP, devolvemos null y safeSend hace no-op + log warning.
     */
    private function adminInbox(Tenant $tenant): ?string
    {
        $creds = TenantSmtpCredential::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->first();

        return $creds?->from_address;
    }

    /**
     * Wrapper try/catch para que cualquier fallo en el SMTP del tenant no
     * tumbe la creación del registro. Solo se loggea como warning.
     */
    private function safeSend(Tenant $tenant, ?string $to, $mailable, array $context): void
    {
        if (! $to) {
            Log::warning('CrmNotifier: destinatario vacío, se omite envío', $context + [
                'tenant_id' => $tenant->id,
            ]);
            return;
        }

        try {
            $this->mailer->send($tenant, $to, $mailable);
        } catch (\Throwable $e) {
            Log::warning('CrmNotifier: fallo al enviar correo', $context + [
                'tenant_id' => $tenant->id,
                'to'        => $to,
                'error'     => $e->getMessage(),
            ]);
        }
    }
}
