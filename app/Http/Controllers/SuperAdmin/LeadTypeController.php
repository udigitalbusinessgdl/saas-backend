<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StoreLeadTypeRequest;
use App\Http\Requests\SuperAdmin\UpdateLeadTypeRequest;
use App\Models\LeadType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LeadTypeController extends Controller
{
    public function index(): View
    {
        $types = LeadType::withCount(['tenants', 'leads'])
            ->orderBy('label')
            ->paginate(25);

        return view('super-admin.lead-types.index', compact('types'));
    }

    public function create(): View
    {
        return view('super-admin.lead-types.create');
    }

    public function store(StoreLeadTypeRequest $request): RedirectResponse
    {
        $type = LeadType::create($request->validated());

        return redirect()
            ->route('super-admin.lead-types.index')
            ->with('success', "Tipo de lead '{$type->label}' creado.");
    }

    public function edit(LeadType $lead_type): View
    {
        $lead_type->loadCount(['tenants', 'leads']);

        return view('super-admin.lead-types.edit', ['type' => $lead_type]);
    }

    public function update(UpdateLeadTypeRequest $request, LeadType $lead_type): RedirectResponse
    {
        $lead_type->update($request->validated());

        return redirect()
            ->route('super-admin.lead-types.index')
            ->with('success', "Tipo de lead '{$lead_type->label}' actualizado.");
    }

    public function destroy(LeadType $lead_type): RedirectResponse
    {
        if ($lead_type->tenants()->exists()) {
            return back()->with('error',
                "No se puede borrar '{$lead_type->label}': tiene tenants asignados. Desasígnalo primero.");
        }

        if ($lead_type->leads()->exists()) {
            return back()->with('error',
                "No se puede borrar '{$lead_type->label}': hay leads creados con este tipo.");
        }

        $lead_type->delete();

        return redirect()
            ->route('super-admin.lead-types.index')
            ->with('success', "Tipo de lead '{$lead_type->label}' archivado.");
    }
}
