<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use App\Models\Product;
use App\Services\Media\MediaConstraints;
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

        $attachedIds = $product->media->pluck('id');

        $available = MediaAsset::whereNotIn('id', $attachedIds)
            ->latest()
            ->paginate(20);

        $remainingSlots = MediaConstraints::productRemainingImageSlots($product);
        $imageCap       = MediaConstraints::MAX_PRODUCT_GALLERY_IMAGES;
        $currentCount   = MediaConstraints::productImagesCount($product);

        return view('admin.products.media',
            compact('product', 'available', 'remainingSlots', 'imageCap', 'currentCount'));
    }

    public function attach(Request $request, Product $product, MediaAsset $medium): RedirectResponse
    {
        $this->authorize('update', $product);

        $collection = $request->input('collection', 'gallery');

        // Tope: 8 imágenes por producto en collection 'gallery'.
        if ($collection === 'gallery' && MediaConstraints::productHasReachedImageCap($product)) {
            return back()->with('error',
                'Este producto ya tiene el máximo de '.MediaConstraints::MAX_PRODUCT_GALLERY_IMAGES.
                ' imágenes. Desvincula alguna antes de agregar otra.');
        }

        // Solo imágenes en gallery del producto (no videos).
        if ($collection === 'gallery' && ! MediaConstraints::isImage($medium->mime_type)) {
            return back()->with('error',
                'Solo puedes adjuntar imágenes al gallery del producto. Los videos no son compatibles aquí.');
        }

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
