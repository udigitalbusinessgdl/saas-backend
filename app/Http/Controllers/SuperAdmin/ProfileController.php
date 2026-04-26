<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\User\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly UserManagementService $service) {}

    public function edit(): View
    {
        return view('super-admin.profile.edit', [
            'user' => auth()->user(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $request->user()->update(['name' => $request->validated('name')]);

        return back()->with('success', 'Perfil actualizado.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $this->service->changeOwnPassword(
            $request->user(),
            $request->validated('password'),
        );

        return back()->with('success', 'Contraseña actualizada correctamente.');
    }
}
