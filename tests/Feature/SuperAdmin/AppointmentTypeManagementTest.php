<?php

namespace Tests\Feature\SuperAdmin;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\AppointmentType;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentTypeManagementTest extends TestCase
{
    use RefreshDatabase;

    private function basePayload(array $overrides = []): array
    {
        return array_merge([
            'slug'           => 'consult',
            'label'          => 'Asesoría',
            'singular_label' => 'asesoría',
            'plural_label'   => 'asesorías',
            'description'    => null,
            'attributes_schema' => [
                [
                    'key'          => 'modality',
                    'label'        => 'Modalidad',
                    'type'         => 'select',
                    'required'     => '1',
                    'options_text' => "video:Videollamada\nin_person:Presencial",
                ],
            ],
        ], $overrides);
    }

    public function test_super_admin_can_create_an_appointment_type(): void
    {
        $superAdmin = $this->superAdminUser();

        $this->actingAs($superAdmin)
            ->post(route('super-admin.appointment-types.store'), $this->basePayload())
            ->assertRedirect(route('super-admin.appointment-types.index'));

        $type = AppointmentType::where('slug', 'consult')->first();
        $this->assertNotNull($type);
        $this->assertSame('modality', $type->attributes_schema[0]['key']);
    }

    public function test_reserved_key_requested_at_is_rejected(): void
    {
        $superAdmin = $this->superAdminUser();

        $payload = $this->basePayload([
            'attributes_schema' => [
                [
                    'key'      => 'requested_at', // reservado en appointments
                    'label'    => 'Fecha',
                    'type'     => 'date',
                    'required' => '0',
                ],
            ],
        ]);

        $this->actingAs($superAdmin)
            ->post(route('super-admin.appointment-types.store'), $payload)
            ->assertSessionHasErrors('attributes_schema.0.key');
    }

    public function test_cannot_unassign_appointment_type_from_tenant_with_appointments(): void
    {
        $superAdmin = $this->superAdminUser();
        $type       = AppointmentType::create([
            'slug'              => 'consult',
            'label'             => 'Asesoría',
            'singular_label'    => 'asesoría',
            'plural_label'      => 'asesorías',
            'attributes_schema' => [],
        ]);

        $tenant = Tenant::factory()->create();
        $tenant->appointmentTypes()->attach($type->id);
        app()->instance('tenant', $tenant);

        Appointment::factory()->create([
            'appointment_type_id' => $type->id,
        ]);

        $response = $this->actingAs($superAdmin)
            ->put(route('super-admin.tenants.update', $tenant), [
                'slug'                => $tenant->slug,
                'name'                => $tenant->name,
                'status'              => 'active',
                'primary_color'       => $tenant->primary_color,
                'accent_color'        => $tenant->accent_color,
                'default_currency'    => 'MXN',
                'enabled_modules'     => ['appointments'],
                'appointment_type_id' => null,
            ]);

        $response->assertSessionHasErrors('appointment_type_id');
        $this->assertTrue($tenant->appointmentTypes()->where('appointment_types.id', $type->id)->exists());
    }
}
