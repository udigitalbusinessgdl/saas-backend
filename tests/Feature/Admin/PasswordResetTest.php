<?php

namespace Tests\Feature\Admin;

use App\Mail\PasswordResetMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_form_renders_for_guests(): void
    {
        $this->get(route('admin.password.request'))
            ->assertOk()
            ->assertSee('Recuperar contraseña');
    }

    public function test_send_link_dispatches_mail_for_existing_user(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'user@example.test']);

        $this->post(route('admin.password.email'), ['email' => 'user@example.test'])
             ->assertRedirect()
             ->assertSessionHas('status');

        Mail::assertSent(PasswordResetMail::class, fn ($mail) => $mail->hasTo($user->email));
    }

    public function test_send_link_does_not_leak_existence_of_unknown_email(): void
    {
        Mail::fake();

        // Mismo response para email no registrado: no se manda mail, pero el
        // status flash es idéntico.
        $this->post(route('admin.password.email'), ['email' => 'unknown@example.test'])
             ->assertRedirect()
             ->assertSessionHas('status');

        Mail::assertNotSent(PasswordResetMail::class);
    }

    public function test_reset_updates_password_with_valid_token(): void
    {
        $user = User::factory()->create([
            'email'    => 'user@example.test',
            'password' => Hash::make('old-password'),
        ]);

        $token = Password::createToken($user);

        $this->post(route('admin.password.update'), [
            'token'                 => $token,
            'email'                 => $user->email,
            'password'              => 'new-password-strong',
            'password_confirmation' => 'new-password-strong',
        ])->assertRedirect(route('admin.login'));

        $this->assertTrue(Hash::check('new-password-strong', $user->fresh()->password));
    }

    public function test_reset_rejects_invalid_token(): void
    {
        $user = User::factory()->create([
            'email'    => 'user@example.test',
            'password' => Hash::make('old-password'),
        ]);

        $this->post(route('admin.password.update'), [
            'token'                 => 'invalid-token',
            'email'                 => $user->email,
            'password'              => 'new-password-strong',
            'password_confirmation' => 'new-password-strong',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }
}
