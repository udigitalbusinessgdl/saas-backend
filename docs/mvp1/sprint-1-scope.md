# Sprint 1 — Multi-tenant + Roles definitivos

Sprint que cubre los puntos 1 y 2 del roadmap MVP.

---

## Objetivos

1. La aplicación opera multi-tenant: cualquier query de negocio scopea automáticamente al tenant del request.
2. Los roles viven en `tenant_users`, no en `users`. Existe `super-admin` con bypass.
3. Existe UI super-admin mínima para crear/editar/suspender tenants y configurar branding.
4. La data actual de Pastelería América queda como tenant 1 con admin asignado.
5. Las 19 migraciones existentes se reescriben para incluir `tenant_id` desde el `Schema::create` original.

---

## En el alcance

### Schema

- [ ] Reescribir migración `0001_01_01_000000_create_users_table.php`: agregar `is_super_admin BOOLEAN`. Quitar nada (la `role` la añade la migración 000001 — a ésta se le quita el contenido cuando ya no aplique).
- [ ] Eliminar la migración `2026_04_17_000001_add_role_to_users_table.php` (el rol ya no vive en users).
- [ ] Eliminar la migración `2026_04_17_000011_alter_status_columns_to_varchar.php` parcialmente: ya no aplica para `users.role`. Mantener para los `status` de contenido.
- [ ] Crear migración `2026_04_25_000001_create_tenants_table.php`.
- [ ] Crear migración `2026_04_25_000002_create_tenant_users_table.php`.
- [ ] Reescribir cada migración existente que crea tabla de negocio para incluir `tenant_id BIGINT NOT NULL FK tenants ON DELETE CASCADE`:
  - `2026_04_17_000002_create_product_categories_table.php`
  - `2026_04_17_000003_create_products_table.php`
  - `2026_04_17_000004_create_product_prices_table.php`
  - `2026_04_17_000005_create_media_assets_table.php`
  - `2026_04_17_000006_create_mediables_table.php`
  - `2026_04_17_000007_create_promotions_table.php`
  - `2026_04_17_000009_create_promotion_products_table.php`
  - `2026_04_17_000010_create_audit_logs_table.php`
  - `2026_04_17_000018_create_galleries_table.php` (galleries y gallery_items)
  - `2026_04_17_000019_create_videos_table.php`
  - `2026_04_17_000020_create_blog_posts_table.php`
  - `2026_04_17_000021_create_testimonials_table.php`
  - `2026_04_17_000022_create_locations_table.php`
  - `2026_04_17_000023_create_page_blocks_table.php`
  - `2026_04_17_000024_create_site_settings_table.php`
- [ ] Mutar todos los `unique(slug)` a `unique(tenant_id, slug)`.
- [ ] Agregar columna `logo_media_id` (FK media_assets) en `tenants`.

### Modelos

- [ ] `App\Models\Tenant` con relaciones (users vía pivote, etc.).
- [ ] `App\Models\TenantUser` (pivot) con relaciones, casts.
- [ ] Trait `App\Models\Concerns\BelongsToTenant`:
  - Aplica global scope `TenantScope`.
  - Observer en `creating` que setea `tenant_id` desde `tenant()`.
  - Si no hay tenant en contexto y modelo es scopeado: lanza excepción.
- [ ] Aplicar `BelongsToTenant` a todos los modelos de negocio.
- [ ] `App\Models\User`: agregar `is_super_admin`, eliminar `role` y los métodos `isOwner/isAdmin/isEditor/isViewer/canPublish/canCreate/canEdit/canDelete`. Estos métodos pasan a `TenantUser`.

### Middleware y resolución

- [ ] `App\Http\Middleware\IdentifyTenant` con tres modos según ruta:
  - admin → sesión post-login
  - api → header `X-Tenant-Slug`
  - super-admin → bypass
- [ ] `App\Http\Middleware\EnsureUserBelongsToTenant` para `/admin/*`.
- [ ] `App\Http\Middleware\RequireSuperAdmin` para `/super-admin/*`.
- [ ] Helper global `tenant()`.
- [ ] Registro de aliases de middleware en `bootstrap/app.php`.

### Policies

- [ ] Reescribir `UserRole` enum: agregar `LocationAdmin = 'location_admin'`. Mover métodos de capability del modelo `User` al pivot `TenantUser`.
- [ ] Refactorizar todos los policies (`ProductPolicy`, `ProductCategoryPolicy`, `LocationPolicy`, `PromotionPolicy`, `MediaAssetPolicy`, `GalleryPolicy`) para que el rol venga de `$user->currentTenantUser()->role` en lugar de `$user->role`.

### Super-admin UI

- [ ] Rutas `/super-admin/*` (en `routes/web.php`).
- [ ] Controller `App\Http\Controllers\SuperAdmin\TenantController` con: index, create, store, edit, update, suspend, restore.
- [ ] Controller `App\Http\Controllers\SuperAdmin\ImpersonationController` con: enter (POST), exit (POST).
- [ ] Vistas Blade en `resources/views/super-admin/` para tenants index/create/edit con Tailwind.
- [ ] Banner de impersonación visible en todo `/admin/*` cuando hay `impersonating_tenant_id`.
- [ ] FormRequests: `StoreTenantRequest`, `UpdateTenantRequest` (validan slug único, hex de colores, status válido, logo opcional).

### CORS y API

- [ ] `config/cors.php`: agregar `X-Tenant-Slug` a `allowed_headers`.
- [ ] Modificar todos los `Api/V1/Public/*Controller` para que dependan de `tenant()` (vía middleware) y eliminar referencias hardcoded a single-tenant.
- [ ] Comportamiento de error documentado en `tenant-identification.md`: 400/404/503 según caso.

### Seeders

- [ ] Eliminar/refactorizar `OwnerUserSeeder`.
- [ ] Crear `SuperAdminUserSeeder`: lee `SUPERADMIN_EMAIL` y `SUPERADMIN_PASSWORD` del `.env`, crea super-admin sin tenant. Idempotente.
- [ ] Crear `DemoTenantSeeder`: crea tenant Pastelería América con slug `pasteleria-america`, branding default, y crea un `TenantUser` con role `admin` asignado a ese tenant. Email/password configurable vía `.env` (`DEMO_TENANT_ADMIN_EMAIL`, `DEMO_TENANT_ADMIN_PASSWORD`).
- [ ] `DatabaseSeeder` orquesta los dos.

### Tests (mínimos para code review)

- [ ] Test que verifica que sin tenant en contexto, queries de modelos con `BelongsToTenant` lanzan excepción.
- [ ] Test cross-tenant: tenant A crea producto, tenant B autenticado no lo ve y no lo puede editar.
- [ ] Test API pública con `X-Tenant-Slug` correcto, vacío, e inválido.
- [ ] Test impersonación super-admin: entra/sale, queries scopean correctamente.
- [ ] Tests existentes refactorizados para que no rompan (factories deben crear tenant).

### `.env.example`

- [ ] Agregar `SUPERADMIN_EMAIL`, `SUPERADMIN_PASSWORD`.
- [ ] Agregar `DEMO_TENANT_ADMIN_EMAIL`, `DEMO_TENANT_ADMIN_PASSWORD`.
- [ ] **NO** dejar credenciales R2 reales (recordatorio del hallazgo crítico).

---

## Fuera del alcance del sprint 1

- `product_locations` pivot (productos por sucursal) → sprint 3.
- Carrito y checkout → sprint 3.
- Stripe / pasarela de pagos por tenant → sprint 4.
- Custom domains tabla `tenant_domains` activa → fase 2.
- Migración R2 paths a `tenants/{slug}` → fase 2.
- Endurecimiento `/api/v1/*` (rate limit, etc.) → sprint 4.
- Auth admin throttle → sprint 4 (pero documentado en `deferred-decisions.md`).
- Multi-idioma admin → no planeado.
- Selector de múltiples tenants para usuarios regulares → no planeado para MVP.
- UI granular de gestión de usuarios por tenant_admin (crear editores, asignarlos a sucursales) → puede ir en sprint 1 si alcanza tiempo, sino sprint 2.

---

## Criterios de aceptación

1. `php artisan migrate:fresh --seed` deja la DB con un super-admin, un tenant Pastelería América, un tenant_admin asignado y schema completo.
2. Login del super-admin redirige a `/super-admin/tenants`.
3. Login del tenant_admin redirige a `/admin/dashboard` con su tenant fijo.
4. `GET /api/v1/products` sin header retorna 400.
5. `GET /api/v1/products` con `X-Tenant-Slug: pasteleria-america` retorna productos (vacío al inicio, sin error).
6. Test de aislamiento cross-tenant pasa.
7. Suite de tests existente pasa (refactorizada para crear tenant donde haga falta).
8. UI super-admin permite crear nuevo tenant y verificar que su admin no ve data del tenant Pastelería América.

---

## Riesgos durante la ejecución

- **Reescritura de migraciones existentes** rompe DBs locales en uso. Comunicar a los devs antes del merge: "después de pull, hacer `migrate:fresh --seed`".
- **Refactor de tests existentes**: la mayoría asume single-tenant. Hay que actualizar factories para crear tenant + asignar `tenant_id` al modelo. Estimación: 1 día solo en tests.
- **`tenant_users.tenant_id` es NOT NULL.** Los super-admins NO se registran en `tenant_users`. Su rol viene de `users.is_super_admin`.
- **`mediables` polimórfico** con `tenant_id`: el pivot lleva `tenant_id` también, redundante con `media_assets.tenant_id` y `mediable.tenant_id`. Aceptado para evitar joins en autorización.
