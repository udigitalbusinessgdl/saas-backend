<?php

namespace Tests\Feature\Api\Public;

use App\Models\BlogPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogPostApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_only_published_posts(): void
    {
        $this->setupTenant();

        BlogPost::factory()->withTranslation('Publicado')->published()->create();
        BlogPost::factory()->withTranslation('Borrador')->create();
        BlogPost::factory()->withTranslation('Archivado')->archived()->create();

        $this->withTenantHeader()
             ->getJson(route('api.v1.blog-posts.index'))
             ->assertOk()
             ->assertJsonCount(1, 'data')
             ->assertJsonPath('data.0.title', 'Publicado');
    }

    public function test_index_excludes_soft_deleted(): void
    {
        $this->setupTenant();
        $post = BlogPost::factory()->withTranslation()->published()->create();
        $post->delete();

        $this->withTenantHeader()
             ->getJson(route('api.v1.blog-posts.index'))
             ->assertOk()
             ->assertJsonCount(0, 'data');
    }

    public function test_show_returns_full_body(): void
    {
        $this->setupTenant();
        $post = BlogPost::factory()->published()->create(['slug' => 'mi-post']);
        $post->translations()->create([
            'lang_code' => 'es',
            'title'     => 'Mi Post',
            'body'      => '<p>Cuerpo completo</p>',
        ]);

        $this->withTenantHeader()
             ->getJson(route('api.v1.blog-posts.show', 'mi-post'))
             ->assertOk()
             ->assertJsonPath('data.slug', 'mi-post')
             ->assertJsonPath('data.title', 'Mi Post')
             ->assertJsonPath('data.body', '<p>Cuerpo completo</p>');
    }

    public function test_show_404_for_unknown_or_unpublished(): void
    {
        $this->setupTenant();
        BlogPost::factory()->withTranslation()->create(['slug' => 'borrador-slug']);

        $this->withTenantHeader()
             ->getJson(route('api.v1.blog-posts.show', 'no-existe'))
             ->assertNotFound();

        $this->withTenantHeader()
             ->getJson(route('api.v1.blog-posts.show', 'borrador-slug'))
             ->assertNotFound();
    }

    public function test_index_pagination_meta_present(): void
    {
        $this->setupTenant();
        BlogPost::factory()->count(3)->withTranslation()->published()->create();

        $this->withTenantHeader()
             ->getJson(route('api.v1.blog-posts.index'))
             ->assertOk()
             ->assertJsonStructure(['data', 'meta' => ['current_page', 'last_page', 'per_page', 'total']])
             ->assertJsonPath('meta.total', 3);
    }
}
