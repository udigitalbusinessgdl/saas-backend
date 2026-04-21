<?php

use App\Http\Controllers\Api\V1\Public\CategoryController;
use App\Http\Controllers\Api\V1\Public\GalleryController;
use App\Http\Controllers\Api\V1\Public\LocationController;
use App\Http\Controllers\Api\V1\Public\ProductController;
use App\Http\Controllers\Api\V1\Public\PromotionController;
use App\Http\Controllers\Api\V1\Public\SiteSettingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('products', [ProductController::class, 'index'])->name('products.index');
    Route::get('products/{slug}', [ProductController::class, 'show'])->name('products.show');

    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');

    Route::get('promotions', [PromotionController::class, 'index'])->name('promotions.index');

    Route::get('locations', [LocationController::class, 'index'])->name('locations.index');

    Route::get('galleries', [GalleryController::class, 'index'])->name('galleries.index');
    Route::get('galleries/{slug}', [GalleryController::class, 'show'])->name('galleries.show');

    Route::get('site-settings', [SiteSettingController::class, 'index'])->name('site-settings.index');
});
