<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SetCurrentPriceRequest;
use App\Models\Product;
use App\Services\Pricing\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductPriceController extends Controller
{
    public function __construct(private readonly PricingService $pricing) {}

    public function index(Product $product): View
    {
        $this->authorize('update', $product);

        $product->load('esTranslation');

        $current = $this->pricing->getCurrent($product);
        $history = $this->pricing->getHistory($product);

        return view('admin.products.prices.index', compact('product', 'current', 'history'));
    }

    public function store(SetCurrentPriceRequest $request, Product $product): RedirectResponse
    {
        $this->pricing->setCurrent($product, array_merge(
            $request->validated(),
            ['created_by' => $request->user()->id],
        ));

        return redirect()
            ->route('admin.products.prices.index', $product)
            ->with('success', __('admin.prices.updated'));
    }
}
