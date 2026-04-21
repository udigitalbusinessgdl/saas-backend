<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Promotion;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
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
        ];

        return view('admin.dashboard.index', compact('stats'));
    }
}
