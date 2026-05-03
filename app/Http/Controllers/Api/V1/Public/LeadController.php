<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Enums\ContentStatus;
use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreLeadRequest;
use App\Models\Lead;
use App\Models\Product;
use App\Services\Crm\CrmNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    public function __construct(private readonly CrmNotifier $notifier) {}

    public function store(StoreLeadRequest $request): JsonResponse
    {
        // Honeypot: si el campo `website` viene lleno, asumimos bot. Devolvemos
        // 201 fake sin crear nada — el bot no aprende que su payload fue
        // detectado.
        if ($this->isHoneypotTriggered($request)) {
            return response()->json(['message' => 'OK'], 201);
        }

        $tenant  = app('tenant');
        $product = Product::where('tenant_id', $tenant->id)
            ->where('slug', $request->input('product_slug'))
            ->where('status', ContentStatus::Published)
            ->firstOrFail();

        // Tipo de lead activo del tenant (modelo B: 0 o 1). Puede ser null si
        // el super-admin no le asignó tipo — el lead se crea sin tipo.
        $leadType = $tenant->activeLeadType();

        $lead = Lead::create([
            'tenant_id'    => $tenant->id,
            'product_id'   => $product->id,
            'lead_type_id' => $leadType?->id,
            'name'         => $request->input('name'),
            'email'        => $request->input('email'),
            'phone'        => $request->input('phone'),
            'message'      => $request->input('message'),
            'attributes'   => $request->input('attributes', []),
            'status'       => LeadStatus::New_,
            'meta'         => [
                'ip'         => substr((string) $request->ip(), 0, 45),
                'user_agent' => substr((string) $request->userAgent(), 0, 250),
                'referrer'   => substr((string) $request->headers->get('referer'), 0, 250),
            ],
        ]);

        $this->notifier->notifyLeadCreated($lead);

        return response()->json([
            'message' => 'Lead recibido. Te contactaremos pronto.',
            'data'    => [
                'id' => $lead->id,
            ],
        ], 201);
    }

    private function isHoneypotTriggered(Request $request): bool
    {
        $value = trim((string) $request->input('website', ''));

        return $value !== '';
    }
}
