<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TransitionAppointmentRequest;
use App\Models\Appointment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Appointment::class);

        $statusFilter = $request->query('status');
        $dateFrom     = $request->query('from');
        $dateTo       = $request->query('to');
        $search       = trim((string) $request->query('q', ''));

        $appointments = Appointment::query()
            ->when($statusFilter, fn ($q, $s) => $q->where('status', $s))
            ->when($dateFrom, fn ($q, $d) => $q->whereDate('requested_at', '>=', $d))
            ->when($dateTo,   fn ($q, $d) => $q->whereDate('requested_at', '<=', $d))
            ->when($search, fn ($q, $term) => $q->where(function ($w) use ($term): void {
                $w->where('name', 'like', "%{$term}%")
                  ->orWhere('email', 'like', "%{$term}%");
            }))
            ->orderBy('requested_at')
            ->paginate(25)
            ->withQueryString();

        $counts = [
            'all'       => Appointment::count(),
            'pending'   => Appointment::where('status', AppointmentStatus::Pending)->count(),
            'completed' => Appointment::where('status', AppointmentStatus::Completed)->count(),
            'cancelled' => Appointment::where('status', AppointmentStatus::Cancelled)->count(),
        ];

        // Citas pendientes para HOY — sección "recordatorio" arriba del listado.
        $appointmentsToday = Appointment::where('status', AppointmentStatus::Pending)
            ->whereDate('requested_at', today())
            ->orderBy('requested_at')
            ->get();

        return view('admin.appointments.index', compact(
            'appointments', 'counts', 'statusFilter', 'dateFrom', 'dateTo', 'search', 'appointmentsToday'
        ));
    }

    public function show(Appointment $appointment): View
    {
        $this->authorize('view', $appointment);

        $appointment->load('decidedBy', 'lead');

        return view('admin.appointments.show', compact('appointment'));
    }

    public function transition(TransitionAppointmentRequest $request, Appointment $appointment): RedirectResponse
    {
        $target = AppointmentStatus::from((string) $request->validated()['status']);

        $appointment->update([
            'status'        => $target,
            'decided_at'    => now(),
            'decided_by'    => $request->user()->id,
            'decision_note' => $request->input('decision_note'),
        ]);

        return back()->with('success', "Cita actualizada a '{$target->label()}'.");
    }

    public function destroy(Appointment $appointment): RedirectResponse
    {
        $this->authorize('delete', $appointment);

        $appointment->delete();

        return redirect()
            ->route('admin.appointments.index')
            ->with('success', 'Cita archivada.');
    }
}
