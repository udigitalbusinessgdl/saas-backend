<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ScheduleAppointmentRequest;
use App\Http\Requests\Admin\TransitionLeadRequest;
use App\Models\Appointment;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Lead::class);

        $statusFilter = $request->query('status');
        $dateFrom     = $request->query('from');
        $dateTo       = $request->query('to');
        $search       = trim((string) $request->query('q', ''));

        $leads = Lead::with('product.esTranslation')
            ->when($statusFilter, fn ($q, $s) => $q->where('status', $s))
            ->when($dateFrom, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($dateTo,   fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($search, fn ($q, $term) => $q->where(function ($w) use ($term): void {
                $w->where('name', 'like', "%{$term}%")
                  ->orWhere('email', 'like', "%{$term}%");
            }))
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        $counts = [
            'all'       => Lead::count(),
            'new'       => Lead::where('status', LeadStatus::New_)->count(),
            'contacted' => Lead::where('status', LeadStatus::Contacted)->count(),
            'qualified' => Lead::where('status', LeadStatus::Qualified)->count(),
            'won'       => Lead::where('status', LeadStatus::Won)->count(),
            'lost'      => Lead::where('status', LeadStatus::Lost)->count(),
        ];

        return view('admin.leads.index', compact('leads', 'counts', 'statusFilter', 'dateFrom', 'dateTo', 'search'));
    }

    public function show(Lead $lead): View
    {
        $this->authorize('view', $lead);

        $lead->load('product.esTranslation', 'contactedBy', 'appointment');

        return view('admin.leads.show', compact('lead'));
    }

    public function transition(TransitionLeadRequest $request, Lead $lead): RedirectResponse
    {
        $target = LeadStatus::from((string) $request->validated()['status']);

        $updates = ['status' => $target];

        // Si transiciona a 'contacted' por primera vez, sellar contacted_at + by.
        if ($target === LeadStatus::Contacted && ! $lead->contacted_at) {
            $updates['contacted_at'] = now();
            $updates['contacted_by'] = $request->user()->id;
        }

        $lead->update($updates);

        return back()->with('success', "Lead actualizado a '{$target->label()}'.");
    }

    public function destroy(Lead $lead): RedirectResponse
    {
        $this->authorize('delete', $lead);

        $lead->delete();

        return redirect()
            ->route('admin.leads.index')
            ->with('success', 'Lead archivado.');
    }

    /**
     * Genera una cita desde el lead. Operación atómica:
     *  - Crea Appointment con datos del lead + lead_id apuntando al origen.
     *  - Mueve el lead a status `Scheduled`.
     *  - Si algo falla, ambos cambios revierten.
     *
     * El módulo `appointments` debe estar activo en el tenant — la ruta
     * está gateada por middleware:module:appointments en routes/web.php.
     */
    public function scheduleAppointment(ScheduleAppointmentRequest $request, Lead $lead): RedirectResponse
    {
        $data = $request->validated();

        $appointment = DB::transaction(function () use ($lead, $data) {
            $appt = Appointment::create([
                'lead_id'      => $lead->id,
                'name'         => $lead->name,
                'email'        => $lead->email,
                'phone'        => $lead->phone,
                'topic'        => $data['topic'] ?? null,
                'requested_at' => $data['requested_at'],
                'status'       => AppointmentStatus::Pending,
            ]);

            $lead->update(['status' => LeadStatus::Scheduled]);

            return $appt;
        });

        return redirect()
            ->route('admin.appointments.show', $appointment)
            ->with('success', "Cita agendada para {$appointment->requested_at->format('d/m/Y H:i')}.");
    }
}
