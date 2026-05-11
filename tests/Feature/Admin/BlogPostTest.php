<?php

namespace Tests\Feature\Admin;

use App\Enums\ContentStatus;
use App\Models\BlogPost;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogPostTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return $this->tenantUser('admin');
    }

    private function actingAsTenant(User $user): self
    {
        return $this->session(['tenant_id' => $this->tenant->id])->actingAs($user);
    }

    public function test_admin_can_list_blog_posts(): void
    {
        $admin = $this->admin();
        BlogPost::factory()->withTranslation('Mi primer post')->create();

        $this->actingAsTenant($admin)
             ->get(route('admin.blog-posts.index'))
             ->assertOk()
             ->assertSee('Mi primer post');
    }

    public function test_admin_can_create_blog_post(): void
    {
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.blog-posts.store'), [
                 'title'    => 'Cómo hornear un pastel',
                 'subtitle' => 'Tips para principiantes',
                 'body'     => '<p>Hola mundo</p>',
             ])
             ->assertRedirect();

        $this->assertDatabaseHas('blog_posts', ['slug' => 'como-hornear-un-pastel']);
        $this->assertDatabaseHas('blog_post_translations', [
            'lang_code' => 'es',
            'title'     => 'Cómo hornear un pastel',
        ]);
    }

    public function test_store_fails_without_title(): void
    {
        $admin = $this->admin();

        $this->actingAsTenant($admin)
             ->post(route('admin.blog-posts.store'), [])
             ->assertSessionHasErrors('translations.es.title');
    }

    public function test_admin_can_update_blog_post(): void
    {
        $admin = $this->admin();
        $post  = BlogPost::factory()->withTranslation('Original')->create();

        $this->actingAsTenant($admin)
             ->put(route('admin.blog-posts.update', $post), [
                 'title' => 'Actualizado',
                 'body'  => '<p>nuevo</p>',
             ])
             ->assertRedirect();

        $this->assertDatabaseHas('blog_post_translations', [
            'blog_post_id' => $post->id,
            'title'        => 'Actualizado',
        ]);
    }

    public function test_admin_can_publish_archive_and_delete(): void
    {
        $admin = $this->admin();
        $post  = BlogPost::factory()->withTranslation()->create();

        $this->actingAsTenant($admin)
             ->post(route('admin.blog-posts.publish', $post))->assertRedirect();
        $this->assertDatabaseHas('blog_posts', ['id' => $post->id, 'status' => 'published']);

        $this->actingAsTenant($admin)
             ->post(route('admin.blog-posts.archive', $post))->assertRedirect();
        $this->assertDatabaseHas('blog_posts', ['id' => $post->id, 'status' => 'archived']);

        $this->actingAsTenant($admin)
             ->delete(route('admin.blog-posts.destroy', $post))->assertRedirect();
        $this->assertSoftDeleted('blog_posts', ['id' => $post->id]);

        $this->actingAsTenant($admin)
             ->post(route('admin.blog-posts.restore', $post->id))->assertRedirect();
        $this->assertNotSoftDeleted('blog_posts', ['id' => $post->id]);
    }

    public function test_editor_cannot_delete_blog_post(): void
    {
        $editor = $this->tenantUser('editor');
        $post   = BlogPost::factory()->withTranslation()->create();

        $this->actingAsTenant($editor)
             ->delete(route('admin.blog-posts.destroy', $post))
             ->assertForbidden();
    }

    public function test_blog_posts_are_isolated_per_tenant(): void
    {
        $tenantA = $this->setupTenant();
        $userA   = $this->tenantUser('admin', $tenantA);
        BlogPost::factory()->withTranslation('Post de A')->create();

        $tenantB = Tenant::factory()->create(['slug' => 'tenant-b']);
        $userB   = $this->tenantUser('admin', $tenantB);
        $this->bindTenant($tenantB);
        BlogPost::factory()->withTranslation('Post de B')->create();

        $this->session(['tenant_id' => $tenantB->id])
             ->actingAs($userB)
             ->get(route('admin.blog-posts.index'))
             ->assertOk()
             ->assertSee('Post de B')
             ->assertDontSee('Post de A');
    }
}
