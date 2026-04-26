<?php

namespace Tests\Unit\Pricing;

use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\User;
use App\Services\Pricing\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests actualizados tras migración 013:
 *   - `amount`  → `price_amount`
 *   - `set_by`  → `created_by`
 *   - `setByUser()` → `createdByUser()`
 */
class PricingServiceTest extends TestCase
{
    use RefreshDatabase;

    private PricingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setupTenant();   // bind tenant para que BelongsToTenant trait fille tenant_id
        $this->service = new PricingService();
    }

    // ─── setCurrent ───────────────────────────────────────────────────────────

    public function test_creates_price_record(): void
    {
        $product = Product::factory()->create();

        $price = $this->service->setCurrent($product, ['price_amount' => 150.00]);

        $this->assertInstanceOf(ProductPrice::class, $price);
        $this->assertEquals('150.00', $price->price_amount);
        $this->assertTrue($price->is_current);
        $this->assertDatabaseHas('product_prices', [
            'product_id'   => $product->id,
            'price_amount' => '150.00',
            'is_current'   => true,
        ]);
    }

    public function test_defaults_currency_to_mxn(): void
    {
        $product = Product::factory()->create();

        $price = $this->service->setCurrent($product, ['price_amount' => 99.99]);

        $this->assertEquals('MXN', $price->currency_code);
    }

    public function test_accepts_explicit_currency(): void
    {
        $product = Product::factory()->create();

        $price = $this->service->setCurrent($product, [
            'price_amount'  => 9.99,
            'currency_code' => 'USD',
        ]);

        $this->assertEquals('USD', $price->currency_code);
    }

    public function test_unsets_previous_current_price(): void
    {
        $product = Product::factory()->create();

        $first = $this->service->setCurrent($product, ['price_amount' => 100.00]);
        $this->service->setCurrent($product, ['price_amount' => 120.00]);

        $first->refresh();
        $this->assertFalse($first->is_current);
    }

    public function test_only_one_current_price_exists_after_update(): void
    {
        $product = Product::factory()->create();

        $this->service->setCurrent($product, ['price_amount' => 100.00]);
        $this->service->setCurrent($product, ['price_amount' => 110.00]);
        $this->service->setCurrent($product, ['price_amount' => 120.00]);

        $currentCount = $product->prices()->where('is_current', true)->count();
        $this->assertEquals(1, $currentCount);
    }

    public function test_preserves_history(): void
    {
        $product = Product::factory()->create();

        $this->service->setCurrent($product, ['price_amount' => 100.00]);
        $this->service->setCurrent($product, ['price_amount' => 110.00]);
        $this->service->setCurrent($product, ['price_amount' => 120.00]);

        $this->assertEquals(3, $product->prices()->count());
    }

    public function test_syncs_denormalized_price_on_product(): void
    {
        $product = Product::factory()->create(['price' => null]);

        $this->service->setCurrent($product, ['price_amount' => 250.00]);

        $product->refresh();
        $this->assertEquals('250.00', $product->price);
    }

    public function test_syncs_denormalized_price_on_update(): void
    {
        $product = Product::factory()->create(['price' => 100.00]);

        $this->service->setCurrent($product, ['price_amount' => 180.00]);

        $product->refresh();
        $this->assertEquals('180.00', $product->price);
    }

    public function test_stores_notes(): void
    {
        $product = Product::factory()->create();

        $price = $this->service->setCurrent($product, [
            'price_amount' => 100.00,
            'notes'        => 'Ajuste por inflación',
        ]);

        $this->assertEquals('Ajuste por inflación', $price->notes);
    }

    public function test_stores_cost_amount(): void
    {
        $product = Product::factory()->create();

        $price = $this->service->setCurrent($product, [
            'price_amount' => 300.00,
            'cost_amount'  => 120.00,
        ]);

        $this->assertEquals('120.00', $price->cost_amount);
        $this->assertEquals(180.0, $price->margin());
    }

    public function test_records_created_by_user(): void
    {
        $user    = User::factory()->create();
        $product = Product::factory()->create();

        $price = $this->service->setCurrent($product, [
            'price_amount' => 100.00,
            'created_by'   => $user->id,
        ]);

        $this->assertEquals($user->id, $price->created_by);
        $this->assertTrue($price->createdByUser->is($user));
    }

    public function test_null_created_by_is_stored(): void
    {
        $product = Product::factory()->create();

        $price = $this->service->setCurrent($product, ['price_amount' => 50.00]);

        $this->assertNull($price->created_by);
    }

    public function test_prices_are_independent_across_products(): void
    {
        $p1 = Product::factory()->create();
        $p2 = Product::factory()->create();

        $this->service->setCurrent($p1, ['price_amount' => 100.00]);
        $this->service->setCurrent($p2, ['price_amount' => 200.00]);

        $this->assertEquals('100.00', $this->service->getCurrent($p1)->price_amount);
        $this->assertEquals('200.00', $this->service->getCurrent($p2)->price_amount);
    }

    // ─── getCurrent ───────────────────────────────────────────────────────────

    public function test_get_current_returns_null_when_no_price(): void
    {
        $product = Product::factory()->create();

        $this->assertNull($this->service->getCurrent($product));
    }

    public function test_get_current_returns_latest_current(): void
    {
        $product = Product::factory()->create();

        $this->service->setCurrent($product, ['price_amount' => 100.00]);
        $this->service->setCurrent($product, ['price_amount' => 150.00]);

        $current = $this->service->getCurrent($product);
        $this->assertEquals('150.00', $current->price_amount);
    }

    // ─── getHistory ───────────────────────────────────────────────────────────

    public function test_get_history_returns_empty_collection_when_no_prices(): void
    {
        $product = Product::factory()->create();

        $history = $this->service->getHistory($product);

        $this->assertCount(0, $history);
    }

    public function test_get_history_returns_newest_first(): void
    {
        $product = Product::factory()->create();

        $this->service->setCurrent($product, ['price_amount' => 100.00]);
        $this->service->setCurrent($product, ['price_amount' => 120.00]);
        $this->service->setCurrent($product, ['price_amount' => 140.00]);

        $history = $this->service->getHistory($product);

        $this->assertEquals('140.00', $history->first()->price_amount);
        $this->assertEquals('100.00', $history->last()->price_amount);
    }

    public function test_get_history_eager_loads_created_by_user(): void
    {
        $user    = User::factory()->create();
        $product = Product::factory()->create();

        $this->service->setCurrent($product, [
            'price_amount' => 100.00,
            'created_by'   => $user->id,
        ]);

        $history = $this->service->getHistory($product);

        $this->assertTrue($history->first()->relationLoaded('createdByUser'));
        $this->assertEquals($user->name, $history->first()->createdByUser->name);
    }

    // ─── Rapid sequential updates (concurrency simulation) ────────────────────

    public function test_rapid_sequential_updates_preserve_single_current(): void
    {
        $product = Product::factory()->create();

        for ($i = 1; $i <= 5; $i++) {
            $this->service->setCurrent($product, ['price_amount' => $i * 10.00]);
        }

        $currentCount = $product->prices()->where('is_current', true)->count();
        $this->assertEquals(1, $currentCount);

        $current = $this->service->getCurrent($product);
        $this->assertEquals('50.00', $current->price_amount);
    }
}
