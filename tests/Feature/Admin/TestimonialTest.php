<?php

namespace Tests\Feature\Admin;

use App\Models\Tenant;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TestimonialTest extends TestCase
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

    public function test_admin_can_list_testimonials(): void
    {
        $admin = $this->admin();
        Testimonial::factory()->withTranslation()->create([
            'customer_name' => 'María Pérez',
        ]);

        $this->actingAsTenant($admin)
             ->get(route('admin.testimonials.index'))
             ->assertOk()
             ->assertSee('María Pérez');
    }

    public function test_admin_can_create_testimonial(): void
    {
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.testimonials.store'), [
                 'customer_name' => 'Juan López',
                 'rating'        => 5,
                 'body'          => 'Excelente servicio, los pasteles son de otro nivel.',
             ])
             ->assertRedirect(route('admin.testimonials.index'));

        $this->assertDatabaseHas('testimonials', [
            'customer_name' => 'Juan López',
            'rating'        => 5,
        ]);
        $this->assertDatabaseHas('testimonial_translations', [
            'lang_code' => 'es',
            'body'      => 'Excelente servicio, los pasteles son de otro nivel.',
        ]);
    }

    public function test_store_fails_without_customer_name_or_body(): void
    {
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.testimonials.store'), [])
             ->assertSessionHasErrors(['customer_name', 'translations.es.body']);
    }

    public function test_rating_must_be_between_1_and_5(): void
    {
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.testimonials.store'), [
                 'customer_name' => 'X',
                 'body'          => 'X',
                 'rating'        => 7,
             ])
             ->assertSessionHasErrors('rating');
    }

    public function test_admin_can_publish_archive_delete_restore(): void
    {
        $admin       = $this->admin();
        $testimonial = Testimonial::factory()->withTranslation()->create();

        $this->actingAsTenant($admin)
             ->post(route('admin.testimonials.publish', $testimonial))->assertRedirect();
        $this->assertDatabaseHas('testimonials', ['id' => $testimonial->id, 'status' => 'published']);

        $this->actingAsTenant($admin)
             ->post(route('admin.testimonials.archive', $testimonial))->assertRedirect();
        $this->assertDatabaseHas('testimonials', ['id' => $testimonial->id, 'status' => 'archived']);

        $this->actingAsTenant($admin)
             ->delete(route('admin.testimonials.destroy', $testimonial))->assertRedirect();
        $this->assertSoftDeleted('testimonials', ['id' => $testimonial->id]);

        $this->actingAsTenant($admin)
             ->post(route('admin.testimonials.restore', $testimonial->id))->assertRedirect();
        $this->assertNotSoftDeleted('testimonials', ['id' => $testimonial->id]);
    }

    public function test_testimonials_isolated_per_tenant(): void
    {
        $tenantA = $this->setupTenant();
        $this->tenantUser('admin', $tenantA);
        Testimonial::factory()->withTranslation()->create(['customer_name' => 'Cliente A']);

        $tenantB = Tenant::factory()->create(['slug' => 'tenant-b-test']);
        $userB   = $this->tenantUser('admin', $tenantB);
        $this->bindTenant($tenantB);
        Testimonial::factory()->withTranslation()->create(['customer_name' => 'Cliente B']);

        $this->session(['tenant_id' => $tenantB->id])
             ->actingAs($userB)
             ->get(route('admin.testimonials.index'))
             ->assertOk()
             ->assertSee('Cliente B')
             ->assertDontSee('Cliente A');
    }
}
