<?php

namespace Tests\Feature\Tenant;

use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthLoginTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_login_sets_first_login_at_and_last_login_at(): void
    {
        $tenant = Tenant::factory()->create(['slug' => 'tracking-tenant']);
        $user = User::factory()->create([
            'email'    => 'fresh@user.com',
            'password' => Hash::make('password'),
        ]);
        TenantUser::create([
            'tenant_id' => $tenant->id,
            'user_id'   => $user->id,
            'role'      => 'admin',
        ]);

        $this->assertNull($user->first_login_at);
        $this->assertNull($user->last_login_at);

        $this->post(route('admin.login.post'), [
            'email'    => 'fresh@user.com',
            'password' => 'password',
        ]);

        $user->refresh();
        $this->assertNotNull($user->first_login_at);
        $this->assertNotNull($user->last_login_at);
    }

    public function test_subsequent_login_only_updates_last_login_at(): void
    {
        $tenant = Tenant::factory()->create(['slug' => 'subsequent-tenant']);
        $firstLogin = now()->subDays(7);
        $user = User::factory()->create([
            'email'          => 'returning@user.com',
            'password'       => Hash::make('password'),
            'first_login_at' => $firstLogin,
            'last_login_at'  => $firstLogin,
        ]);
        TenantUser::create([
            'tenant_id' => $tenant->id,
            'user_id'   => $user->id,
            'role'      => 'admin',
        ]);

        $this->post(route('admin.login.post'), [
            'email'    => 'returning@user.com',
            'password' => 'password',
        ]);

        $user->refresh();
        $this->assertEquals($firstLogin->timestamp, $user->first_login_at->timestamp);
        $this->assertGreaterThan($firstLogin->timestamp, $user->last_login_at->timestamp);
    }

    public function test_super_admin_login_also_records_tracking(): void
    {
        $sa = User::factory()->superAdmin()->create([
            'email'    => 'sa@x.com',
            'password' => Hash::make('password'),
        ]);

        $this->assertNull($sa->first_login_at);

        $this->post(route('admin.login.post'), [
            'email'    => 'sa@x.com',
            'password' => 'password',
        ]);

        $sa->refresh();
        $this->assertNotNull($sa->first_login_at);
        $this->assertNotNull($sa->last_login_at);
    }
}
