<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'tenants_total'     => Tenant::withTrashed()->count(),
            'tenants_active'    => Tenant::where('status', 'active')->count(),
            'tenants_suspended' => Tenant::where('status', 'suspended')->count(),
            'tenants_archived'  => Tenant::onlyTrashed()->count(),
            'users_total'       => User::count(),
            'users_super_admin' => User::where('is_super_admin', true)->count(),
            'users_tenant'      => TenantUser::distinct('user_id')->count('user_id'),
        ];

        $recentTenants = Tenant::withTrashed()
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('super-admin.dashboard', compact('stats', 'recentTenants'));
    }
}
