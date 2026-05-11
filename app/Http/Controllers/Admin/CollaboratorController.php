<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCollaboratorRequest;
use App\Http\Requests\Admin\UpdateCollaboratorRequest;
use App\Models\Collaborator;
use App\Services\Collaborator\CollaboratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CollaboratorController extends Controller
{
    public function __construct(private readonly CollaboratorService $service) {}

    public function index(): View
    {
        $this->authorize('viewAny', Collaborator::class);

        $collaborators = Collaborator::withTrashed()
            ->with('translations', 'esTranslation', 'photo')
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.collaborators.index', compact('collaborators'));
    }

    public function create(): View
    {
        $this->authorize('create', Collaborator::class);

        return view('admin.collaborators.create');
    }

    public function store(StoreCollaboratorRequest $request): RedirectResponse
    {
        $this->service->store($request->validated(), $request->user());

        return redirect()
            ->route('admin.collaborators.index')
            ->with('success', 'Colaborador creado correctamente.');
    }

    public function edit(Collaborator $collaborator): View
    {
        $this->authorize('update', $collaborator);

        $collaborator->load('translations', 'esTranslation', 'photo');

        return view('admin.collaborators.edit', compact('collaborator'));
    }

    public function update(UpdateCollaboratorRequest $request, Collaborator $collaborator): RedirectResponse
    {
        $this->service->update($collaborator, $request->validated(), $request->user());

        return redirect()
            ->route('admin.collaborators.index')
            ->with('success', 'Colaborador actualizado correctamente.');
    }

    public function destroy(Collaborator $collaborator): RedirectResponse
    {
        $this->authorize('delete', $collaborator);

        $this->service->delete($collaborator, request()->user());

        return redirect()
            ->route('admin.collaborators.index')
            ->with('success', 'Colaborador eliminado correctamente.');
    }

    public function publish(Collaborator $collaborator): RedirectResponse
    {
        $this->authorize('publish', $collaborator);

        $this->service->publish($collaborator, request()->user());

        return back()->with('success', 'Colaborador publicado correctamente.');
    }

    public function archive(Collaborator $collaborator): RedirectResponse
    {
        $this->authorize('archive', $collaborator);

        $this->service->archive($collaborator, request()->user());

        return back()->with('success', 'Colaborador archivado correctamente.');
    }

    public function restore(int $id): RedirectResponse
    {
        $collaborator = Collaborator::withTrashed()->findOrFail($id);

        $this->authorize('restore', $collaborator);

        $this->service->restore($collaborator, request()->user());

        return redirect()
            ->route('admin.collaborators.index')
            ->with('success', 'Colaborador restaurado correctamente.');
    }
}
