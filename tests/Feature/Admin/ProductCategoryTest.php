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
        return User::factory()->admin()->create();
    }

    private function owner(): User
    {
        return User::factory()->owner()->create();
    }

    private function editor(): User
    {
        return User::factory()->editor()->create();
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
        $this->categoryWithTranslation();

        $this->actingAs($this->admin())
             ->get(route('admin.categories.index'))
             ->assertOk()
             ->assertSee('Categorías');
    }

    public function test_editor_can_list_categories(): void
    {
        $this->actingAs($this->editor())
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
        $this->actingAs($this->admin())
             ->get(route('admin.categories.create'))
             ->assertOk();
    }

    public function test_admin_can_store_category(): void
    {
        $this->actingAs($this->admin())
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
        $this->actingAs($this->admin())
             ->post(route('admin.categories.store'), [])
             ->assertStatus(302)
             ->assertSessionHasErrors('name');
    }

    public function test_store_fails_with_invalid_slug_format(): void
    {
        $this->actingAs($this->admin())
             ->post(route('admin.categories.store'), [
                 'name' => 'Válido',
                 'slug' => 'Slug Con Espacios!',
             ])
             ->assertSessionHasErrors('slug');
    }

    public function test_slugs_are_auto_generated_and_unique(): void
    {
        // Crear una categoría que ya ocupa el slug 'tortas-de-boda'
        ProductCategory::factory()->withTranslation('Tortas de Boda')->create(['slug' => 'tortas-de-boda']);

        $this->actingAs($this->admin())
             ->post(route('admin.categories.store'), ['name' => 'Tortas de Boda'])
             ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('product_categories', ['slug' => 'tortas-de-boda-1']);
    }

    // ─── Edit / Update ────────────────────────────────────────────────────────

    public function test_admin_can_view_edit_form(): void
    {
        $category = $this->categoryWithTranslation();

        $this->actingAs($this->admin())
             ->get(route('admin.categories.edit', $category))
             ->assertOk();
    }

    public function test_admin_can_update_category(): void
    {
        $category = $this->categoryWithTranslation();

        $this->actingAs($this->admin())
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
        $category = $this->categoryWithTranslation();

        $this->actingAs($this->admin())
             ->put(route('admin.categories.update', $category), ['name' => ''])
             ->assertSessionHasErrors('name');
    }

    // ─── Delete / Restore ─────────────────────────────────────────────────────

    public function test_admin_can_soft_delete_category(): void
    {
        $category = $this->categoryWithTranslation();

        $this->actingAs($this->admin())
             ->delete(route('admin.categories.destroy', $category))
             ->assertRedirect(route('admin.categories.index'));

        $this->assertSoftDeleted('product_categories', ['id' => $category->id]);
    }

    public function test_admin_can_restore_deleted_category(): void
    {
        $category = $this->categoryWithTranslation();
        $category->delete();

        $this->actingAs($this->admin())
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
        $category = $this->categoryWithTranslation();
        $category->delete();

        $this->actingAs($this->editor())
             ->post(route('admin.categories.restore', $category->id))
             ->assertForbidden();
    }

    // ─── Publish / Archive ────────────────────────────────────────────────────

    public function test_admin_can_publish_category(): void
    {
        $category = $this->categoryWithTranslation();

        $this->actingAs($this->admin())
             ->post(route('admin.categories.publish', $category))
             ->assertRedirect();

        $this->assertDatabaseHas('product_categories', [
            'id'     => $category->id,
            'status' => ContentStatus::Published->value,
        ]);
    }

    public function test_owner_can_publish_category(): void
    {
        $category = $this->categoryWithTranslation();

        $this->actingAs($this->owner())
             ->post(route('admin.categories.publish', $category))
             ->assertRedirect();

        $this->assertDatabaseHas('product_categories', [
            'id'     => $category->id,
            'status' => ContentStatus::Published->value,
        ]);
    }

    public function test_editor_cannot_publish_category(): void
    {
        $category = $this->categoryWithTranslation();

        $this->actingAs($this->editor())
             ->post(route('admin.categories.publish', $category))
             ->assertForbidden();
    }

    public function test_admin_can_archive_category(): void
    {
        $category = $this->categoryWithTranslation(['status' => ContentStatus::Published]);

        $this->actingAs($this->admin())
             ->post(route('admin.categories.archive', $category))
             ->assertRedirect();

        $this->assertDatabaseHas('product_categories', [
            'id'     => $category->id,
            'status' => ContentStatus::Archived->value,
        ]);
    }

    public function test_editor_cannot_archive_category(): void
    {
        $category = $this->categoryWithTranslation(['status' => ContentStatus::Published]);

        $this->actingAs($this->editor())
             ->post(route('admin.categories.archive', $category))
             ->assertForbidden();
    }
}
