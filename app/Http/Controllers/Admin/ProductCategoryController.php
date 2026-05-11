<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\ProductCategory;
use App\Services\Product\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductCategoryController extends Controller
{
    public function __construct(private readonly CategoryService $service) {}

    public function index(): View
    {
        $this->authorize('viewAny', ProductCategory::class);

        $categories = ProductCategory::withTrashed()
            ->with('translations', 'esTranslation')
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        $this->authorize('create', ProductCategory::class);

        return view('admin.categories.create');
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $this->service->store($request->validated());

        return redirect()
            ->route('admin.categories.index')
            ->with('success', __('admin.categories.created'));
    }

    public function edit(ProductCategory $category): View
    {
        $this->authorize('update', $category);

        $category->load('translations', 'esTranslation');

        return view('admin.categories.edit', compact('category'));
    }

    public function update(UpdateCategoryRequest $request, ProductCategory $category): RedirectResponse
    {
        $this->service->update($category, $request->validated());

        return redirect()
            ->route('admin.categories.index')
            ->with('success', __('admin.categories.updated'));
    }

    public function destroy(ProductCategory $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        $this->service->delete($category, auth()->user());

        return redirect()
            ->route('admin.categories.index')
            ->with('success', __('admin.categories.deleted'));
    }

    public function publish(ProductCategory $category): RedirectResponse
    {
        $this->authorize('publish', $category);

        $this->service->publish($category, auth()->user());

        return back()->with('success', __('admin.categories.published'));
    }

    public function archive(ProductCategory $category): RedirectResponse
    {
        $this->authorize('archive', $category);

        $this->service->archive($category, auth()->user());

        return back()->with('success', __('admin.categories.archived'));
    }

    public function restore(int $id): RedirectResponse
    {
        $category = ProductCategory::withTrashed()->findOrFail($id);

        $this->authorize('restore', $category);

        $this->service->restore($category, auth()->user());

        return redirect()
            ->route('admin.categories.index')
            ->with('success', __('admin.categories.restored'));
    }
}
