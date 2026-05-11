<?php

namespace Tests\Feature\Admin;

use App\Enums\ContentStatus;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCategoryTest extends TestCase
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

    private function categoryWithTranslation(array $overrides = []): ProductCategory
    {
        return ProductCategory::factory()
            ->withTranslation('Pasteles de temporada')
            ->create($overrides);
    }

    // ─── Index ────────────────────────────────────────────────────────────────

    public function test_admin_can_list_categories(): void
    {
        $admin = $this->admin();
        $this->categoryWithTranslation();

        $this->actingAsTenant($admin)
             ->get(route('admin.categories.index'))
             ->assertOk()
             ->assertSee('Categorías');
    }

    public function test_editor_can_list_categories(): void
    {
        $editor = $this->editor();

        $this->actingAsTenant($editor)
             ->get(route('admin.categories.index'))
             ->assertOk();
    }

    public function test_guest_is_redirected_from_categories(): void
    {
        $this->get(route('admin.categories.index'))
             ->assertRedirect(route('admin.login'));
    }

    // ─── Create / Store ───────────────────────────────────────────────────────

    public function test_admin_can_view_create_form(): void
    {
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->get(route('admin.categories.create'))
             ->assertOk();
    }

    public function test_admin_can_store_category(): void
    {
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.categories.store'), [
                 'name'        => 'Pasteles Navideños',
                 'description' => 'Colección especial de navidad',
                 'sort_order'  => 1,
             ])
             ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('product_categories', ['slug' => 'pasteles-navidenos']);
        $this->assertDatabaseHas('product_category_translations', [
            'lang_code' => 'es',
            'name'      => 'Pasteles Navideños',
        ]);
    }

    public function test_store_fails_without_name(): void
    {
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.categories.store'), [])
             ->assertStatus(302)
             ->assertSessionHasErrors('translations.es.name');
    }

    public function test_store_fails_with_invalid_slug_format(): void
    {
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.categories.store'), [
                 'name' => 'Válido',
                 'slug' => 'Slug Con Espacios!',
             ])
             ->assertSessionHasErrors('slug');
    }

    public function test_slugs_are_auto_generated_and_unique(): void
    {
        $admin = $this->admin();

        // Crear una categoría que ya ocupa el slug 'tortas-de-boda'
        ProductCategory::factory()->withTranslation('Tortas de Boda')->create(['slug' => 'tortas-de-boda']);

        $this->actingAsTenant($admin)
             ->post(route('admin.categories.store'), ['name' => 'Tortas de Boda'])
             ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('product_categories', ['slug' => 'tortas-de-boda-1']);
    }

    // ─── Edit / Update ────────────────────────────────────────────────────────

    public function test_admin_can_view_edit_form(): void
    {
        $admin    = $this->admin();
        $category = $this->categoryWithTranslation();

        $this->actingAsTenant($admin)
             ->get(route('admin.categories.edit', $category))
             ->assertOk();
    }

    public function test_admin_can_update_category(): void
    {
        $admin    = $this->admin();
        $category = $this->categoryWithTranslation();

        $this->actingAsTenant($admin)
             ->put(route('admin.categories.update', $category), [
                 'name'        => 'Nombre actualizado',
                 'description' => 'Nueva descripción',
             ])
             ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('product_category_translations', [
            'product_category_id' => $category->id,
            'name'                => 'Nombre actualizado',
        ]);
    }

    public function test_update_fails_without_name(): void
    {
        $admin    = $this->admin();
        $category = $this->categoryWithTranslation();

        $this->actingAsTenant($admin)
             ->put(route('admin.categories.update', $category), ['name' => ''])
             ->assertSessionHasErrors('translations.es.name');
    }

    // ─── Delete / Restore ─────────────────────────────────────────────────────

    public function test_admin_can_soft_delete_category(): void
    {
        $admin    = $this->admin();
        $category = $this->categoryWithTranslation();

        $this->actingAsTenant($admin)
             ->delete(route('admin.categories.destroy', $category))
             ->assertRedirect(route('admin.categories.index'));

        $this->assertSoftDeleted('product_categories', ['id' => $category->id]);
    }

    public function test_admin_can_restore_deleted_category(): void
    {
        $admin    = $this->admin();
        $category = $this->categoryWithTranslation();
        $category->delete();

        $this->actingAsTenant($admin)
             ->post(route('admin.categories.restore', $category->id))
             ->assertRedirect(route('admin.categories.index'));

        $this->assertNotSoftDeleted('product_categories', ['id' => $category->id]);
        $this->assertDatabaseHas('product_categories', [
            'id'     => $category->id,
            'status' => ContentStatus::Draft->value,
        ]);
    }

    public function test_editor_cannot_restore_category(): void
    {
        $editor   = $this->editor();
        $category = $this->categoryWithTranslation();
        $category->delete();

        $this->actingAsTenant($editor)
             ->post(route('admin.categories.restore', $category->id))
             ->assertForbidden();
    }

    // ─── Publish / Archive ────────────────────────────────────────────────────

    public function test_admin_can_publish_category(): void
    {
        $admin    = $this->admin();
        $category = $this->categoryWithTranslation();

        $this->actingAsTenant($admin)
             ->post(route('admin.categories.publish', $category))
             ->assertRedirect();

        $this->assertDatabaseHas('product_categories', [
            'id'     => $category->id,
            'status' => ContentStatus::Published->value,
        ]);
    }

    public function test_owner_can_publish_category(): void
    {
        $owner    = $this->owner();
        $category = $this->categoryWithTranslation();

        $this->actingAsTenant($owner)
             ->post(route('admin.categories.publish', $category))
             ->assertRedirect();

        $this->assertDatabaseHas('product_categories', [
            'id'     => $category->id,
            'status' => ContentStatus::Published->value,
        ]);
    }

    public function test_editor_cannot_publish_category(): void
    {
        $editor   = $this->editor();
        $category = $this->categoryWithTranslation();

        $this->actingAsTenant($editor)
             ->post(route('admin.categories.publish', $category))
             ->assertForbidden();
    }

    public function test_admin_can_archive_category(): void
    {
        $admin    = $this->admin();
        $category = $this->categoryWithTranslation(['status' => ContentStatus::Published]);

        $this->actingAsTenant($admin)
             ->post(route('admin.categories.archive', $category))
             ->assertRedirect();

        $this->assertDatabaseHas('product_categories', [
            'id'     => $category->id,
            'status' => ContentStatus::Archived->value,
        ]);
    }

    public function test_editor_cannot_archive_category(): void
    {
        $editor   = $this->editor();
        $category = $this->categoryWithTranslation(['status' => ContentStatus::Published]);

        $this->actingAsTenant($editor)
             ->post(route('admin.categories.archive', $category))
             ->assertForbidden();
    }
}
