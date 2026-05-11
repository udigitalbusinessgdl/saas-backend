<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePromotionRequest;
use App\Http\Requests\Admin\UpdatePromotionRequest;
use App\Models\MediaAsset;
use App\Models\Product;
use App\Models\Promotion;
use App\Services\Promotion\PromotionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function __construct(private readonly PromotionService $service) {}

    public function index(): View
    {
        $this->authorize('viewAny', Promotion::class);

        $promotions = Promotion::withTrashed()
            ->with('translations', 'esTranslation', 'media')
            ->orderByDesc('priority')
            ->orderByDesc('start_at')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.promotions.index', compact('promotions'));
    }

    public function create(): View
    {
        $this->authorize('create', Promotion::class);

        $mediaAssets = MediaAsset::whereNull('deleted_at')
            ->orderByDesc('created_at')
            ->get();

        $products = Product::with('translations', 'esTranslation')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get();

        return view('admin.promotions.create', compact('mediaAssets', 'products'));
    }

    public function store(StorePromotionRequest $request): RedirectResponse
    {
        $this->service->store($request->validated(), $request->user());

        return redirect()
            ->route('admin.promotions.index')
            ->with('success', __('admin.promotions.created'));
    }

    public function show(Promotion $promotion): View
    {
        $this->authorize('view', $promotion);

        $promotion->load('translations', 'esTranslation', 'media', 'products.esTranslation', 'createdBy');

        $auditLogs = \Illuminate\Support\Facades\DB::table('audit_logs')
            ->where('auditable_type', Promotion::class)
            ->where('auditable_id', $promotion->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('admin.promotions.show', compact('promotion', 'auditLogs'));
    }

    public function edit(Promotion $promotion): View
    {
        $this->authorize('update', $promotion);

        $promotion->load('translations', 'esTranslation', 'media', 'products');

        $mediaAssets = MediaAsset::whereNull('deleted_at')
            ->orderByDesc('created_at')
            ->get();

        $products = Product::with('translations', 'esTranslation')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get();

        $linkedProductIds = $promotion->products->pluck('id')->all();

        return view('admin.promotions.edit', compact('promotion', 'mediaAssets', 'products', 'linkedProductIds'));
    }

    public function update(UpdatePromotionRequest $request, Promotion $promotion): RedirectResponse
    {
        $this->service->update($promotion, $request->validated(), $request->user());

        return redirect()
            ->route('admin.promotions.index')
            ->with('success', __('admin.promotions.updated'));
    }

    public function destroy(Promotion $promotion): RedirectResponse
    {
        $this->authorize('delete', $promotion);

        $this->service->delete($promotion, auth()->user());

        return redirect()
            ->route('admin.promotions.index')
            ->with('success', __('admin.promotions.deleted'));
    }

    public function publish(Promotion $promotion): RedirectResponse
    {
        $this->authorize('publish', $promotion);

        $this->service->publish($promotion, auth()->user());

        return back()->with('success', __('admin.promotions.published'));
    }

    public function archive(Promotion $promotion): RedirectResponse
    {
        $this->authorize('archive', $promotion);

        $this->service->archive($promotion, auth()->user());

        return back()->with('success', __('admin.promotions.archived'));
    }

    public function restore(int $id): RedirectResponse
    {
        $promotion = Promotion::withTrashed()->findOrFail($id);

        $this->authorize('restore', $promotion);

        $this->service->restore($promotion, auth()->user());

        return redirect()
            ->route('admin.promotions.index')
            ->with('success', __('admin.promotions.restored'));
    }
}
