<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreAppointmentRequest;
use App\Models\Appointment;
use App\Services\Crm\CrmNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function __construct(private readonly CrmNotifier $notifier) {}

    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        if ($this->isHoneypotTriggered($request)) {
            return response()->json(['message' => 'OK'], 201);
        }

        $tenant = app('tenant');

        $appointmentType = $tenant->activeAppointmentType();

        $appointment = Appointment::create([
            'tenant_id'           => $tenant->id,
            'appointment_type_id' => $appointmentType?->id,
            'name'                => $request->input('name'),
            'email'               => $request->input('email'),
            'phone'               => $request->input('phone'),
            'topic'               => $request->input('topic'),
            'requested_at'        => $request->input('requested_at'),
            'attributes'          => $request->input('attributes', []),
            'status'              => AppointmentStatus::Pending,
            'meta'                => [
                'ip'         => substr((string) $request->ip(), 0, 45),
                'user_agent' => substr((string) $request->userAgent(), 0, 250),
                'referrer'   => substr((string) $request->headers->get('referer'), 0, 250),
            ],
        ]);

        $this->notifier->notifyAppointmentRequested($appointment);

        return response()->json([
            'message' => 'Cita recibida. Te contactaremos para confirmar.',
            'data'    => [
                'id' => $appointment->id,
            ],
        ], 201);
    }

    private function isHoneypotTriggered(Request $request): bool
    {
        $value = trim((string) $request->input('website', ''));

        return $value !== '';
    }
}
