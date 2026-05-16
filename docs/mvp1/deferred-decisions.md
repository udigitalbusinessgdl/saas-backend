# Decisiones diferidas y deuda registrada

Listado consolidado de decisiones que se difieren a sprints posteriores o fases futuras, y deuda técnica detectada que debe atacarse antes de producción.

---

## Hallazgos críticos de seguridad — atacar antes de producción

Identificados durante el análisis del 2026-04-25.

| Item | Impacto | Estado |
|---|---|---|
| Credenciales R2 en `.env.example` | Si son reales, comprometidas | **PENDIENTE — el `.env.example` ya está limpio (commit del refactor sprint 1) pero queda rotar las creds reales en Cloudflare y limpiar git history (BFG/filter-repo) si las del commit original eran reales** |
| Archivos sin trackear `cookies.txt`, `cookies2.txt`, `login.html`, `login2.html`, `norton-root.pem` | Posible filtración de creds | **CERRADO — agregados a `.gitignore` (patrones `cookies*.txt`, `login*.html`, `*.pem`). Revisar contenido y borrar manualmente si no se necesitan** |
| `Admin\AuthController::login` sin throttle | Credential stuffing | **CERRADO — `RateLimiter` por (email + IP), 5 intentos / 60s. Tests cubriendo lockout y reset post-login exitoso (`AuthFlowTest`)** |
| `/api/v1/*` sin rate limit | DoS trivial | **CERRADO — middleware `throttle:60,1` aplicado al grupo `/api/v1/*`. Para tenants con tráfico alto, considerar throttle compuesto por (tenant_id + IP) en sprint posterior** |
| `config/cors.php` con `allowed_origins = ['*']` cuando `FRONTEND_URL` está vacío | Cualquier origen consume API en dev | PENDIENTE — forzar valor explícito en producción vía deploy checklist |
| PHP `upload_max_filesize` y `post_max_size` con default ~2-8 MB | Bloquea uploads de video (cap app es 50 MB) con 413 antes de llegar a Laravel | PENDIENTE — en Hostinger configurar vía hPanel: `upload_max_filesize=55M`, `post_max_size=60M`, `max_execution_time=120`. Sin esto, los videos cerca del cap fallan con error confuso de servidor |

---

## Decisiones diferidas a fase 2

| Tema | Decisión actual | Cuándo revisar |
|---|---|---|
| Drag & drop para reordenar testimonios/colaboradores/galería | `sort_order` numérico en formulario | Si los catálogos crecen >20 items por módulo |
| Programar publicación a futuro de blog posts | Solo "publicar ahora" — `published_at = now()` al publicar | Si pide cliente con calendario editorial |
| `page_blocks` admin (constructor de páginas) | Schema existe; admin queda fuera del Portal | Cuando se decida construir un page builder real |
| Tags / categorías de blog | No soportado | Si crece el catálogo de posts y se vuelve útil filtrar |
| `_media-picker` con paginación / búsqueda | Lista los últimos 60 activos | Si la librería supera ~100 imágenes activas y se vuelve incómodo |
| Custom domains por tenant (cliente apunta `pasteleriaamerica.mx` al backend) | Diferido. Todos usan subdominio del backend Udigital al inicio. | Cuando el primer cliente lo solicite explícitamente |
| Migración de blobs R2 legacy de `clients/pasteleria-america/...` a `tenants/pasteleria-america/...` | Uploads nuevos ya usan `tenants/{slug}/media/...` (disco `r2_root`). Los assets viejos siguen vivos bajo `clients/pasteleria-america/` y `MediaAsset::publicUrl()` soporta ambos paths. | Cuando se quiera consolidar — comando artisan que mueva blobs en R2 y reescriba `MediaAsset.path` (disk `r2` → `r2_root`). No es urgente; los assets viejos no se rompen. |
| Tabla `tenant_domains` activa | No se crea en MVP. | Cuando lleguen custom domains |
| Selector de múltiples tenants para users regulares | No soportado. Un user = un tenant. | Si alguna agencia/cliente requiere gestión cross-tenant explícita |
| Multi-idioma admin (más allá de español) | No planeado. | Si entra cliente con requirement |
| Search full-text en productos | No planeado para MVP. MySQL FULLTEXT está disponible. | Cuando catálogos crezcan o cliente lo pida |

---

## Decisiones que se cierran en sprints siguientes del MVP

| Tema | Sprint asignado | Notas |
|---|---|---|
| `product_locations` pivot (toggle disponibilidad por sucursal) | 3 | Necesario para que `location_admin` tenga algo que editar |
| Cupo diario por sucursal por producto | Fase 2 | Confirmado out-of-scope para MVP por founder |
| Carrito server-side vs tokenizado | 3 | Decisión final cuando empiece sprint, "lo más simple" según founder |
| Stripe Connect — cada tenant configura sus credenciales desde admin | 4 | Columnas encriptadas con `encrypted` cast |
| Webhook de confirmación de pago | 4 | Endpoint `/webhooks/stripe/{tenant_slug}` o similar |
| Modelo `Order` + estados | 4 | pendiente_pago, pagado, listo, entregado, cancelado |
| Validaciones editoriales al publicar (nombre ES + precio actual) | 4 | Documentado en `editorial-publishing-rules.md` |
| Auditoría de seguridad de `/api/v1/*` (rate limit, scope tenant, validación inputs) | 4 | |
| UAT con cliente (Pastelería América) | 4 | Después del hardening |
| Throttle login admin | 4 (junto con hardening) | |

---

## Deuda técnica detectada en el análisis inicial

No bloquea sprint 1 pero conviene cerrar antes de pasar al sprint 4.

| Item | Archivo / referencia | Acción |
|---|---|---|
| `ProductController` admin llama `withTrashed()` dos veces | `app/Http/Controllers/Admin/ProductController.php:22-24` | Eliminar duplicado |
| `SiteSettingController` público hardcodea las keys | `app/Http/Controllers/Api/V1/Public/SiteSettingController.php:15-21` | Refactor para exponer dinámico por `is_public=true` agrupado por `group`. Coordinar con repo React |
| `ProductService::update` no setea `updated_by` | `app/Services/Product/ProductService.php` | Inyectar user y actualizar columna |
| `ProductController::destroy` no setea `deleted_by` | `app/Http/Controllers/Admin/ProductController.php` | Setear antes de `$model->delete()` (la migración 000016 ya lo documenta como responsabilidad del servicio) |
| `Product::lockForUpdate()->findOrFail` en SQLite no aplica lock real | `app/Services/Pricing/PricingService.php:29` | Documentar limitación en tests; no bloquea |
| `MediaAsset::publicUrl()` asume bucket R2 público | `app/Models/MediaAsset.php:42-56` | Si algún tenant requiere bucket privado/presigned, refactorizar |
| Tablas schema-only sin admin (videos/page_blocks) | varias migraciones | En sprint 1 reciben `tenant_id`. Su admin/API no entra al MVP. (Blog y Testimonials cubiertos por el sprint Portal — ADR 0008) |
| `featured_image` derivada de "primera imagen de gallery" en lugar de flag explícito | `app/Http/Controllers/Api/V1/Public/ProductController.php:60-73` | Decidir antes de UAT: ¿flag `is_featured` real en pivote o se acepta el comportamiento actual? |

---

## Convenciones que deben respetarse durante el desarrollo

Documentadas para que cualquier dev del equipo (o nuevo agente Claude Code en futura sesión) las herede:

1. **Todo modelo de negocio nuevo lleva `BelongsToTenant`.** Si una migración crea tabla de negocio sin `tenant_id`, hay un bug.
2. **Cache keys deben incluir `tenant_id`.** Sin excepción. Hoy no hay cache de queries de negocio; cuando se agregue, atender esto.
3. **`Model::all()` y queries sin scope** son code smell. Usar siempre con scope; si necesitas cross-tenant, `withoutGlobalScope` explícito.
4. **`audit_logs` para acciones del super-admin durante impersonación** llevan `meta.impersonating = true`.
5. **Tests Feature deben crear un tenant** (o usar factory con `forTenant()`) y autenticar con un user dentro de ese tenant.
6. **Migraciones nunca usan `migrate:fresh` en producción.** Solo desarrollo / staging.
7. **Cualquier columna nueva con info por tenant** se agrega con migración incremental (a partir del primer release a prod), no se reescribe la migración original.
