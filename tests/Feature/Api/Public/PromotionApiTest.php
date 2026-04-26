<?php

namespace Tests\Feature\Api\Public;

use App\Enums\ContentStatus;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromotionApiTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return $this->tenantUser('admin');
    }

    private function makePromotion(array $overrides = []): Promotion
    {
        $admin = $this->createAdmin();

        $promotion = Promotion::create(array_merge([
            'slug'       => 'promo-api-' . uniqid(),
            'priority'   => 0,
            'status'     => ContentStatus::Published,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ], $overrides));

        $promotion->translations()->create([
            'lang_code' => 'es',
            'title'     => $overrides['title'] ?? 'Promoción API Test',
        ]);

        return $promotion;
    }

    // ─── Vigencia y filtros ───────────────────────────────────────────────────

    public function test_api_returns_published_promotions(): void
    {
        $this->makePromotion();

        $this->withTenantHeader()->getJson(route('api.v1.promotions.index'))
             ->assertOk()
             ->assertJsonCount(1, 'data');
    }

    public function test_api_excludes_draft_promotions(): void
    {
        $this->makePromotion(['status' => ContentStatus::Draft]);

        $this->withTenantHeader()->getJson(route('api.v1.promotions.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    public function test_api_excludes_archived_promotions(): void
    {
        $this->makePromotion(['status' => ContentStatus::Archived]);

        $this->withTenantHeader()->getJson(route('api.v1.promotions.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    public function test_api_excludes_soft_deleted_promotions(): void
    {
        $promotion = $this->makePromotion();
        $promotion->delete();

        $this->withTenantHeader()->getJson(route('api.v1.promotions.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    public function test_api_excludes_expired_promotions(): void
    {
        $this->makePromotion([
            'start_at' => now()->subDays(10),
            'end_at'   => now()->subDay(),
        ]);

        $this->withTenantHeader()->getJson(route('api.v1.promotions.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    public function test_api_excludes_future_promotions(): void
    {
        $this->makePromotion([
            'start_at' => now()->addDay(),
            'end_at'   => now()->addDays(5),
        ]);

        $this->withTenantHeader()->getJson(route('api.v1.promotions.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    public function test_api_includes_active_window_promotions(): void
    {
        $this->makePromotion([
            'start_at' => now()->subDay(),
            'end_at'   => now()->addDay(),
        ]);

        $this->withTenantHeader()->getJson(route('api.v1.promotions.index'))
             ->assertOk()
             ->assertJsonCount(1, 'data');
    }

    public function test_api_includes_promotions_without_window(): void
    {
        $this->makePromotion(['start_at' => null, 'end_at' => null]);

        $this->withTenantHeader()->getJson(route('api.v1.promotions.index'))
             ->assertOk()
             ->assertJsonCount(1, 'data');
    }

    // ─── Orden ────────────────────────────────────────────────────────────────

    public function test_api_returns_promotions_ordered_by_priority_desc(): void
    {
        $admin = $this->createAdmin();

        $low = Promotion::create([
            'slug' => 'promo-low', 'priority' => 5,
            'status' => ContentStatus::Published,
            'created_by' => $admin->id, 'updated_by' => $admin->id,
        ]);
        $low->translations()->create(['lang_code' => 'es', 'title' => 'Baja prioridad']);

        $high = Promotion::create([
            'slug' => 'promo-high', 'priority' => 100,
            'status' => ContentStatus::Published,
            'created_by' => $admin->id, 'updated_by' => $admin->id,
        ]);
        $high->translations()->create(['lang_code' => 'es', 'title' => 'Alta prioridad']);

        $response = $this->withTenantHeader()->getJson(route('api.v1.promotions.index'))
                         ->assertOk();

        $data = $response->json('data');
        $this->assertEquals('promo-high', $data[0]['slug']);
        $this->assertEquals('promo-low', $data[1]['slug']);
    }

    // ─── Estructura de respuesta ──────────────────────────────────────────────

    public function test_api_response_has_expected_keys(): void
    {
        $this->makePromotion(['title' => 'Promo estructura']);

        $this->withTenantHeader()->getJson(route('api.v1.promotions.index'))
             ->assertOk()
             ->assertJsonStructure([
                 'data' => [
                     '*' => [
                         'slug',
                         'kind',
                         'priority',
                         'title',
                         'subtitle',
                         'description',
                         'button_label',
                         'cta_url',
                         'start_at',
                         'end_at',
                         'published_at',
                         'media',
                         'products',
                     ],
                 ],
             ]);
    }
}
