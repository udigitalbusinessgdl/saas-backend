<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\Product\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly ProductService $service) {}

    public function index(): View
    {
        $this->authorize('viewAny', Product::class);

        $products = Product::withTrashed()
            ->with('esTranslation', 'category.esTranslation')
            ->withTrashed()
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.products.index', compact('products'));
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        $categories = ProductCategory::with('esTranslation')
            ->whereNull('deleted_at')
            ->orderBy('sort_order')
            ->get();

        return view('admin.products.create', compact('categories'));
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

        $product->load('esTranslation', 'category');

        $categories = ProductCategory::with('esTranslation')
            ->whereNull('deleted_at')
            ->orderBy('sort_order')
            ->get();

        return view('admin.products.edit', compact('product', 'categories'));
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
