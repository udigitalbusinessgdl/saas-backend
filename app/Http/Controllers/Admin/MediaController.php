<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UploadMediaRequest;
use App\Models\MediaAsset;
use App\Services\Media\MediaConstraints;
use App\Services\Media\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class MediaController extends Controller
{
    public function __construct(private readonly MediaService $media) {}

    public function index(): View
    {
        $this->authorize('viewAny', MediaAsset::class);

        $assets = MediaAsset::withTrashed()
            ->with('uploadedBy')
            ->latest()
            ->paginate(24);

        $usage = [
            'count'     => MediaConstraints::tenantMediaCount(),
            'cap'       => MediaConstraints::MAX_TENANT_MEDIA_ASSETS,
            'remaining' => MediaConstraints::tenantRemainingSlots(),
            'reached'   => MediaConstraints::tenantHasReachedCap(),
        ];

        return view('admin.media.index', compact('assets', 'usage'));
    }

    public function create(): View
    {
        $this->authorize('create', MediaAsset::class);

        $usage = [
            'count'     => MediaConstraints::tenantMediaCount(),
            'cap'       => MediaConstraints::MAX_TENANT_MEDIA_ASSETS,
            'remaining' => MediaConstraints::tenantRemainingSlots(),
            'reached'   => MediaConstraints::tenantHasReachedCap(),
        ];

        return view('admin.media.create', compact('usage'));
    }

    public function store(UploadMediaRequest $request): RedirectResponse
    {
        try {
            $asset = $this->media->upload(
                $request->file('file'),
                $request->user()
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($request->filled('alt_text')) {
            $asset->update(['alt_text' => $request->validated('alt_text')]);
        }

        return redirect()
            ->route('admin.media.show', $asset)
            ->with('success', __('admin.media.uploaded'));
    }

    public function show(MediaAsset $medium): View
    {
        $this->authorize('view', $medium);

        $medium->load(['uploadedBy', 'products.esTranslation']);

        return view('admin.media.show', ['asset' => $medium]);
    }

    public function restore(int $id): RedirectResponse
    {
        $asset = MediaAsset::withTrashed()->findOrFail($id);

        $this->authorize('restore', $asset);

        $asset->restore();

        return redirect()
            ->route('admin.media.index')
            ->with('success', __('admin.media.restored'));
    }

    public function destroy(MediaAsset $medium): RedirectResponse
    {
        $this->authorize('delete', $medium);

        try {
            $this->media->delete($medium);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.media.index')
            ->with('success', __('admin.media.deleted'));
    }
}
