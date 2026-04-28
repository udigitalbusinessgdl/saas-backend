<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StoreProductTypeRequest;
use App\Http\Requests\SuperAdmin\UpdateProductTypeRequest;
use App\Models\ProductType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductTypeController extends Controller
{
    public function index(): View
    {
        $types = ProductType::withCount(['tenants', 'products'])
            ->orderBy('label')
            ->paginate(25);

        return view('super-admin.product-types.index', compact('types'));
    }

    public function create(): View
    {
        return view('super-admin.product-types.create');
    }

    public function store(StoreProductTypeRequest $request): RedirectResponse
    {
        $type = ProductType::create($request->validated());

        return redirect()
            ->route('super-admin.product-types.index')
            ->with('success', "Tipo '{$type->label}' creado.");
    }

    public function edit(ProductType $product_type): View
    {
        // Counts para el banner contextual: el super-admin debe saber a cuántos
        // tenants y productos impacta cualquier cambio al schema antes de guardar.
        $product_type->loadCount(['tenants', 'products']);

        return view('super-admin.product-types.edit', ['type' => $product_type]);
    }

    public function update(UpdateProductTypeRequest $request, ProductType $product_type): RedirectResponse
    {
        $product_type->update($request->validated());

        return redirect()
            ->route('super-admin.product-types.index')
            ->with('success', "Tipo '{$product_type->label}' actualizado.");
    }

    public function destroy(ProductType $product_type): RedirectResponse
    {
        // Política: no se puede borrar si algún tenant lo tiene asignado o
        // si hay productos del tipo. Soft delete con bloqueo.
        if ($product_type->tenants()->exists()) {
            return back()->with('error',
                "No se puede borrar '{$product_type->label}': tiene tenants asignados. Desasígnalo primero.");
        }

        if ($product_type->products()->exists()) {
            return back()->with('error',
                "No se puede borrar '{$product_type->label}': hay productos creados con este tipo.");
        }

        $product_type->delete();

        return redirect()
            ->route('super-admin.product-types.index')
            ->with('success', "Tipo '{$product_type->label}' archivado.");
    }
}
