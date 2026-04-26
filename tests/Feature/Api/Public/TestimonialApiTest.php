<?php

namespace Tests\Feature\Api\Public;

use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TestimonialApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_only_published_testimonials(): void
    {
        $this->setupTenant();

        Testimonial::factory()->withTranslation('Publicado')->published()->create([
            'customer_name' => 'Pub Customer',
        ]);
        Testimonial::factory()->withTranslation('Borrador')->create();

        $this->withTenantHeader()
             ->getJson(route('api.v1.testimonials.index'))
             ->assertOk()
             ->assertJsonCount(1, 'data')
             ->assertJsonPath('data.0.customer_name', 'Pub Customer');
    }

    public function test_response_structure(): void
    {
        $this->setupTenant();
        Testimonial::factory()->withTranslation()->published()->create();

        $this->withTenantHeader()
             ->getJson(route('api.v1.testimonials.index'))
             ->assertOk()
             ->assertJsonStructure([
                 'data' => [
                     '*' => ['id', 'customer_name', 'customer_title', 'rating', 'body', 'avatar', 'sort_order', 'published_at'],
                 ],
             ]);
    }

    public function test_ordered_by_sort_order(): void
    {
        $this->setupTenant();
        Testimonial::factory()->withTranslation('Tercero')->published()->create([
            'customer_name' => 'C', 'sort_order' => 2,
        ]);
        Testimonial::factory()->withTranslation('Primero')->published()->create([
            'customer_name' => 'A', 'sort_order' => 0,
        ]);
        Testimonial::factory()->withTranslation('Segundo')->published()->create([
            'customer_name' => 'B', 'sort_order' => 1,
        ]);

        $response = $this->withTenantHeader()
            ->getJson(route('api.v1.testimonials.index'))
            ->assertOk();

        $names = collect($response->json('data'))->pluck('customer_name')->all();
        $this->assertEquals(['A', 'B', 'C'], $names);
    }
}
