<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AddGalleryItemRequest;
use App\Http\Requests\Admin\StoreGalleryRequest;
use App\Http\Requests\Admin\UpdateGalleryRequest;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\MediaAsset;
use App\Services\Gallery\GalleryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function __construct(private readonly GalleryService $service) {}

    public function index(): View
    {
        $this->authorize('viewAny', Gallery::class);

        $galleries = Gallery::withTrashed()
            ->with('translations', 'esTranslation')
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.galleries.index', compact('galleries'));
    }

    public function create(): View
    {
        $this->authorize('create', Gallery::class);

        return view('admin.galleries.create');
    }

    public function store(StoreGalleryRequest $request): RedirectResponse
    {
        $gallery = $this->service->store($request->validated(), $request->user());

        return redirect()
            ->route('admin.galleries.show', $gallery)
            ->with('success', __('admin.galleries.created'));
    }

    public function show(Gallery $gallery): View
    {
        $this->authorize('view', $gallery);

        $gallery->load(['translations', 'esTranslation', 'items.media']);

        $availableMedia = MediaAsset::whereNull('deleted_at')
            ->orderByDesc('created_at')
            ->get();

        return view('admin.galleries.show', compact('gallery', 'availableMedia'));
    }

    public function edit(Gallery $gallery): View
    {
        $this->authorize('update', $gallery);

        $gallery->load('translations', 'esTranslation');

        return view('admin.galleries.edit', compact('gallery'));
    }

    public function update(UpdateGalleryRequest $request, Gallery $gallery): RedirectResponse
    {
        $this->service->update($gallery, $request->validated(), $request->user());

        return redirect()
            ->route('admin.galleries.show', $gallery)
            ->with('success', __('admin.galleries.updated'));
    }

    public function destroy(Gallery $gallery): RedirectResponse
    {
        $this->authorize('delete', $gallery);

        $this->service->delete($gallery, auth()->user());

        return redirect()
            ->route('admin.galleries.index')
            ->with('success', __('admin.galleries.deleted'));
    }

    public function publish(Gallery $gallery): RedirectResponse
    {
        $this->authorize('publish', $gallery);

        $this->service->publish($gallery, auth()->user());

        return back()->with('success', __('admin.galleries.published'));
    }

    public function archive(Gallery $gallery): RedirectResponse
    {
        $this->authorize('archive', $gallery);

        $this->service->archive($gallery, auth()->user());

        return back()->with('success', __('admin.galleries.archived'));
    }

    public function restore(int $id): RedirectResponse
    {
        $gallery = Gallery::withTrashed()->findOrFail($id);

        $this->authorize('restore', $gallery);

        $this->service->restore($gallery, auth()->user());

        return redirect()
            ->route('admin.galleries.index')
            ->with('success', __('admin.galleries.restored'));
    }

    // ─── Gallery items ────────────────────────────────────────────────────────

    public function addItem(AddGalleryItemRequest $request, Gallery $gallery): RedirectResponse
    {
        $asset = MediaAsset::findOrFail($request->validated()['media_asset_id']);

        $nextSort = GalleryItem::where('gallery_id', $gallery->id)->max('sort_order') ?? -1;

        $this->service->addItem(
            $gallery,
            $asset,
            $request->validated()['caption'] ?? null,
            $nextSort + 1,
        );

        return back()->with('success', __('admin.galleries.item_added'));
    }

    public function removeItem(Gallery $gallery, GalleryItem $item): RedirectResponse
    {
        $this->authorize('manageItems', $gallery);

        abort_if($item->gallery_id !== $gallery->id, 404);

        $this->service->removeItem($gallery, $item->id);

        return back()->with('success', __('admin.galleries.item_removed'));
    }

    public function updateItemCaption(Gallery $gallery, GalleryItem $item): RedirectResponse
    {
        $this->authorize('manageItems', $gallery);

        abort_if($item->gallery_id !== $gallery->id, 404);

        $item->update([
            'caption'    => request()->input('caption'),
            'sort_order' => (int) request()->input('sort_order', $item->sort_order),
        ]);

        return back()->with('success', 'Imagen actualizada.');
    }
}
