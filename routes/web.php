<?php

use App\Http\Controllers\Admin\AppointmentController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\PasswordResetController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\LeadController;
use App\Http\Controllers\Admin\CollaboratorController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\IntegrationController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductCategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductMediaController;
use App\Http\Controllers\Admin\ProductPriceController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\SmtpIntegrationController;
use App\Http\Controllers\Admin\StripeIntegrationController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\ImpersonationController;
use App\Http\Controllers\SuperAdmin\ProfileController as SuperAdminProfileController;
use App\Http\Controllers\SuperAdmin\AppointmentTypeController as SuperAdminAppointmentTypeController;
use App\Http\Controllers\SuperAdmin\LeadTypeController as SuperAdminLeadTypeController;
use App\Http\Controllers\SuperAdmin\ProductTypeController as SuperAdminProductTypeController;
use App\Http\Controllers\SuperAdmin\TenantController as SuperAdminTenantController;
use App\Http\Controllers\SuperAdmin\TenantTransferController as SuperAdminTenantTransferController;
use App\Http\Controllers\SuperAdmin\UserController as SuperAdminUserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('admin.login');
    }

    return auth()->user()->isSuperAdmin()
        ? redirect()->route('super-admin.dashboard')
        : redirect()->route('admin.dashboard');
});

// ── Documentos legales (públicos, sin auth) ──────────────────────────────────
// Servidos como vistas estáticas (cuerpo en config/legal.php + Blade).
// Si en algún momento requieren lógica (selector de idioma, versionado por
// fecha, etc.), promover a controller.
Route::prefix('legal')->name('legal.')->group(function (): void {
    Route::view('terminos',   'legal.terms')->name('terms');
    Route::view('privacidad', 'legal.privacy')->name('privacy');
    Route::view('cookies',    'legal.cookies')->name('cookies');
});

Route::prefix('admin')->name('admin.')->group(function (): void {

    // ── Autenticación (solo invitados) ────────────────────────────────────────
    Route::middleware('guest')->group(function (): void {
        Route::get('login',  [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.post');

        // ── Password reset (Laravel Password broker) ────────────────────────
        // Throttle: 5 solicitudes/min para envío de link (anti-spam de mails),
        // 3 intentos/min para confirmar reset (anti-fuerza bruta de tokens).
        Route::get('forgot-password',         [PasswordResetController::class, 'showRequestForm'])->name('password.request');
        Route::post('forgot-password',        [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
        Route::get('reset-password/{token}',  [PasswordResetController::class, 'showResetForm'])->name('password.reset');
        Route::post('reset-password',         [PasswordResetController::class, 'reset'])->middleware('throttle:3,1')->name('password.update');
    });

    // ── Logout (autenticado, sin tenant context — debe poder salir aunque
    //    su tenant esté caído) ───────────────────────────────────────────────
    Route::middleware('auth')->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    });

    // ── Panel protegido (autenticados + tenant resuelto) ──────────────────────
    // Cada bloque de módulo se gatea con `module:{slug}` para que los tenants
    // que lo tengan deshabilitado reciban 404. Los módulos `dashboard` y
    // `profile` son core (siempre disponibles, sin gating).
    Route::middleware(['auth', 'tenant.session', 'tenant.belongs'])->group(function (): void {

        // Dashboard (core)
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Perfil propio (core, cualquier user autenticado del tenant)
        Route::get('profile',           [AdminProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile',           [AdminProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password',  [AdminProfileController::class, 'updatePassword'])->name('profile.password');

        // ── Categorías ──────────────────────────────────────────────────────
        Route::middleware('module:categories')->group(function (): void {
            Route::resource('categories', ProductCategoryController::class)->except(['show']);
            Route::post('categories/{category}/publish', [ProductCategoryController::class, 'publish'])->name('categories.publish');
            Route::post('categories/{category}/archive', [ProductCategoryController::class, 'archive'])->name('categories.archive');
            Route::post('categories/{id}/restore',       [ProductCategoryController::class, 'restore'])->name('categories.restore')->whereNumber('id');
        });

        // ── Productos (incluye prices y media de producto) ──────────────────
        Route::middleware('module:products')->group(function (): void {
            Route::resource('products', ProductController::class)->except(['show']);
            Route::post('products/{product}/publish', [ProductController::class, 'publish'])->name('products.publish');
            Route::post('products/{product}/archive', [ProductController::class, 'archive'])->name('products.archive');
            Route::post('products/{id}/restore',      [ProductController::class, 'restore'])->name('products.restore')->whereNumber('id');

            Route::get('products/{product}/prices', [ProductPriceController::class, 'index'])->name('products.prices.index');
            Route::post('products/{product}/prices',[ProductPriceController::class, 'store'])->name('products.prices.store');

            Route::get('products/{product}/media',                [ProductMediaController::class, 'index'])->name('products.media.index');
            Route::post('products/{product}/media/{medium}',      [ProductMediaController::class, 'attach'])->name('products.media.attach');
            Route::delete('products/{product}/media/{medium}',    [ProductMediaController::class, 'detach'])->name('products.media.detach');
        });

        // ── Librería de media ───────────────────────────────────────────────
        Route::middleware('module:media')->group(function (): void {
            Route::resource('media', MediaController::class)
                 ->except(['edit', 'update'])
                 ->parameters(['media' => 'medium']);
            Route::post('media/{id}/restore', [MediaController::class, 'restore'])->name('media.restore')->whereNumber('id');
        });

        // ── Promociones ─────────────────────────────────────────────────────
        Route::middleware('module:promotions')->group(function (): void {
            Route::resource('promotions', PromotionController::class)->except(['show']);
            Route::get('promotions/{promotion}',         [PromotionController::class, 'show'])->name('promotions.show');
            Route::post('promotions/{promotion}/publish',[PromotionController::class, 'publish'])->name('promotions.publish');
            Route::post('promotions/{promotion}/archive',[PromotionController::class, 'archive'])->name('promotions.archive');
            Route::post('promotions/{id}/restore',       [PromotionController::class, 'restore'])->name('promotions.restore')->whereNumber('id');
        });

        // ── Sucursales ──────────────────────────────────────────────────────
        Route::middleware('module:locations')->group(function (): void {
            Route::resource('locations', LocationController::class)->except(['show']);
            Route::post('locations/{location}/publish',[LocationController::class, 'publish'])->name('locations.publish');
            Route::post('locations/{location}/archive',[LocationController::class, 'archive'])->name('locations.archive');
            Route::post('locations/{id}/restore',      [LocationController::class, 'restore'])->name('locations.restore')->whereNumber('id');
        });

        // ── Galerías (Portal) ───────────────────────────────────────────────
        Route::middleware('module:galleries')->group(function (): void {
            Route::resource('galleries', GalleryController::class)->except(['show']);
            Route::get('galleries/{gallery}',          [GalleryController::class, 'show'])->name('galleries.show');
            Route::post('galleries/{gallery}/publish', [GalleryController::class, 'publish'])->name('galleries.publish');
            Route::post('galleries/{gallery}/archive', [GalleryController::class, 'archive'])->name('galleries.archive');
            Route::post('galleries/{id}/restore',      [GalleryController::class, 'restore'])->name('galleries.restore')->whereNumber('id');
            Route::post('galleries/{gallery}/items',                  [GalleryController::class, 'addItem'])->name('galleries.items.add');
            Route::delete('galleries/{gallery}/items/{item}',         [GalleryController::class, 'removeItem'])->name('galleries.items.remove');
            Route::patch('galleries/{gallery}/items/{item}',          [GalleryController::class, 'updateItemCaption'])->name('galleries.items.update');
        });

        // ── Configuración del sitio público (Portal) ────────────────────────
        Route::middleware('module:portal_settings')->group(function (): void {
            Route::get('settings', [SiteSettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SiteSettingController::class, 'update'])->name('settings.update');
        });

        // ── Portal — Blog ───────────────────────────────────────────────────
        Route::middleware('module:blog_posts')->group(function (): void {
            Route::resource('blog-posts', BlogPostController::class)
                 ->except(['show'])
                 ->parameters(['blog-posts' => 'blogPost']);
            Route::post('blog-posts/{blogPost}/publish',[BlogPostController::class, 'publish'])->name('blog-posts.publish');
            Route::post('blog-posts/{blogPost}/archive',[BlogPostController::class, 'archive'])->name('blog-posts.archive');
            Route::post('blog-posts/{id}/restore',      [BlogPostController::class, 'restore'])->name('blog-posts.restore')->whereNumber('id');
        });

        // ── Portal — Testimonios ────────────────────────────────────────────
        Route::middleware('module:testimonials')->group(function (): void {
            Route::resource('testimonials', TestimonialController::class)->except(['show']);
            Route::post('testimonials/{testimonial}/publish',[TestimonialController::class, 'publish'])->name('testimonials.publish');
            Route::post('testimonials/{testimonial}/archive',[TestimonialController::class, 'archive'])->name('testimonials.archive');
            Route::post('testimonials/{id}/restore',         [TestimonialController::class, 'restore'])->name('testimonials.restore')->whereNumber('id');
        });

        // ── Portal — Colaboradores ──────────────────────────────────────────
        Route::middleware('module:collaborators')->group(function (): void {
            Route::resource('collaborators', CollaboratorController::class)->except(['show']);
            Route::post('collaborators/{collaborator}/publish',[CollaboratorController::class, 'publish'])->name('collaborators.publish');
            Route::post('collaborators/{collaborator}/archive',[CollaboratorController::class, 'archive'])->name('collaborators.archive');
            Route::post('collaborators/{id}/restore',          [CollaboratorController::class, 'restore'])->name('collaborators.restore')->whereNumber('id');
        });

        // ── Usuarios del tenant (solo owner/admin del tenant) ───────────────
        Route::middleware('module:users')->group(function (): void {
            Route::get('users',                          [AdminUserController::class, 'index'])->name('users.index');
            Route::get('users/create',                   [AdminUserController::class, 'create'])->name('users.create');
            Route::post('users',                         [AdminUserController::class, 'store'])->name('users.store');
            Route::get('users/{user}/edit',              [AdminUserController::class, 'edit'])->name('users.edit');
            Route::put('users/{user}',                   [AdminUserController::class, 'update'])->name('users.update');
            Route::delete('users/{user}',                [AdminUserController::class, 'destroy'])->name('users.destroy');
            Route::get('users/{user}/credentials',       [AdminUserController::class, 'showCredentials'])->name('users.credentials');
            Route::get('users/{user}/reset-password',    [AdminUserController::class, 'resetPasswordForm'])->name('users.reset-password.form');
            Route::post('users/{user}/reset-password',   [AdminUserController::class, 'resetPassword'])->name('users.reset-password');
        });

        // ── Pedidos ─────────────────────────────────────────────────────────
        Route::middleware('module:orders')->group(function (): void {
            Route::get('orders',                     [OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}',             [OrderController::class, 'show'])->name('orders.show');
            Route::post('orders/{order}/transition', [OrderController::class, 'transition'])->name('orders.transition');
            Route::post('orders/{order}/refund',     [OrderController::class, 'refund'])->name('orders.refund');
        });

        // ── Integraciones (Stripe + SMTP) ───────────────────────────────────
        Route::middleware('module:integrations')->group(function (): void {
            Route::get('integrations',        [IntegrationController::class, 'index'])->name('integrations.index');
            Route::get('integrations/stripe', [StripeIntegrationController::class, 'edit'])->name('integrations.stripe.edit');
            Route::put('integrations/stripe', [StripeIntegrationController::class, 'update'])->name('integrations.stripe.update');
            Route::get('integrations/smtp',   [SmtpIntegrationController::class, 'edit'])->name('integrations.smtp.edit');
            Route::put('integrations/smtp',   [SmtpIntegrationController::class, 'update'])->name('integrations.smtp.update');
        });

        // ── CRM — Leads ─────────────────────────────────────────────────────
        Route::middleware('module:leads')->group(function (): void {
            Route::get('leads',                          [LeadController::class, 'index'])->name('leads.index');
            Route::get('leads/{lead}',                   [LeadController::class, 'show'])->name('leads.show');
            Route::post('leads/{lead}/transition',       [LeadController::class, 'transition'])->name('leads.transition');
            Route::delete('leads/{lead}',                [LeadController::class, 'destroy'])->name('leads.destroy');

            // "Generar cita" desde un lead: crea Appointment + mueve el lead
            // a status `scheduled`. Requiere módulo `appointments` también
            // habilitado — la lógica de gating está duplicada en la vista
            // (botón solo visible si tenant->hasModule('appointments')).
            Route::middleware('module:appointments')
                ->post('leads/{lead}/schedule-appointment', [LeadController::class, 'scheduleAppointment'])
                ->name('leads.schedule-appointment');
        });

        // ── CRM — Citas ─────────────────────────────────────────────────────
        Route::middleware('module:appointments')->group(function (): void {
            Route::get('appointments',                          [AppointmentController::class, 'index'])->name('appointments.index');
            Route::get('appointments/{appointment}',            [AppointmentController::class, 'show'])->name('appointments.show');
            Route::post('appointments/{appointment}/transition',[AppointmentController::class, 'transition'])->name('appointments.transition');
            Route::delete('appointments/{appointment}',         [AppointmentController::class, 'destroy'])->name('appointments.destroy');
        });
    });
});

// ── Super-admin (Udigital, cross-tenant) ──────────────────────────────────────
Route::prefix('super-admin')
    ->name('super-admin.')
    ->middleware(['auth', 'super-admin'])
    ->group(function (): void {

        Route::get('dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('tenants', [SuperAdminTenantController::class, 'index'])->name('tenants.index');
        Route::get('tenants/create', [SuperAdminTenantController::class, 'create'])->name('tenants.create');
        Route::post('tenants', [SuperAdminTenantController::class, 'store'])->name('tenants.store');

        // ── Export/Import de configuración (staging → prod) ─────────────────
        Route::get('tenants/import',  [SuperAdminTenantTransferController::class, 'importForm'])->name('tenants.import.form');
        Route::post('tenants/import', [SuperAdminTenantTransferController::class, 'importStore'])->name('tenants.import.store');
        Route::get('tenants/{tenant}/export', [SuperAdminTenantTransferController::class, 'export'])->name('tenants.export');

        Route::get('tenants/{tenant}/credentials', [SuperAdminTenantController::class, 'showCredentials'])->name('tenants.credentials');
        Route::get('tenants/{tenant}/edit', [SuperAdminTenantController::class, 'edit'])->name('tenants.edit');
        Route::put('tenants/{tenant}', [SuperAdminTenantController::class, 'update'])->name('tenants.update');
        Route::post('tenants/{tenant}/suspend', [SuperAdminTenantController::class, 'suspend'])->name('tenants.suspend');
        Route::post('tenants/{tenant}/activate', [SuperAdminTenantController::class, 'activate'])->name('tenants.activate');
        Route::delete('tenants/{tenant}', [SuperAdminTenantController::class, 'destroy'])->name('tenants.destroy');
        Route::post('tenants/{id}/restore', [SuperAdminTenantController::class, 'restore'])
            ->name('tenants.restore')
            ->whereNumber('id');

        Route::post('tenants/{tenant}/impersonate', [ImpersonationController::class, 'enter'])
            ->name('impersonation.enter');
        Route::post('impersonation/exit', [ImpersonationController::class, 'exit'])
            ->name('impersonation.exit');

        // ── Tipos de producto (catálogo global, asignable a tenants) ────────
        Route::get('product-types',                    [SuperAdminProductTypeController::class, 'index'])->name('product-types.index');
        Route::get('product-types/create',             [SuperAdminProductTypeController::class, 'create'])->name('product-types.create');
        Route::post('product-types',                   [SuperAdminProductTypeController::class, 'store'])->name('product-types.store');
        Route::get('product-types/{product_type}/edit',[SuperAdminProductTypeController::class, 'edit'])->name('product-types.edit');
        Route::put('product-types/{product_type}',     [SuperAdminProductTypeController::class, 'update'])->name('product-types.update');
        Route::delete('product-types/{product_type}',  [SuperAdminProductTypeController::class, 'destroy'])->name('product-types.destroy');

        // ── Tipos de lead ───────────────────────────────────────────────────
        Route::get('lead-types',                  [SuperAdminLeadTypeController::class, 'index'])->name('lead-types.index');
        Route::get('lead-types/create',           [SuperAdminLeadTypeController::class, 'create'])->name('lead-types.create');
        Route::post('lead-types',                 [SuperAdminLeadTypeController::class, 'store'])->name('lead-types.store');
        Route::get('lead-types/{lead_type}/edit', [SuperAdminLeadTypeController::class, 'edit'])->name('lead-types.edit');
        Route::put('lead-types/{lead_type}',      [SuperAdminLeadTypeController::class, 'update'])->name('lead-types.update');
        Route::delete('lead-types/{lead_type}',   [SuperAdminLeadTypeController::class, 'destroy'])->name('lead-types.destroy');

        // ── Tipos de cita ───────────────────────────────────────────────────
        Route::get('appointment-types',                         [SuperAdminAppointmentTypeController::class, 'index'])->name('appointment-types.index');
        Route::get('appointment-types/create',                  [SuperAdminAppointmentTypeController::class, 'create'])->name('appointment-types.create');
        Route::post('appointment-types',                        [SuperAdminAppointmentTypeController::class, 'store'])->name('appointment-types.store');
        Route::get('appointment-types/{appointment_type}/edit', [SuperAdminAppointmentTypeController::class, 'edit'])->name('appointment-types.edit');
        Route::put('appointment-types/{appointment_type}',      [SuperAdminAppointmentTypeController::class, 'update'])->name('appointment-types.update');
        Route::delete('appointment-types/{appointment_type}',   [SuperAdminAppointmentTypeController::class, 'destroy'])->name('appointment-types.destroy');

        // ── Super-admins (cross-tenant users con bypass total) ──────────────
        Route::get('users',                          [SuperAdminUserController::class, 'index'])->name('users.index');
        Route::get('users/create',                   [SuperAdminUserController::class, 'create'])->name('users.create');
        Route::post('users',                         [SuperAdminUserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit',              [SuperAdminUserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}',                   [SuperAdminUserController::class, 'update'])->name('users.update');
        Route::delete('users/{user}',                [SuperAdminUserController::class, 'destroy'])->name('users.destroy');
        Route::post('users/{id}/restore',            [SuperAdminUserController::class, 'restore'])
            ->name('users.restore')->whereNumber('id');
        Route::delete('users/{id}/force',            [SuperAdminUserController::class, 'forceDelete'])
            ->name('users.force-delete')->whereNumber('id');
        Route::get('users/{user}/credentials',       [SuperAdminUserController::class, 'showCredentials'])->name('users.credentials');
        Route::get('users/{user}/reset-password',    [SuperAdminUserController::class, 'resetPasswordForm'])->name('users.reset-password.form');
        Route::post('users/{user}/reset-password',   [SuperAdminUserController::class, 'resetPassword'])->name('users.reset-password');

        // ── Perfil del super-admin ──────────────────────────────────────────
        Route::get('profile',          [SuperAdminProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile',          [SuperAdminProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [SuperAdminProfileController::class, 'updatePassword'])->name('profile.password');
    });
