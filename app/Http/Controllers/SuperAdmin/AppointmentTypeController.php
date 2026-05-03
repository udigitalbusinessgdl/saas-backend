<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StoreAppointmentTypeRequest;
use App\Http\Requests\SuperAdmin\UpdateAppointmentTypeRequest;
use App\Models\AppointmentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AppointmentTypeController extends Controller
{
    public function index(): View
    {
        $types = AppointmentType::withCount(['tenants', 'appointments'])
            ->orderBy('label')
            ->paginate(25);

        return view('super-admin.appointment-types.index', compact('types'));
    }

    public function create(): View
    {
        return view('super-admin.appointment-types.create');
    }

    public function store(StoreAppointmentTypeRequest $request): RedirectResponse
    {
        $type = AppointmentType::create($request->validated());

        return redirect()
            ->route('super-admin.appointment-types.index')
            ->with('success', "Tipo de cita '{$type->label}' creado.");
    }

    public function edit(AppointmentType $appointment_type): View
    {
        $appointment_type->loadCount(['tenants', 'appointments']);

        return view('super-admin.appointment-types.edit', ['type' => $appointment_type]);
    }

    public function update(UpdateAppointmentTypeRequest $request, AppointmentType $appointment_type): RedirectResponse
    {
        $appointment_type->update($request->validated());

        return redirect()
            ->route('super-admin.appointment-types.index')
            ->with('success', "Tipo de cita '{$appointment_type->label}' actualizado.");
    }

    public function destroy(AppointmentType $appointment_type): RedirectResponse
    {
        if ($appointment_type->tenants()->exists()) {
            return back()->with('error',
                "No se puede borrar '{$appointment_type->label}': tiene tenants asignados. Desasígnalo primero.");
        }

        if ($appointment_type->appointments()->exists()) {
            return back()->with('error',
                "No se puede borrar '{$appointment_type->label}': hay citas creadas con este tipo.");
        }

        $appointment_type->delete();

        return redirect()
            ->route('super-admin.appointment-types.index')
            ->with('success', "Tipo de cita '{$appointment_type->label}' archivado.");
    }
}
