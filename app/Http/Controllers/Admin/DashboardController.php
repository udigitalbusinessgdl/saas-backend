<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\ContentStatus;
use App\Enums\LeadStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Lead;
use App\Models\MediaAsset;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Promotion;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $tenant = app('tenant');

        $stats = [
            'categories'  => ProductCategory::whereNull('deleted_at')->count(),
            'products'    => Product::whereNull('deleted_at')->count(),
            'published'   => Product::whereNull('deleted_at')->where('status', ContentStatus::Published)->count(),
            'drafts'      => Product::whereNull('deleted_at')->where('status', ContentStatus::Draft)->count(),
            'promotions'  => Promotion::whereNull('deleted_at')->count(),
            'promotions_active' => Promotion::whereNull('deleted_at')
                ->where('status', ContentStatus::Published)
                ->where(fn ($q) => $q->whereNull('start_at')->orWhere('start_at', '<=', now()))
                ->where(fn ($q) => $q->whereNull('end_at')->orWhere('end_at', '>=', now()))
                ->count(),
            'media'       => MediaAsset::whereNull('deleted_at')->count(),
            'orders_total'      => Order::count(),
            'orders_unattended' => Order::whereIn('status', collect(OrderStatus::unattendedStatuses())->map->value)->count(),
            'orders_today'      => Order::whereDate('pickup_at', today())->whereNotIn('status', ['cancelled', 'refunded', 'payment_failed'])->count(),
            // CRM: solo se calculan si el módulo está activo para el tenant.
            'leads_new'            => $tenant?->hasModule('leads') ? Lead::where('status', LeadStatus::New_)->count() : 0,
            'appointments_pending' => $tenant?->hasModule('appointments') ? Appointment::where('status', AppointmentStatus::Pending)->count() : 0,
        ];

        $recentUnattendedOrders = Order::whereIn('status', collect(OrderStatus::unattendedStatuses())->map->value)
            ->with('location.esTranslation')
            ->orderBy('pickup_at')
            ->limit(5)
            ->get();

        // Citas pendientes para HOY — se renderiza como card de recordatorio
        // si el módulo de citas está activo y hay al menos 1.
        $appointmentsToday = $tenant?->hasModule('appointments')
            ? Appointment::where('status', AppointmentStatus::Pending)
                ->whereDate('requested_at', today())
                ->orderBy('requested_at')
                ->get()
            : collect();

        return view('admin.dashboard.index', compact(
            'stats', 'recentUnattendedOrders', 'appointmentsToday'
        ));
    }
}
