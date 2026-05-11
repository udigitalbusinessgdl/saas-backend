<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\Product\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly ProductService $service) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Product::class);

        $tenant       = app('tenant');
        $tenantTypes  = $tenant->productTypes()->orderBy('label')->get();
        $typeFilter   = $request->query('type');

        $products = Product::withTrashed()
            ->with('translations', 'esTranslation', 'category.esTranslation', 'productType')
            ->when($typeFilter, fn ($q, $slug) => $q->whereHas('productType', fn ($t) => $t->where('slug', $slug)))
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.products.index', compact('products', 'tenantTypes', 'typeFilter'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Product::class);

        $tenant      = app('tenant');
        $tenantTypes = $tenant->productTypes()->orderBy('label')->get();

        // Si solo hay un tipo asignado, lo seleccionamos automáticamente.
        // Si hay varios, esperamos `?product_type_id=X` (después del paso 1
        // del selector); si no llega aún, $type queda null y la vista
        // muestra el selector intermedio.
        if ($tenantTypes->count() === 1) {
            $type = $tenantTypes->first();
        } else {
            $typeId = $request->query('product_type_id');
            $type   = $typeId ? $tenantTypes->where('id', (int) $typeId)->first() : null;
        }

        $categories = ProductCategory::with('esTranslation')
            ->whereNull('deleted_at')
            ->orderBy('sort_order')
            ->get();

        return view('admin.products.create', compact('categories', 'tenantTypes', 'type'));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $this->service->store(
            array_merge(
                $request->validated(),
                ['created_by' => $request->user()->id],
            ),
            $request->user(),
            $request->file('media_files', []),
        );

        return redirect()
            ->route('admin.products.index')
            ->with('success', __('admin.products.created'));
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        $product->load('translations', 'esTranslation', 'category', 'productType');

        $categories = ProductCategory::with('esTranslation')
            ->whereNull('deleted_at')
            ->orderBy('sort_order')
            ->get();

        $type = $product->productType;

        return view('admin.products.edit', compact('product', 'categories', 'type'));
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $this->service->update($product, $request->validated());

        return redirect()
            ->route('admin.products.index')
            ->with('success', __('admin.products.updated'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        $this->service->delete($product, auth()->user());

        return redirect()
            ->route('admin.products.index')
            ->with('success', __('admin.products.deleted'));
    }

    public function publish(Product $product): RedirectResponse
    {
        $this->authorize('publish', $product);

        $this->service->publish($product, auth()->user());

        return back()->with('success', __('admin.products.published'));
    }

    public function archive(Product $product): RedirectResponse
    {
        $this->authorize('archive', $product);

        $this->service->archive($product, auth()->user());

        return back()->with('success', __('admin.products.archived'));
    }

    public function restore(int $id): RedirectResponse
    {
        $product = Product::withTrashed()->findOrFail($id);

        $this->authorize('restore', $product);

        $this->service->restore($product, auth()->user());

        return redirect()
            ->route('admin.products.index')
            ->with('success', __('admin.products.restored'));
    }
}
