<?php

use App\Http\Controllers\Api\V1\Public\BlogPostController;
use App\Http\Controllers\Api\V1\Public\CategoryController;
use App\Http\Controllers\Api\V1\Public\CheckoutConfigController;
use App\Http\Controllers\Api\V1\Public\CollaboratorController;
use App\Http\Controllers\Api\V1\Public\GalleryController;
use App\Http\Controllers\Api\V1\Public\LocationController;
use App\Http\Controllers\Api\V1\Public\OrderController;
use App\Http\Controllers\Api\V1\Public\ProductController;
use App\Http\Controllers\Api\V1\Public\PromotionController;
use App\Http\Controllers\Api\V1\Public\SiteSettingController;
use App\Http\Controllers\Api\V1\Public\TestimonialController;
use App\Http\Controllers\Webhook\StripeWebhookController;
use Illuminate\Support\Facades\Route;

// throttle:60,1 = 60 requests por minuto, por IP. Mitiga DoS trivial sobre la API
// pública. Si un tenant requiere mayor throughput (catálogo grande consultado
// por crawlers), considerar throttle por (tenant_id + IP) en sprint posterior.
Route::prefix('v1')->name('api.v1.')->middleware(['throttle:60,1', 'tenant.header'])->group(function () {
    Route::get('products', [ProductController::class, 'index'])->name('products.index');
    Route::get('products/{slug}', [ProductController::class, 'show'])->name('products.show');

    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');

    Route::get('promotions', [PromotionController::class, 'index'])->name('promotions.index');

    Route::get('locations', [LocationController::class, 'index'])->name('locations.index');

    Route::get('galleries', [GalleryController::class, 'index'])->name('galleries.index');
    Route::get('galleries/{slug}', [GalleryController::class, 'show'])->name('galleries.show');

    Route::get('site-settings', [SiteSettingController::class, 'index'])->name('site-settings.index');

    // ── Portal — contenido editorial del sitio público ───────────────────────
    Route::get('blog-posts', [BlogPostController::class, 'index'])->name('blog-posts.index');
    Route::get('blog-posts/{slug}', [BlogPostController::class, 'show'])->name('blog-posts.show');

    Route::get('testimonials', [TestimonialController::class, 'index'])->name('testimonials.index');

    Route::get('collaborators', [CollaboratorController::class, 'index'])->name('collaborators.index');
    Route::get('collaborators/{slug}', [CollaboratorController::class, 'show'])->name('collaborators.show');

    // ── Checkout — config pública para inicializar Stripe Elements ───────────
    Route::get('checkout/config', [CheckoutConfigController::class, 'show'])->name('checkout.config');

    // ── Pedidos (checkout invitado) ──────────────────────────────────────────
    Route::post('orders',                            [OrderController::class, 'store'])->name('orders.store');
    Route::get('orders/by-payment-intent/{pi}',      [OrderController::class, 'lookup'])->name('orders.lookup');
    Route::get('orders/{pickup_code}',               [OrderController::class, 'show'])->name('orders.show');
});

// ── Webhooks de Stripe ────────────────────────────────────────────────────────
// Sin tenant.header (slug viene en URL). Sin throttle compartido (Stripe puede
// enviar bursts de eventos legítimos). El controller verifica firma y la
// idempotencia evita reprocesos.
Route::post('/webhooks/stripe/{tenant_slug}', [StripeWebhookController::class, 'handle'])
    ->name('webhooks.stripe');

