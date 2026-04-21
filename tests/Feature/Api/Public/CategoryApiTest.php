<?php

namespace Tests\Feature\Api\Public;

use App\Enums\ContentStatus;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function makeCategory(array $overrides = []): ProductCategory
    {
        $category = ProductCategory::factory()
            ->published()
            ->withTranslation($overrides['name'] ?? 'Categoría Test')
            ->create(array_filter([
                'slug'       => $overrides['slug'] ?? ('cat-' . uniqid()),
                'sort_order' => $overrides['sort_order'] ?? 0,
                'status'     => $overrides['status'] ?? ContentStatus::Published,
            ]));

        return $category;
    }

    // ─── Visibilidad por estado ───────────────────────────────────────────────

    public function test_api_returns_published_categories(): void
    {
        $this->makeCategory();

        $this->getJson(route('api.v1.categories.index'))
             ->assertOk()
             ->assertJsonCount(1, 'data');
    }

    public function test_api_excludes_draft_categories(): void
    {
        ProductCategory::factory()
            ->withTranslation()
            ->create(['status' => ContentStatus::Draft, 'slug' => 'draft-cat']);

        $this->getJson(route('api.v1.categories.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    public function test_api_excludes_archived_categories(): void
    {
        ProductCategory::factory()
            ->withTranslation()
            ->create(['status' => ContentStatus::Archived, 'slug' => 'arch-cat']);

        $this->getJson(route('api.v1.categories.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    public function test_api_excludes_soft_deleted_categories(): void
    {
        $category = $this->makeCategory();
        $category->delete();

        $this->getJson(route('api.v1.categories.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    // ─── Garantía de contrato: name nunca null ────────────────────────────────

    public function test_api_excludes_published_categories_without_translation(): void
    {
        // A category published but with no ES translation must not appear in the API.
        ProductCategory::factory()->published()->create(['slug' => 'no-translation']);

        $this->getJson(route('api.v1.categories.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    public function test_api_name_is_never_null_for_returned_categories(): void
    {
        $this->makeCategory(['name' => 'Pasteles Especiales']);

        $response = $this->getJson(route('api.v1.categories.index'))->assertOk();

        foreach ($response->json('data') as $cat) {
            $this->assertNotNull($cat['name'], "Category {$cat['slug']} returned null name");
            $this->assertNotEmpty($cat['name']);
        }
    }

    // ─── Orden ───────────────────────────────────────────────────────────────

    public function test_api_returns_categories_ordered_by_sort_order(): void
    {
        $this->makeCategory(['slug' => 'cat-b', 'sort_order' => 10, 'name' => 'B']);
        $this->makeCategory(['slug' => 'cat-a', 'sort_order' => 1, 'name' => 'A']);

        $response = $this->getJson(route('api.v1.categories.index'))->assertOk();

        $data = $response->json('data');
        $this->assertCount(2, $data);
        $this->assertEquals('cat-a', $data[0]['slug']);
        $this->assertEquals('cat-b', $data[1]['slug']);
    }

    // ─── Estructura de respuesta ──────────────────────────────────────────────

    public function test_api_response_has_expected_keys(): void
    {
        $this->makeCategory(['name' => 'Tortas']);

        $this->getJson(route('api.v1.categories.index'))
             ->assertOk()
             ->assertJsonStructure([
                 'data' => [
                     '*' => [
                         'id',
                         'slug',
                         'name',
                         'description',
                         'sort_order',
                     ],
                 ],
             ]);
    }

    public function test_api_name_is_present_and_non_null(): void
    {
        $this->makeCategory(['name' => 'Postres']);

        $response = $this->getJson(route('api.v1.categories.index'))->assertOk();

        $this->assertNotNull($response->json('data.0.name'));
        $this->assertEquals('Postres', $response->json('data.0.name'));
    }
}
