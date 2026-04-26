<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsTenant(User $user): self
    {
        return $this->withSession(['tenant_id' => $this->tenant->id])->actingAs($user);
    }

    public function test_user_can_view_own_profile(): void
    {
        $user = $this->tenantUser('admin');

        $this->actingAsTenant($user)
            ->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertSee('Mi información');
    }

    public function test_user_can_update_own_name(): void
    {
        $user = $this->tenantUser('admin');

        $this->actingAsTenant($user)
            ->put(route('admin.profile.update'), [
                'name' => 'Nombre Actualizado',
            ])
            ->assertRedirect();

        $this->assertEquals('Nombre Actualizado', $user->fresh()->name);
    }

    public function test_user_cannot_update_email_via_profile(): void
    {
        $user = $this->tenantUser('admin');
        $originalEmail = $user->email;

        $this->actingAsTenant($user)
            ->put(route('admin.profile.update'), [
                'name'  => 'X',
                'email' => 'hacker@x.com',
            ]);

        $this->assertEquals($originalEmail, $user->fresh()->email);
    }

    public function test_user_can_change_own_password(): void
    {
        $user = $this->tenantUser('admin');
        $user->update(['password' => Hash::make('oldpass123')]);

        $this->actingAsTenant($user)
            ->put(route('admin.profile.password'), [
                'current_password'      => 'oldpass123',
                'password'              => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
        $this->assertNotNull($user->fresh()->password_changed_at);
    }

    public function test_password_change_fails_with_wrong_current_password(): void
    {
        $user = $this->tenantUser('admin');
        $user->update(['password' => Hash::make('oldpass123')]);

        $this->actingAsTenant($user)
            ->put(route('admin.profile.password'), [
                'current_password'      => 'wrongpass',
                'password'              => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('oldpass123', $user->fresh()->password));
    }

    public function test_password_change_fails_with_same_password(): void
    {
        $user = $this->tenantUser('admin');
        $user->update(['password' => Hash::make('samepass123')]);

        $this->actingAsTenant($user)
            ->put(route('admin.profile.password'), [
                'current_password'      => 'samepass123',
                'password'              => 'samepass123',
                'password_confirmation' => 'samepass123',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_password_change_fails_when_confirmation_does_not_match(): void
    {
        $user = $this->tenantUser('admin');
        $user->update(['password' => Hash::make('oldpass123')]);

        $this->actingAsTenant($user)
            ->put(route('admin.profile.password'), [
                'current_password'      => 'oldpass123',
                'password'              => 'newpass123',
                'password_confirmation' => 'differentpass',
            ])
            ->assertSessionHasErrors('password');
    }
}
