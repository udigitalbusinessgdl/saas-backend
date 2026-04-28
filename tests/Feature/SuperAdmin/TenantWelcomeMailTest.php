<?php

namespace Tests\Feature\SuperAdmin;

use App\Mail\TenantWelcomeMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Verifica que SIEMPRE se envía correo de bienvenida al admin del tenant
 * recién creado, con o sin password incluida según el modo elegido por el
 * super-admin.
 */
class TenantWelcomeMailTest extends TestCase
{
    use RefreshDatabase;

    private function basePayload(array $overrides = []): array
    {
        return array_merge([
            'slug'                => 'welcome-bakery',
            'name'                => 'Welcome Bakery',
            'status'              => 'active',
            'primary_color'       => '#7c2d12',
            'accent_color'        => '#f59e0b',
            'admin_name'          => 'Maria',
            'admin_email'         => 'maria@welcome.test',
            'admin_password_mode' => 'generate',
        ], $overrides);
    }

    public function test_welcome_mail_includes_generated_password_when_mode_is_generate(): void
    {
        Mail::fake();
        $superAdmin = $this->superAdminUser();

        $this->actingAs($superAdmin)
            ->post(route('super-admin.tenants.store'), $this->basePayload());

        Mail::assertSent(TenantWelcomeMail::class, function (TenantWelcomeMail $mail) {
            return $mail->hasTo('maria@welcome.test')
                && $mail->generatedPassword !== null
                && strlen($mail->generatedPassword) >= 12;
        });
    }

    public function test_welcome_mail_omits_password_when_mode_is_manual(): void
    {
        Mail::fake();
        $superAdmin = $this->superAdminUser();

        $this->actingAs($superAdmin)
            ->post(route('super-admin.tenants.store'), $this->basePayload([
                'slug'                       => 'manual-bakery',
                'admin_email'                => 'pedro@manual.test',
                'admin_password_mode'        => 'manual',
                'admin_password'             => 'set-by-hand-123',
                'admin_password_confirmation'=> 'set-by-hand-123',
            ]));

        Mail::assertSent(TenantWelcomeMail::class, function (TenantWelcomeMail $mail) {
            return $mail->hasTo('pedro@manual.test')
                && $mail->generatedPassword === null;
        });
    }
}
