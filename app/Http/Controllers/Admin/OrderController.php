<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RefundOrderRequest;
use App\Http\Requests\Admin\TransitionOrderRequest;
use App\Models\Location;
use App\Models\Order;
use App\Services\Order\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $service) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Order::class);

        $query = Order::query()
            ->with(['items', 'location.esTranslation'])
            ->orderByDesc('created_at');

        // Default = "active" (paid + preparing + ready_for_pickup). Si el user
        // explícitamente pide "all" no aplicamos filtro; cualquier otro valor se
        // interpreta como un OrderStatus puntual.
        $status = $request->string('status')->toString() ?: 'active';
        if ($status === 'active') {
            $query->whereIn('status', collect(OrderStatus::activeStatuses())->map->value);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($from = $request->date('from')) {
            $query->where('pickup_at', '>=', $from);
        }
        if ($to = $request->date('to')) {
            $query->where('pickup_at', '<=', $to);
        }

        // Location_admin queda fijado a su sucursal — el query param de
        // location_id se ignora si lo intenta forzar.
        $tenantUser = $request->user()->currentTenantUser();
        $lockedLocation = null;
        if ($tenantUser && $tenantUser->isLocationAdmin() && $tenantUser->location_id) {
            $query->where('location_id', $tenantUser->location_id);
            $lockedLocation = Location::with('esTranslation')->find($tenantUser->location_id);
        } elseif ($locationId = $request->integer('location_id')) {
            $query->where('location_id', $locationId);
        }

        $orders = $query->paginate(20)->withQueryString();

        $statusOptions = collect(OrderStatus::cases())
            ->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]);

        $locations = $lockedLocation
            ? collect()
            : Location::with('esTranslation')->orderBy('sort_order')->get();

        $counts = [
            'unattended' => Order::whereIn('status', collect(OrderStatus::unattendedStatuses())->map->value)
                ->when($lockedLocation, fn ($q) => $q->where('location_id', $lockedLocation->id))
                ->count(),
        ];

        return view('admin.orders.index', compact(
            'orders', 'statusOptions', 'locations', 'counts', 'status', 'lockedLocation'
        ));
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        $order->load(['items.product', 'location.esTranslation', 'statusHistory.user']);

        return view('admin.orders.show', compact('order'));
    }

    public function transition(TransitionOrderRequest $request, Order $order): RedirectResponse
    {
        $to = OrderStatus::from($request->validated('to'));

        try {
            $this->service->transition($order, $to, $request->user(), $request->validated('reason'));
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pedido actualizado a: '.$to->label());
    }

    public function refund(RefundOrderRequest $request, Order $order): RedirectResponse
    {
        $this->service->markRefunded($order, $request->user(), $request->validated('reason'));

        return back()->with('success', 'Pedido marcado como devuelto. Recuerda procesar el reembolso en Stripe manualmente si aplica.');
    }
}
