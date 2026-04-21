<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\ProductCategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductMediaController;
use App\Http\Controllers\Admin\ProductPriceController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\SiteSettingController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('admin.dashboard'));

Route::prefix('admin')->name('admin.')->group(function (): void {

    // ── Autenticación (solo invitados) ────────────────────────────────────────
    Route::middleware('guest')->group(function (): void {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.post');
    });

    // ── Panel protegido (autenticados) ────────────────────────────────────────
    Route::middleware('auth')->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        // Dashboard
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Categorías
        Route::resource('categories', ProductCategoryController::class)
             ->except(['show']);

        Route::post('categories/{category}/publish', [ProductCategoryController::class, 'publish'])
             ->name('categories.publish');

        Route::post('categories/{category}/archive', [ProductCategoryController::class, 'archive'])
             ->name('categories.archive');

        Route::post('categories/{id}/restore', [ProductCategoryController::class, 'restore'])
             ->name('categories.restore')
             ->whereNumber('id');

        // Productos
        Route::resource('products', ProductController::class)
             ->except(['show']);

        Route::post('products/{product}/publish', [ProductController::class, 'publish'])
             ->name('products.publish');

        Route::post('products/{product}/archive', [ProductController::class, 'archive'])
             ->name('products.archive');

        Route::post('products/{id}/restore', [ProductController::class, 'restore'])
             ->name('products.restore')
             ->whereNumber('id');

        // Precios de producto
        Route::get('products/{product}/prices', [ProductPriceController::class, 'index'])
             ->name('products.prices.index');

        Route::post('products/{product}/prices', [ProductPriceController::class, 'store'])
             ->name('products.prices.store');

        // Media de producto
        Route::get('products/{product}/media', [ProductMediaController::class, 'index'])
             ->name('products.media.index');

        Route::post('products/{product}/media/{medium}', [ProductMediaController::class, 'attach'])
             ->name('products.media.attach');

        Route::delete('products/{product}/media/{medium}', [ProductMediaController::class, 'detach'])
             ->name('products.media.detach');

        // Librería de media
        Route::resource('media', MediaController::class)
             ->except(['edit', 'update'])
             ->parameters(['media' => 'medium']);

        Route::post('media/{id}/restore', [MediaController::class, 'restore'])
             ->name('media.restore')
             ->whereNumber('id');

        // Promociones
        Route::resource('promotions', PromotionController::class)
             ->except(['show']);

        Route::get('promotions/{promotion}', [PromotionController::class, 'show'])
             ->name('promotions.show');

        Route::post('promotions/{promotion}/publish', [PromotionController::class, 'publish'])
             ->name('promotions.publish');

        Route::post('promotions/{promotion}/archive', [PromotionController::class, 'archive'])
             ->name('promotions.archive');

        Route::post('promotions/{id}/restore', [PromotionController::class, 'restore'])
             ->name('promotions.restore')
             ->whereNumber('id');

        // Sucursales
        Route::resource('locations', LocationController::class)
            ->except(['show']);

        Route::post('locations/{location}/publish', [LocationController::class, 'publish'])
            ->name('locations.publish');

        Route::post('locations/{location}/archive', [LocationController::class, 'archive'])
            ->name('locations.archive');

        Route::post('locations/{id}/restore', [LocationController::class, 'restore'])
            ->name('locations.restore')
            ->whereNumber('id');

        // Galerías
        Route::resource('galleries', GalleryController::class)
             ->except(['show']);

        Route::get('galleries/{gallery}', [GalleryController::class, 'show'])
             ->name('galleries.show');

        Route::post('galleries/{gallery}/publish', [GalleryController::class, 'publish'])
             ->name('galleries.publish');

        Route::post('galleries/{gallery}/archive', [GalleryController::class, 'archive'])
             ->name('galleries.archive');

        Route::post('galleries/{id}/restore', [GalleryController::class, 'restore'])
             ->name('galleries.restore')
             ->whereNumber('id');

        Route::post('galleries/{gallery}/items', [GalleryController::class, 'addItem'])
             ->name('galleries.items.add');

        Route::delete('galleries/{gallery}/items/{item}', [GalleryController::class, 'removeItem'])
             ->name('galleries.items.remove');

        Route::patch('galleries/{gallery}/items/{item}', [GalleryController::class, 'updateItemCaption'])
             ->name('galleries.items.update');

        // Configuración de la página
        Route::get('settings', [SiteSettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SiteSettingController::class, 'update'])->name('settings.update');
    });
});
