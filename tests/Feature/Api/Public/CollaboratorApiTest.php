<?php

namespace Tests\Feature\Api\Public;

use App\Models\Collaborator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CollaboratorApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_only_published_collaborators(): void
    {
        $this->setupTenant();

        Collaborator::factory()->withTranslation()->published()->create([
            'full_name' => 'Publicado Persona',
        ]);
        Collaborator::factory()->withTranslation()->create([
            'full_name' => 'Borrador Persona',
        ]);

        $this->withTenantHeader()
             ->getJson(route('api.v1.collaborators.index'))
             ->assertOk()
             ->assertJsonCount(1, 'data')
             ->assertJsonPath('data.0.full_name', 'Publicado Persona');
    }

    public function test_show_returns_collaborator_by_slug(): void
    {
        $this->setupTenant();
        Collaborator::factory()->withTranslation()->published()->create([
            'slug'      => 'maria-pastelera',
            'full_name' => 'María Pastelera',
        ]);

        $this->withTenantHeader()
             ->getJson(route('api.v1.collaborators.show', 'maria-pastelera'))
             ->assertOk()
             ->assertJsonPath('data.slug', 'maria-pastelera')
             ->assertJsonPath('data.full_name', 'María Pastelera');
    }

    public function test_show_404_for_unpublished(): void
    {
        $this->setupTenant();
        Collaborator::factory()->withTranslation()->create(['slug' => 'borrador-pers']);

        $this->withTenantHeader()
             ->getJson(route('api.v1.collaborators.show', 'borrador-pers'))
             ->assertNotFound();
    }

    public function test_response_structure(): void
    {
        $this->setupTenant();
        Collaborator::factory()->withTranslation()->published()->create();

        $this->withTenantHeader()
             ->getJson(route('api.v1.collaborators.index'))
             ->assertOk()
             ->assertJsonStructure([
                 'data' => [
                     '*' => ['id', 'slug', 'full_name', 'role_label', 'bio', 'photo', 'email', 'phone', 'social', 'sort_order', 'published_at'],
                 ],
             ]);
    }
}
