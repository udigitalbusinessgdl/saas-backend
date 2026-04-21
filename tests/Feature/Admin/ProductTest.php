<?php

namespace Tests\Feature\Admin;

use App\Enums\ContentStatus;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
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

    private function productWithTranslation(array $overrides = []): Product
    {
        return Product::factory()
            ->withTranslation('Pastel de chocolate')
            ->create($overrides);
    }

    // ─── Index ────────────────────────────────────────────────────────────────

    public function test_admin_can_list_products(): void
    {
        $this->productWithTranslation();

        $this->actingAs($this->admin())
             ->get(route('admin.products.index'))
             ->assertOk()
             ->assertSee('Productos');
    }

    public function test_editor_can_list_products(): void
    {
        $this->actingAs($this->editor())
             ->get(route('admin.products.index'))
             ->assertOk();
    }

    public function test_guest_is_redirected_from_products(): void
    {
        $this->get(route('admin.products.index'))
             ->assertRedirect(route('admin.login'));
    }

    // ─── Create / Store ───────────────────────────────────────────────────────

    public function test_admin_can_view_create_form(): void
    {
        $this->actingAs($this->admin())
             ->get(route('admin.products.create'))
             ->assertOk();
    }

    public function test_admin_can_store_product(): void
    {
        $this->actingAs($this->admin())
             ->post(route('admin.products.store'), [
                 'name'        => 'Pastel de Tres Leches',
                 'description' => 'El clásico de siempre.',
                 'price'       => 350.00,
                 'sort_order'  => 0,
             ])
             ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', ['slug' => 'pastel-de-tres-leches']);
        $this->assertDatabaseHas('product_translations', [
            'lang_code' => 'es',
            'name'      => 'Pastel de Tres Leches',
        ]);
    }

    public function test_store_fails_without_name(): void
    {
        $this->actingAs($this->admin())
             ->post(route('admin.products.store'), [])
             ->assertStatus(302)
             ->assertSessionHasErrors('name');
    }

    public function test_store_fails_with_invalid_price(): void
    {
        $this->actingAs($this->admin())
             ->post(route('admin.products.store'), [
                 'name'  => 'Válido',
                 'price' => -100,
             ])
             ->assertSessionHasErrors('price');
    }

    public function test_store_fails_with_invalid_category(): void
    {
        $this->actingAs($this->admin())
             ->post(route('admin.products.store'), [
                 'name'                => 'Válido',
                 'product_category_id' => 99999,
             ])
             ->assertSessionHasErrors('product_category_id');
    }

    public function test_product_can_be_assigned_to_category(): void
    {
        $category = ProductCategory::factory()
            ->withTranslation('Pasteles')
            ->create();

        $this->actingAs($this->admin())
             ->post(route('admin.products.store'), [
                 'name'                => 'Pastel con categoría',
                 'product_category_id' => $category->id,
             ])
             ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'product_category_id' => $category->id,
        ]);
    }

    public function test_slugs_are_unique_on_store(): void
    {
        $this->productWithTranslation();
        Product::first()->update(['slug' => 'pastel-de-chocolate']);

        $this->actingAs($this->admin())
             ->post(route('admin.products.store'), ['name' => 'Pastel de Chocolate'])
             ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', ['slug' => 'pastel-de-chocolate-1']);
    }

    // ─── Edit / Update ────────────────────────────────────────────────────────

    public function test_admin_can_view_edit_form(): void
    {
        $product = $this->productWithTranslation();

        $this->actingAs($this->admin())
             ->get(route('admin.products.edit', $product))
             ->assertOk();
    }

    public function test_admin_can_update_product(): void
    {
        $product = $this->productWithTranslation();

        $this->actingAs($this->admin())
             ->put(route('admin.products.update', $product), [
                 'name'  => 'Pastel de vainilla',
                 'price' => 450.00,
             ])
             ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('product_translations', [
            'product_id' => $product->id,
            'name'       => 'Pastel de vainilla',
        ]);
    }

    public function test_update_fails_without_name(): void
    {
        $product = $this->productWithTranslation();

        $this->actingAs($this->admin())
             ->put(route('admin.products.update', $product), ['name' => ''])
             ->assertSessionHasErrors('name');
    }

    // ─── Delete / Restore ─────────────────────────────────────────────────────

    public function test_admin_can_soft_delete_product(): void
    {
        $product = $this->productWithTranslation();

        $this->actingAs($this->admin())
             ->delete(route('admin.products.destroy', $product))
             ->assertRedirect(route('admin.products.index'));

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_admin_can_restore_deleted_product(): void
    {
        $product = $this->productWithTranslation();
        $product->delete();

        $this->actingAs($this->admin())
             ->post(route('admin.products.restore', $product->id))
             ->assertRedirect(route('admin.products.index'));

        $this->assertNotSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseHas('products', [
            'id'     => $product->id,
            'status' => ContentStatus::Draft->value,
        ]);
    }

    public function test_editor_cannot_restore_product(): void
    {
        $product = $this->productWithTranslation();
        $product->delete();

        $this->actingAs($this->editor())
             ->post(route('admin.products.restore', $product->id))
             ->assertForbidden();
    }

    // ─── Publish / Archive ────────────────────────────────────────────────────

    public function test_admin_can_publish_product(): void
    {
        $product = $this->productWithTranslation();

        $this->actingAs($this->admin())
             ->post(route('admin.products.publish', $product))
             ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'id'     => $product->id,
            'status' => ContentStatus::Published->value,
        ]);
    }

    public function test_owner_can_publish_product(): void
    {
        $product = $this->productWithTranslation();

        $this->actingAs($this->owner())
             ->post(route('admin.products.publish', $product))
             ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'id'     => $product->id,
            'status' => ContentStatus::Published->value,
        ]);
    }

    public function test_editor_cannot_publish_product(): void
    {
        $product = $this->productWithTranslation();

        $this->actingAs($this->editor())
             ->post(route('admin.products.publish', $product))
             ->assertForbidden();
    }

    public function test_admin_can_archive_product(): void
    {
        $product = $this->productWithTranslation(['status' => ContentStatus::Published]);

        $this->actingAs($this->admin())
             ->post(route('admin.products.archive', $product))
             ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'id'     => $product->id,
            'status' => ContentStatus::Archived->value,
        ]);
    }

    public function test_editor_cannot_archive_product(): void
    {
        $product = $this->productWithTranslation(['status' => ContentStatus::Published]);

        $this->actingAs($this->editor())
             ->post(route('admin.products.archive', $product))
             ->assertForbidden();
    }

    public function test_published_at_is_set_when_first_published(): void
    {
        $product = $this->productWithTranslation();

        $this->assertNull($product->published_at);

        $this->actingAs($this->admin())
             ->post(route('admin.products.publish', $product));

        $this->assertNotNull($product->fresh()->published_at);
    }
}
