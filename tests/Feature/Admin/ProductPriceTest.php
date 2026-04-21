<?php

namespace Tests\Feature\Admin;

use App\Enums\ContentStatus;
use App\Models\Product;
use App\Models\User;
use App\Services\Pricing\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests actualizados tras migración 013:
 *   - `amount`  → `price_amount`
 *   - `set_by`  → `created_by`
 *   - API response: `price.amount` → `price.price_amount` (via formatProduct)
 */
class ProductPriceTest extends TestCase
{
    use RefreshDatabase;

    // ─── index ────────────────────────────────────────────────────────────────

    public function test_index_returns_200_for_authenticated_user(): void
    {
        $user    = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)
             ->get(route('admin.products.prices.index', $product))
             ->assertOk();
    }

    public function test_guest_is_redirected_from_index(): void
    {
        $product = Product::factory()->create();

        $this->get(route('admin.products.prices.index', $product))
             ->assertRedirect(route('admin.login'));
    }

    public function test_index_shows_no_price_message_when_empty(): void
    {
        $user    = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)
             ->get(route('admin.products.prices.index', $product))
             ->assertSee('aún no tiene un precio');
    }

    public function test_index_shows_current_price_card(): void
    {
        $user    = User::factory()->admin()->create();
        $product = Product::factory()->create();
        $service = new PricingService();
        $service->setCurrent($product, ['price_amount' => 299.00, 'created_by' => $user->id]);

        $this->actingAs($user)
             ->get(route('admin.products.prices.index', $product))
             ->assertSee('299.00')
             ->assertSee('Precio actual');
    }

    public function test_index_shows_history_table(): void
    {
        $user    = User::factory()->admin()->create();
        $product = Product::factory()->create();
        $service = new PricingService();
        $service->setCurrent($product, ['price_amount' => 100.00]);
        $service->setCurrent($product, ['price_amount' => 150.00]);

        $this->actingAs($user)
             ->get(route('admin.products.prices.index', $product))
             ->assertSee('Historial de precios')
             ->assertSee('100.00')
             ->assertSee('150.00');
    }

    // ─── store ────────────────────────────────────────────────────────────────

    public function test_admin_can_set_price(): void
    {
        $user    = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)
             ->post(route('admin.products.prices.store', $product), [
                 'price_amount'  => 199.99,
                 'currency_code' => 'MXN',
             ])
             ->assertRedirect(route('admin.products.prices.index', $product));

        $this->assertDatabaseHas('product_prices', [
            'product_id'   => $product->id,
            'price_amount' => '199.99',
            'is_current'   => true,
        ]);
    }

    public function test_editor_cannot_set_price(): void
    {
        // Price changes require publish permission (owner/admin only).
        // SetCurrentPriceRequest::authorize() checks can('publish', product).
        $user    = User::factory()->create(); // editor role by default
        $product = Product::factory()->create();

        $this->actingAs($user)
             ->post(route('admin.products.prices.store', $product), ['price_amount' => 50.00])
             ->assertForbidden();
    }

    public function test_guest_cannot_set_price(): void
    {
        $product = Product::factory()->create();

        $this->post(route('admin.products.prices.store', $product), ['price_amount' => 100.00])
             ->assertRedirect(route('admin.login'));
    }

    public function test_history_is_preserved_after_update(): void
    {
        $user    = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)
             ->post(route('admin.products.prices.store', $product), ['price_amount' => 100.00]);

        $this->actingAs($user)
             ->post(route('admin.products.prices.store', $product), ['price_amount' => 120.00]);

        $this->assertEquals(2, $product->prices()->count());
        $this->assertEquals(1, $product->prices()->where('is_current', true)->count());
    }

    public function test_created_by_is_recorded(): void
    {
        $user    = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)
             ->post(route('admin.products.prices.store', $product), ['price_amount' => 100.00]);

        $this->assertDatabaseHas('product_prices', [
            'product_id' => $product->id,
            'created_by' => $user->id,
        ]);
    }

    public function test_products_price_column_is_synced(): void
    {
        $user    = User::factory()->admin()->create();
        $product = Product::factory()->create(['price' => null]);

        $this->actingAs($user)
             ->post(route('admin.products.prices.store', $product), ['price_amount' => 75.50]);

        $product->refresh();
        $this->assertEquals('75.50', $product->price);
    }

    public function test_notes_are_stored(): void
    {
        $user    = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)
             ->post(route('admin.products.prices.store', $product), [
                 'price_amount' => 100.00,
                 'notes'        => 'Promoción de temporada',
             ]);

        $this->assertDatabaseHas('product_prices', [
            'product_id' => $product->id,
            'notes'      => 'Promoción de temporada',
        ]);
    }

    public function test_success_flash_is_set_after_store(): void
    {
        $user    = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)
             ->post(route('admin.products.prices.store', $product), ['price_amount' => 100.00])
             ->assertSessionHas('success');
    }

    // ─── Validations ──────────────────────────────────────────────────────────

    public function test_price_amount_is_required(): void
    {
        $user    = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)
             ->post(route('admin.products.prices.store', $product), [])
             ->assertSessionHasErrors('price_amount');
    }

    public function test_price_amount_must_be_greater_than_zero(): void
    {
        $user    = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)
             ->post(route('admin.products.prices.store', $product), ['price_amount' => 0])
             ->assertSessionHasErrors('price_amount');
    }

    public function test_negative_amount_is_rejected(): void
    {
        $user    = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)
             ->post(route('admin.products.prices.store', $product), ['price_amount' => -5])
             ->assertSessionHasErrors('price_amount');
    }

    public function test_non_numeric_amount_is_rejected(): void
    {
        $user    = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)
             ->post(route('admin.products.prices.store', $product), ['price_amount' => 'abc'])
             ->assertSessionHasErrors('price_amount');
    }

    public function test_currency_code_must_be_3_characters(): void
    {
        $user    = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)
             ->post(route('admin.products.prices.store', $product), [
                 'price_amount'  => 100.00,
                 'currency_code' => 'MX',
             ])
             ->assertSessionHasErrors('currency_code');
    }

    public function test_notes_max_500_characters(): void
    {
        $user    = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)
             ->post(route('admin.products.prices.store', $product), [
                 'price_amount' => 100.00,
                 'notes'        => str_repeat('a', 501),
             ])
             ->assertSessionHasErrors('notes');
    }

    // ─── API ─────────────────────────────────────────────────────────────────

    public function test_api_returns_current_price_for_product(): void
    {
        $product = Product::factory()->withTranslation()->create(['status' => ContentStatus::Published]);
        $service = new PricingService();
        $service->setCurrent($product, ['price_amount' => 350.00, 'currency_code' => 'MXN']);

        $this->getJson(route('api.v1.products.show', $product->slug))
             ->assertOk()
             ->assertJsonPath('data.price.currency_code', 'MXN')
             ->assertJsonPath('data.price.amount', 350);
    }

    public function test_api_returns_null_price_when_no_price_set(): void
    {
        $product = Product::factory()->withTranslation()->create(['status' => ContentStatus::Published]);

        $this->getJson(route('api.v1.products.show', $product->slug))
             ->assertOk()
             ->assertJsonPath('data.price', null);
    }

    public function test_api_returns_404_for_unknown_slug(): void
    {
        $this->getJson(route('api.v1.products.show', 'no-existe'))
             ->assertNotFound();
    }

    public function test_api_does_not_return_draft_products(): void
    {
        $product = Product::factory()->create(['status' => ContentStatus::Draft]);

        $this->getJson(route('api.v1.products.show', $product->slug))
             ->assertNotFound();
    }

    public function test_api_index_includes_current_price(): void
    {
        $product = Product::factory()->withTranslation()->create(['status' => ContentStatus::Published]);
        $service = new PricingService();
        $service->setCurrent($product, ['price_amount' => 99.00]);

        $response = $this->getJson(route('api.v1.products.index'))
             ->assertOk();

        $this->assertEquals(99, $response->json('data.0.price.amount'));
    }
}
