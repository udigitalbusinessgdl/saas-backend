<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use App\Models\Product;
use App\Services\Media\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductMediaController extends Controller
{
    public function __construct(private readonly MediaService $media) {}

    public function index(Product $product): View
    {
        $this->authorize('update', $product);

        $product->load(['esTranslation', 'media.uploadedBy']);

        // All available assets for attaching (not already attached)
        $attachedIds = $product->media->pluck('id');

        $available = MediaAsset::whereNotIn('id', $attachedIds)
            ->latest()
            ->paginate(20);

        return view('admin.products.media', compact('product', 'available'));
    }

    public function attach(Request $request, Product $product, MediaAsset $medium): RedirectResponse
    {
        $this->authorize('update', $product);

        $collection = $request->input('collection', 'gallery');

        $this->media->attach($medium, $product, $collection);

        return back()->with('success', __('admin.media.attached'));
    }

    public function detach(Request $request, Product $product, MediaAsset $medium): RedirectResponse
    {
        $this->authorize('update', $product);

        $collection = $request->input('collection', 'gallery');

        $this->media->detach($medium, $product, $collection);

        return back()->with('success', __('admin.media.detached'));
    }
}
