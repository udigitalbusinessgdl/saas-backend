<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLocationRequest;
use App\Http\Requests\Admin\UpdateLocationRequest;
use App\Models\Location;
use App\Services\Location\LocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(private readonly LocationService $service) {}

    public function index(): View
    {
        $this->authorize('viewAny', Location::class);

        $locations = Location::withTrashed()
            ->with('translations', 'esTranslation')
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.locations.index', compact('locations'));
    }

    public function create(): View
    {
        $this->authorize('create', Location::class);

        return view('admin.locations.create');
    }

    public function store(StoreLocationRequest $request): RedirectResponse
    {
        $payload = $request->validated();
        $payload['phones'] = $this->parsePhones($request->input('phones_raw'));

        $this->service->store($payload, $request->user());

        return redirect()->route('admin.locations.index')->with('success', 'Sucursal creada correctamente.');
    }

    public function edit(Location $location): View
    {
        $this->authorize('update', $location);

        $location->load('translations', 'esTranslation');

        return view('admin.locations.edit', compact('location'));
    }

    public function update(UpdateLocationRequest $request, Location $location): RedirectResponse
    {
        $payload = $request->validated();
        $payload['phones'] = $this->parsePhones($request->input('phones_raw'));

        $this->service->update($location, $payload, $request->user());

        return redirect()->route('admin.locations.index')->with('success', 'Sucursal actualizada correctamente.');
    }

    public function destroy(Location $location): RedirectResponse
    {
        $this->authorize('delete', $location);

        $this->service->delete($location, request()->user());

        return redirect()->route('admin.locations.index')->with('success', 'Sucursal eliminada correctamente.');
    }

    public function publish(Location $location): RedirectResponse
    {
        $this->authorize('publish', $location);

        $this->service->publish($location, request()->user());

        return back()->with('success', 'Sucursal publicada correctamente.');
    }

    public function archive(Location $location): RedirectResponse
    {
        $this->authorize('archive', $location);

        $this->service->archive($location, request()->user());

        return back()->with('success', 'Sucursal archivada correctamente.');
    }

    public function restore(int $id): RedirectResponse
    {
        $location = Location::withTrashed()->findOrFail($id);

        $this->authorize('restore', $location);

        $this->service->restore($location, request()->user());

        return redirect()->route('admin.locations.index')->with('success', 'Sucursal restaurada correctamente.');
    }

    private function parsePhones(?string $raw): array
    {
        if (! $raw) {
            return [];
        }

        return collect(preg_split('/\r\n|\r|\n/', $raw) ?: [])
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }
}
