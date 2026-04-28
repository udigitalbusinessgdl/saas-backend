<?php

namespace Tests\Feature\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\LeadStatus;
use App\Models\Appointment;
use App\Models\Lead;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrmAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_leads_filtered_by_status(): void
    {
        $tenant = Tenant::factory()->withModules(['leads'])->create();
        $this->actingAsTenantUser('admin', $tenant);

        Lead::factory()->create(['tenant_id' => $tenant->id, 'status' => LeadStatus::New_, 'name' => 'Ana']);
        Lead::factory()->create(['tenant_id' => $tenant->id, 'status' => LeadStatus::Contacted, 'name' => 'Luis']);

        $this->get(route('admin.leads.index', ['status' => 'new']))
            ->assertOk()
            ->assertSee('Ana')
            ->assertDontSee('Luis');
    }

    public function test_admin_can_transition_lead_status(): void
    {
        $tenant = Tenant::factory()->withModules(['leads'])->create();
        $user   = $this->actingAsTenantUser('admin', $tenant);

        $lead = Lead::factory()->create([
            'tenant_id' => $tenant->id,
            'status'    => LeadStatus::New_,
        ]);

        $this->post(route('admin.leads.transition', $lead), ['status' => 'contacted'])
            ->assertRedirect();

        $lead->refresh();
        $this->assertSame(LeadStatus::Contacted, $lead->status);
        $this->assertNotNull($lead->contacted_at);
        $this->assertSame($user->id, $lead->contacted_by);
    }

    public function test_admin_cannot_transition_lead_to_disallowed_status(): void
    {
        $tenant = Tenant::factory()->withModules(['leads'])->create();
        $this->actingAsTenantUser('admin', $tenant);

        $lead = Lead::factory()->create([
            'tenant_id' => $tenant->id,
            'status'    => LeadStatus::Won, // estado terminal
        ]);

        $this->post(route('admin.leads.transition', $lead), ['status' => 'contacted'])
            ->assertSessionHasErrors('status');

        $this->assertSame(LeadStatus::Won, $lead->fresh()->status);
    }

    public function test_admin_can_filter_appointments_by_search_term(): void
    {
        $tenant = Tenant::factory()->withModules(['appointments'])->create();
        $this->actingAsTenantUser('admin', $tenant);

        Appointment::factory()->create(['tenant_id' => $tenant->id, 'name' => 'María Pérez']);
        Appointment::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Juan López']);

        $this->get(route('admin.appointments.index', ['q' => 'María']))
            ->assertOk()
            ->assertSee('María Pérez')
            ->assertDontSee('Juan López');
    }

    public function test_admin_can_complete_appointment(): void
    {
        $tenant = Tenant::factory()->withModules(['appointments'])->create();
        $user   = $this->actingAsTenantUser('admin', $tenant);

        $apt = Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'status'    => AppointmentStatus::Pending,
        ]);

        $this->post(route('admin.appointments.transition', $apt), [
            'status'        => 'completed',
            'decision_note' => 'Reunión exitosa.',
        ])->assertRedirect();

        $apt->refresh();
        $this->assertSame(AppointmentStatus::Completed, $apt->status);
        $this->assertNotNull($apt->decided_at);
        $this->assertSame($user->id, $apt->decided_by);
        $this->assertSame('Reunión exitosa.', $apt->decision_note);
    }

    public function test_viewer_role_cannot_access_leads(): void
    {
        $tenant = Tenant::factory()->withModules(['leads'])->create();
        $this->actingAsTenantUser('viewer', $tenant);

        $this->get(route('admin.leads.index'))
            ->assertForbidden();
    }
}
