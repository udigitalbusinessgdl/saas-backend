<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Flujo de reset de contraseña vía Laravel Password broker.
 *
 * Funciona para super-admins y tenant users — el broker no distingue. El
 * correo siempre sale del mailer del sistema (no del SMTP del tenant). Ver
 * `User::sendPasswordResetNotification()` para el override de notification
 * → mailable propio.
 *
 * Anti-enumeración: la respuesta a `sendLink` es la misma exista o no el
 * email — nunca se revela si una cuenta existe.
 */
class PasswordResetController extends Controller
{
    public function showRequestForm(): View
    {
        return view('admin.auth.forgot');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // Auditar la solicitud SOLO si el user existe — pero la respuesta al
        // cliente es la misma en cualquier caso (no leak de enumeration).
        if ($user = User::where('email', $request->input('email'))->first()) {
            AuditService::log(
                $user,
                'password.reset.requested',
                null,
                meta: ['ip' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 200)],
            );
        }

        Password::sendResetLink($request->only('email'));

        return back()->with('status',
            'Si la cuenta existe, recibirás un correo con instrucciones en los próximos minutos.');
    }

    public function showResetForm(string $token, Request $request): View
    {
        return view('admin.auth.reset', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token'    => ['required', 'string'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password'            => Hash::make($password),
                    'remember_token'      => Str::random(60),
                    'password_changed_at' => now(),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            if ($user = User::where('email', $request->input('email'))->first()) {
                AuditService::log(
                    $user,
                    'password.reset.completed',
                    null,
                    meta: ['ip' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 200)],
                );
            }

            return redirect()
                ->route('admin.login')
                ->with('success', 'Contraseña actualizada. Inicia sesión con tu nueva password.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }
}
