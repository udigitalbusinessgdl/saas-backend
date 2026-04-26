<?php

namespace Tests\Feature\Api\Public;

use App\Enums\ContentStatus;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return $this->tenantUser('admin');
    }

    private function makeLocation(array $overrides = []): Location
    {
        $admin    = $this->admin();
        $location = Location::create(array_merge([
            'slug'         => 'loc-' . uniqid(),
            'address'      => 'Calle Falsa 123',
            'country_code' => 'MX',
            'status'       => ContentStatus::Published,
            'sort_order'   => 0,
            'created_by'   => $admin->id,
            'updated_by'   => $admin->id,
        ], $overrides));

        $location->translations()->create([
            'lang_code' => 'es',
            'name'      => $overrides['name'] ?? 'Sucursal Test',
        ]);

        return $location;
    }

    // ─── Visibilidad por estado ───────────────────────────────────────────────

    public function test_api_returns_published_locations(): void
    {
        $this->makeLocation();

        $this->withTenantHeader()->getJson(route('api.v1.locations.index'))
             ->assertOk()
             ->assertJsonCount(1, 'data');
    }

    public function test_api_excludes_draft_locations(): void
    {
        $this->makeLocation(['status' => ContentStatus::Draft]);

        $this->withTenantHeader()->getJson(route('api.v1.locations.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    public function test_api_excludes_archived_locations(): void
    {
        $this->makeLocation(['status' => ContentStatus::Archived]);

        $this->withTenantHeader()->getJson(route('api.v1.locations.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    public function test_api_excludes_soft_deleted_locations(): void
    {
        $location = $this->makeLocation();
        $location->delete();

        $this->withTenantHeader()->getJson(route('api.v1.locations.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    // ─── Orden ────────────────────────────────────────────────────────────────

    public function test_api_returns_locations_ordered_by_sort_order(): void
    {
        $this->makeLocation(['slug' => 'loc-b', 'sort_order' => 10, 'name' => 'B']);
        $this->makeLocation(['slug' => 'loc-a', 'sort_order' => 1, 'name' => 'A']);

        $response = $this->withTenantHeader()->getJson(route('api.v1.locations.index'))->assertOk();

        $data = $response->json('data');
        $this->assertCount(2, $data);
        $this->assertEquals('loc-a', $data[0]['slug']);
        $this->assertEquals('loc-b', $data[1]['slug']);
    }

    // ─── Estructura de respuesta ──────────────────────────────────────────────

    public function test_api_response_has_expected_keys(): void
    {
        $this->makeLocation([
            'lat'   => 19.4326,
            'lng'   => -99.1332,
            'phone' => '+525551234567',
        ]);

        $this->withTenantHeader()->getJson(route('api.v1.locations.index'))
             ->assertOk()
             ->assertJsonStructure([
                 'data' => [
                     '*' => [
                         'id',
                         'slug',
                         'name',
                         'description',
                         'hours_text',
                         'address',
                         'city',
                         'state',
                         'country_code',
                         'latitude',
                         'longitude',
                         'maps_url',
                         'whatsapp_url',
                         'phone',
                         'phones',
                         'email',
                         'is_primary',
                         'sort_order',
                     ],
                 ],
             ]);
    }

    public function test_lat_lng_are_cast_to_floats_when_present(): void
    {
        $this->makeLocation(['lat' => 19.4326, 'lng' => -99.1332]);

        $response = $this->withTenantHeader()->getJson(route('api.v1.locations.index'))->assertOk();

        $loc = $response->json('data.0');
        $this->assertIsFloat($loc['latitude']);
        $this->assertIsFloat($loc['longitude']);
    }

    public function test_lat_lng_are_null_when_not_set(): void
    {
        $this->makeLocation(['lat' => null, 'lng' => null]);

        $response = $this->withTenantHeader()->getJson(route('api.v1.locations.index'))->assertOk();

        $loc = $response->json('data.0');
        $this->assertNull($loc['latitude']);
        $this->assertNull($loc['longitude']);
    }

    public function test_phones_defaults_to_empty_array(): void
    {
        $this->makeLocation(['phones' => null]);

        $response = $this->withTenantHeader()->getJson(route('api.v1.locations.index'))->assertOk();

        $loc = $response->json('data.0');
        $this->assertIsArray($loc['phones']);
        $this->assertEmpty($loc['phones']);
    }

    public function test_is_primary_returns_boolean(): void
    {
        $this->makeLocation(['is_primary' => true]);

        $response = $this->withTenantHeader()->getJson(route('api.v1.locations.index'))->assertOk();

        $loc = $response->json('data.0');
        $this->assertTrue($loc['is_primary']);
    }
}
