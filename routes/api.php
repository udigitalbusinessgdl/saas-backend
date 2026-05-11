<?php

use App\Http\Controllers\Api\V1\Public\AppointmentController;
use App\Http\Controllers\Api\V1\Public\BlogPostController;
use App\Http\Controllers\Api\V1\Public\CategoryController;
use App\Http\Controllers\Api\V1\Public\CheckoutConfigController;
use App\Http\Controllers\Api\V1\Public\CollaboratorController;
use App\Http\Controllers\Api\V1\Public\GalleryController;
use App\Http\Controllers\Api\V1\Public\LeadController;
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
//
// Cada endpoint público se gatea con `module:{slug}` — si el tenant tiene el
// módulo deshabilitado en el admin, el endpoint público también responde 404.
// Esto evita inconsistencias del tipo "admin no ve pedidos pero la página
// cliente sigue tomando pedidos".
Route::prefix('v1')->name('api.v1.')->middleware(['throttle:60,1', 'tenant.header', 'resolve.locale'])->group(function () {

    Route::middleware('module:products')->group(function () {
        Route::get('products',        [ProductController::class, 'index'])->name('products.index');
        Route::get('products/{slug}', [ProductController::class, 'show'])->name('products.show');
    });

    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index')
         ->middleware('module:categories');

    Route::get('promotions', [PromotionController::class, 'index'])->name('promotions.index')
         ->middleware('module:promotions');

    Route::get('locations', [LocationController::class, 'index'])->name('locations.index')
         ->middleware('module:locations');

    Route::middleware('module:galleries')->group(function () {
        Route::get('galleries',        [GalleryController::class, 'index'])->name('galleries.index');
        Route::get('galleries/{slug}', [GalleryController::class, 'show'])->name('galleries.show');
    });

    Route::get('site-settings', [SiteSettingController::class, 'index'])->name('site-settings.index')
         ->middleware('module:portal_settings');

    // ── Portal — contenido editorial del sitio público ───────────────────────
    Route::middleware('module:blog_posts')->group(function () {
        Route::get('blog-posts',        [BlogPostController::class, 'index'])->name('blog-posts.index');
        Route::get('blog-posts/{slug}', [BlogPostController::class, 'show'])->name('blog-posts.show');
    });

    Route::get('testimonials', [TestimonialController::class, 'index'])->name('testimonials.index')
         ->middleware('module:testimonials');

    Route::middleware('module:collaborators')->group(function () {
        Route::get('collaborators',        [CollaboratorController::class, 'index'])->name('collaborators.index');
        Route::get('collaborators/{slug}', [CollaboratorController::class, 'show'])->name('collaborators.show');
    });

    // ── Checkout + pedidos del cliente público ──────────────────────────────
    // Module `orders` también gatea la config de checkout — si el tenant no
    // toma pedidos, no exponemos sus credenciales públicas de Stripe.
    Route::middleware('module:orders')->group(function () {
        Route::get('checkout/config',                [CheckoutConfigController::class, 'show'])->name('checkout.config');
        Route::post('orders',                        [OrderController::class, 'store'])->name('orders.store');
        Route::get('orders/by-payment-intent/{pi}',  [OrderController::class, 'lookup'])->name('orders.lookup');
        Route::get('orders/{pickup_code}',           [OrderController::class, 'show'])->name('orders.show');
    });

    // ── CRM público (capture de leads y citas) ──────────────────────────────
    // Throttle más agresivo que el resto: estos endpoints son escritura,
    // imán de spam. Honeypot adicional dentro del controller para tirar
    // bots silenciosamente con 201 fake.
    Route::middleware(['throttle:5,1', 'module:leads'])->group(function () {
        Route::post('leads', [LeadController::class, 'store'])->name('leads.store');
    });

    Route::middleware(['throttle:5,1', 'module:appointments'])->group(function () {
        Route::post('appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    });
});

// ── Webhooks de Stripe ────────────────────────────────────────────────────────
// Sin tenant.header (slug viene en URL). Sin throttle compartido (Stripe puede
// enviar bursts de eventos legítimos). El controller verifica firma y la
// idempotencia evita reprocesos.
Route::post('/webhooks/stripe/{tenant_slug}', [StripeWebhookController::class, 'handle'])
    ->name('webhooks.stripe');

