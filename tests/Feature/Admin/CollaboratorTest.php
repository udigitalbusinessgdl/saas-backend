<?php

namespace Tests\Feature\Admin;

use App\Models\Collaborator;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CollaboratorTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return $this->tenantUser('admin');
    }

    private function actingAsTenant(User $user): self
    {
        return $this->session(['tenant_id' => $this->tenant->id])->actingAs($user);
    }

    public function test_admin_can_list_collaborators(): void
    {
        $admin = $this->admin();
        Collaborator::factory()->withTranslation()->create([
            'full_name' => 'María Pastelera',
        ]);

        $this->actingAsTenant($admin)
             ->get(route('admin.collaborators.index'))
             ->assertOk()
             ->assertSee('María Pastelera');
    }

    public function test_admin_can_create_collaborator(): void
    {
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.collaborators.store'), [
                 'full_name'  => 'Ana Decoradora',
                 'role_label' => 'Decoradora',
                 'bio'        => 'Especialista en decoración de pasteles.',
                 'email'      => 'ana@example.com',
                 'social'     => [
                     'instagram' => 'https://instagram.com/ana',
                     'linkedin'  => '',
                 ],
             ])
             ->assertRedirect(route('admin.collaborators.index'));

        $this->assertDatabaseHas('collaborators', [
            'full_name'  => 'Ana Decoradora',
            'role_label' => 'Decoradora',
            'email'      => 'ana@example.com',
            'slug'       => 'ana-decoradora',
        ]);

        $collaborator = Collaborator::where('slug', 'ana-decoradora')->first();
        $this->assertEquals(['instagram' => 'https://instagram.com/ana'], $collaborator->social);
    }

    public function test_store_fails_without_required_fields(): void
    {
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.collaborators.store'), [])
             ->assertSessionHasErrors(['full_name', 'role_label']);
    }

    public function test_email_must_be_valid_when_provided(): void
    {
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.collaborators.store'), [
                 'full_name'  => 'X',
                 'role_label' => 'Rol',
                 'email'      => 'no-es-email',
             ])
             ->assertSessionHasErrors('email');
    }

    public function test_admin_can_publish_archive_delete_restore(): void
    {
        $admin        = $this->admin();
        $collaborator = Collaborator::factory()->withTranslation()->create();

        $this->actingAsTenant($admin)
             ->post(route('admin.collaborators.publish', $collaborator))->assertRedirect();
        $this->assertDatabaseHas('collaborators', ['id' => $collaborator->id, 'status' => 'published']);

        $this->actingAsTenant($admin)
             ->post(route('admin.collaborators.archive', $collaborator))->assertRedirect();
        $this->assertDatabaseHas('collaborators', ['id' => $collaborator->id, 'status' => 'archived']);

        $this->actingAsTenant($admin)
             ->delete(route('admin.collaborators.destroy', $collaborator))->assertRedirect();
        $this->assertSoftDeleted('collaborators', ['id' => $collaborator->id]);

        $this->actingAsTenant($admin)
             ->post(route('admin.collaborators.restore', $collaborator->id))->assertRedirect();
        $this->assertNotSoftDeleted('collaborators', ['id' => $collaborator->id]);
    }

    public function test_collaborators_isolated_per_tenant(): void
    {
        $tenantA = $this->setupTenant();
        $this->tenantUser('admin', $tenantA);
        Collaborator::factory()->withTranslation()->create(['full_name' => 'Persona A']);

        $tenantB = Tenant::factory()->create(['slug' => 'tenant-b-collab']);
        $userB   = $this->tenantUser('admin', $tenantB);
        $this->bindTenant($tenantB);
        Collaborator::factory()->withTranslation()->create(['full_name' => 'Persona B']);

        $this->session(['tenant_id' => $tenantB->id])
             ->actingAs($userB)
             ->get(route('admin.collaborators.index'))
             ->assertOk()
             ->assertSee('Persona B')
             ->assertDontSee('Persona A');
    }
}
