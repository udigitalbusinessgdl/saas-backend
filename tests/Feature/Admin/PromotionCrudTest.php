<?php

namespace Tests\Feature\Admin;

use App\Enums\ContentStatus;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromotionCrudTest extends TestCase
{
    use RefreshDatabase;

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function admin(): User
    {
        return $this->tenantUser('admin');
    }

    private function owner(): User
    {
        return $this->tenantUser('owner');
    }

    private function editor(): User
    {
        return $this->tenantUser('editor');
    }

    private function actingAsTenant(User $user): self
    {
        return $this->session(['tenant_id' => $this->tenant->id])->actingAs($user);
    }

    private function makePromotion(array $overrides = []): Promotion
    {
        $admin = $this->admin();

        $promotion = Promotion::create(array_merge([
            'slug'       => 'promo-test',
            'priority'   => 0,
            'status'     => ContentStatus::Draft,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ], $overrides));

        $promotion->translations()->create([
            'lang_code' => 'es',
            'title'     => 'Promoción de prueba',
        ]);

        return $promotion;
    }

    // ─── Index ────────────────────────────────────────────────────────────────

    public function test_admin_can_list_promotions(): void
    {
        $this->makePromotion();
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->get(route('admin.promotions.index'))
             ->assertOk()
             ->assertSee('Promociones');
    }

    public function test_guest_is_redirected_from_promotions(): void
    {
        $this->get(route('admin.promotions.index'))
             ->assertRedirect(route('admin.login'));
    }

    // ─── Create / Store ───────────────────────────────────────────────────────

    public function test_admin_can_view_create_form(): void
    {
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->get(route('admin.promotions.create'))
             ->assertOk();
    }

    public function test_admin_can_store_promotion(): void
    {
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.promotions.store'), [
                 'title'    => 'Oferta de Temporada',
                 'priority' => 10,
             ])
             ->assertRedirect(route('admin.promotions.index'));

        $this->assertDatabaseHas('promotions', ['slug' => 'oferta-de-temporada']);
        $this->assertDatabaseHas('promotion_translations', [
            'lang_code' => 'es',
            'title'     => 'Oferta de Temporada',
        ]);
    }

    public function test_store_fails_without_title(): void
    {
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.promotions.store'), [])
             ->assertStatus(302)
             ->assertSessionHasErrors('translations.es.title');
    }

    public function test_store_fails_with_invalid_window(): void
    {
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.promotions.store'), [
                 'title'    => 'Promo inválida',
                 'start_at' => '2026-05-01 00:00:00',
                 'end_at'   => '2026-04-01 00:00:00',
             ])
             ->assertStatus(302)
             ->assertSessionHasErrors('end_at');
    }

    public function test_store_creates_audit_log(): void
    {
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.promotions.store'), [
                 'title' => 'Promo con auditoría',
             ]);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Promotion::class,
            'action'         => 'created',
            'user_id'        => $admin->id,
        ]);
    }

    // ─── Edit / Update ────────────────────────────────────────────────────────

    public function test_admin_can_view_edit_form(): void
    {
        $promotion = $this->makePromotion();
        $admin     = $this->admin();

        $this->actingAsTenant($admin)
             ->get(route('admin.promotions.edit', $promotion))
             ->assertOk();
    }

    public function test_admin_can_update_promotion(): void
    {
        $promotion = $this->makePromotion();
        $admin     = $this->admin();

        $this->actingAsTenant($admin)
             ->put(route('admin.promotions.update', $promotion), [
                 'title'    => 'Título actualizado',
                 'priority' => 50,
             ])
             ->assertRedirect(route('admin.promotions.index'));

        $this->assertDatabaseHas('promotion_translations', [
            'promotion_id' => $promotion->id,
            'title'        => 'Título actualizado',
        ]);
        $this->assertDatabaseHas('promotions', [
            'id'       => $promotion->id,
            'priority' => 50,
        ]);
    }

    // ─── Delete / Restore ─────────────────────────────────────────────────────

    public function test_soft_delete_excludes_from_normal_queries(): void
    {
        $promotion = $this->makePromotion();
        $admin     = $this->admin();

        $this->actingAsTenant($admin)
             ->delete(route('admin.promotions.destroy', $promotion))
             ->assertRedirect(route('admin.promotions.index'));

        $this->assertSoftDeleted('promotions', ['id' => $promotion->id]);
        $this->assertNull(Promotion::find($promotion->id));
        $this->assertNotNull(Promotion::withTrashed()->find($promotion->id));
    }

    public function test_admin_can_restore_deleted_promotion(): void
    {
        $promotion = $this->makePromotion();
        $promotion->delete();
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.promotions.restore', $promotion->id))
             ->assertRedirect(route('admin.promotions.index'));

        $this->assertNotSoftDeleted('promotions', ['id' => $promotion->id]);
        $this->assertDatabaseHas('promotions', [
            'id'     => $promotion->id,
            'status' => ContentStatus::Draft->value,
        ]);
    }

    public function test_editor_cannot_restore_promotion(): void
    {
        $promotion = $this->makePromotion();
        $promotion->delete();
        $editor = $this->editor();

        $this->actingAsTenant($editor)
             ->post(route('admin.promotions.restore', $promotion->id))
             ->assertForbidden();
    }

    // ─── Publish / Archive ────────────────────────────────────────────────────

    public function test_admin_can_publish_promotion(): void
    {
        $promotion = $this->makePromotion();
        $admin     = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.promotions.publish', $promotion))
             ->assertRedirect();

        $this->assertDatabaseHas('promotions', [
            'id'     => $promotion->id,
            'status' => ContentStatus::Published->value,
        ]);
        $this->assertNotNull($promotion->fresh()->published_at);
    }

    public function test_owner_can_publish_promotion(): void
    {
        $promotion = $this->makePromotion();
        $owner     = $this->owner();

        $this->actingAsTenant($owner)
             ->post(route('admin.promotions.publish', $promotion))
             ->assertRedirect();

        $this->assertDatabaseHas('promotions', [
            'id'     => $promotion->id,
            'status' => ContentStatus::Published->value,
        ]);
    }

    public function test_editor_cannot_publish_promotion(): void
    {
        $promotion = $this->makePromotion();
        $editor    = $this->editor();

        $this->actingAsTenant($editor)
             ->post(route('admin.promotions.publish', $promotion))
             ->assertForbidden();
    }

    public function test_admin_can_archive_promotion(): void
    {
        $promotion = $this->makePromotion(['status' => ContentStatus::Published]);
        $admin     = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.promotions.archive', $promotion))
             ->assertRedirect();

        $this->assertDatabaseHas('promotions', [
            'id'     => $promotion->id,
            'status' => ContentStatus::Archived->value,
        ]);
    }

    public function test_editor_cannot_archive_promotion(): void
    {
        $promotion = $this->makePromotion(['status' => ContentStatus::Published]);
        $editor    = $this->editor();

        $this->actingAsTenant($editor)
             ->post(route('admin.promotions.archive', $promotion))
             ->assertForbidden();
    }
}
