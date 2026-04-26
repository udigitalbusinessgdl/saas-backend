# ADR 0007 — Estrategia multi-tenant

**Estado:** Aceptado
**Fecha:** 2026-04-25
**Autores:** Equipo Udigital

---

## Contexto

El backend actual es single-tenant para Pastelería América. La visión del producto es convertirlo en SaaS multi-tenant para 10-20 clientes de la agencia Udigital en 12 meses, con suscripción objetivo de $500-700 MXN/mes/tenant. Esto pone presión en que el costo marginal de operar un tenant nuevo sea casi cero.

Se evaluaron tres estrategias de aislamiento: DB por tenant, schema por tenant, y columna `tenant_id` con global scope.

---

## Decisión

**Single DB, single schema, columna `tenant_id` en cada tabla de negocio con global scope automático aplicado vía Eloquent trait.**

Resolución del tenant:
- **Admin** (`/admin/*`): identificación por login. El tenant se fija en sesión a partir de `tenant_users` del usuario autenticado.
- **API pública** (`/api/v1/*`): header `X-Tenant-Slug` requerido. El sitio React baked-in lo envía vía `VITE_TENANT_SLUG`.
- **Super-admin** (`/super-admin/*`): selector de tenant en sesión. Una vez elegido, scope automático aplica.

Modelo de roles:
- `users.role` desaparece. Los roles viven en `tenant_users` (pivot).
- `users.is_super_admin BOOLEAN` reemplaza el bypass cross-tenant.
- Roles por tenant: `owner`, `admin`, `editor`, `viewer`, `location_admin` (este último con `location_id` en pivot).

---

## Razones

**Costo marginal mínimo por tenant.** A $500-700 MXN/mes/tenant con 10-20 tenants proyectados, ni DB-por-tenant ni schema-por-tenant cierran finanzas: cada uno requiere provisión, migraciones N veces, y operación N veces. Una sola DB compartida con `tenant_id` mantiene el costo casi constante al agregar tenants.

**Laravel + MySQL son ergonómicos para este patrón.** Global scopes vía Eloquent trait, middleware para resolver tenant, y observers para setear `tenant_id` en `creating` son features estándar. No requiere infraestructura adicional.

**MVP en 2 meses.** DB-por-tenant requeriría diseñar provisión automática, gestión de credenciales por tenant, y CI que migre N bases. No cabe en el plazo.

**Resolución por login (admin) elimina infra DNS.** Usar subdominios para el admin requiere wildcard DNS + cert wildcard en Cloudflare desde día 1. Identificar el tenant por la sesión del usuario logueado es trivial, sin infra extra. Limitación aceptada: un usuario regular pertenece a un solo tenant. Si la agencia Udigital necesita gestionar varios tenants con un solo usuario, se crean cuentas separadas o se agrega selector en sprint posterior.

**Header `X-Tenant-Slug` para API pública.** Un sitio React deployment es de un tenant, su `VITE_TENANT_SLUG` baked al build siempre lo identifica. Cero cambios en el contrato `/api/v1/*` salvo el header. Path-based (`/api/v1/t/{slug}/...`) rompería el contrato existente con el repo React. Subdomain-based requiere DNS + cert que no se justifica para MVP.

---

## Trade-offs aceptados

**Bug en un global scope = leak cross-tenant.** El aislamiento depende de disciplina + tests + code review. Mitigaciones:
- Trait `BelongsToTenant` falla cerrado: si no hay tenant en el contexto, lanza excepción en lugar de devolver toda la tabla.
- Tests de aislamiento entre tenants A y B (no son blocker de merge — son code review por decisión del founder).
- `super-admin` solo bypassea con métodos explícitos (`withoutTenantScope()`); nunca implícito.

**Cache compartido peligroso.** Cualquier `Cache::remember('products', ...)` debe incluir `tenant_id` en la key. Hoy no se usa cache en queries de negocio; cuando se agregue, requiere disciplina.

**FK polimórficas (`mediables`) sin constraint cross-tenant.** No es viable a nivel DB sin triggers. Aceptado: cubierto por scoping en queries y tests.

**Slug colisiones se resuelven por `unique(tenant_id, slug)`.** Todos los `unique(slug)` actuales mutan a compuesto. Romper este invariant rompe URLs.

---

## Tablas y estructura

### `tenants`
| Columna | Tipo | Notas |
|---|---|---|
| `id` | bigint | PK |
| `slug` | varchar(80) unique | Identificador estable usado para buckets R2, futuros subdominios, paths. Ej: `pasteleria-america` |
| `name` | varchar(200) | Nombre comercial del tenant |
| `status` | varchar(20) | active / suspended / cancelled |
| `primary_color` | char(7) | Hex `#RRGGBB` |
| `accent_color` | char(7) | Hex `#RRGGBB` |
| `logo_media_id` | bigint nullable FK media_assets | Logo subido vía media library existente |
| `settings` | json nullable | Bag para flags por tenant |
| `created_at`, `updated_at`, `deleted_at` | | Soft delete |

### `tenant_users`
| Columna | Tipo | Notas |
|---|---|---|
| `id` | bigint | PK |
| `tenant_id` | bigint NOT NULL FK tenants | Los super-admins NO se registran en `tenant_users`; su rol viene de `users.is_super_admin` |
| `user_id` | bigint FK users | |
| `role` | varchar(20) | owner / admin / editor / viewer / location_admin |
| `location_id` | bigint nullable FK locations | Solo aplica para `location_admin` |
| `created_at`, `updated_at` | | |

Unique compuesto: `(tenant_id, user_id)`.

### `users`
- Quita `role` (existe hoy).
- Agrega `is_super_admin BOOLEAN DEFAULT false`.

### Todas las tablas de negocio
Agregan `tenant_id BIGINT NOT NULL FK tenants ON DELETE CASCADE`.

Tablas afectadas (incluyendo schema-only sin admin actual):
- `product_categories`, `products`, `product_prices`, `media_assets`, `mediables`, `promotions`, `promotion_products`, `locations`, `site_settings`, `galleries`, `gallery_items`, `audit_logs`
- `blog_posts`, `videos`, `testimonials`, `page_blocks` (schema-only por ahora)

Tablas de traducciones (`*_translations`) NO necesitan `tenant_id`; heredan vía FK al padre con cascade.

Todos los `unique(slug)` actuales pasan a `unique(tenant_id, slug)`.

### Componentes nuevos en código

- Trait `App\Models\Concerns\BelongsToTenant` — global scope, observer en `creating` para autoset.
- Helper `tenant()` — retorna `Tenant` activo del request.
- Middleware `App\Http\Middleware\IdentifyTenant` — admin: lee `tenant_users` del user. API pública: lee header. Super-admin: lee selector de sesión.
- Middleware `App\Http\Middleware\EnsureUserBelongsToTenant`.
- Service `App\Services\Tenant\TenantService` — crear/suspender/restaurar tenant, asignar usuarios.

---

## Plan de migración de datos

DB local vacía al 2026-04-25. Nada en producción. Por eso:

- Se **reescriben** las 19 migraciones existentes para que cada `Schema::create` ya incluya `tenant_id` desde día 1.
- Cualquier dev con DB poblada localmente hace `migrate:fresh`.
- No se crea cadena de migraciones `alter_*_add_tenant_id`.

Si en el futuro hay datos en producción y se necesita cambio similar, ese trabajo va en migración incremental, no reescritura.

---

## Consecuencias

**Positivas:**
- Costo de operar un tenant adicional es casi cero (un INSERT en `tenants`).
- Migraciones aplican una vez para todos los tenants.
- Onboarding nuevo cliente = crear tenant + usuario admin desde super-admin UI. Cuestión de minutos.

**Negativas:**
- Defensa contra leak depende de disciplina (mitigado).
- No hay aislamiento físico entre tenants — un cliente que requiera compliance estricto necesitaría DB dedicada (no cliente del MVP).
- Schema cambia para todos al agregar columna a una tabla existente — coordinación de release necesaria.

**Pendiente de revisar antes de fase 2:**
- Custom domains (`tenant_domains` activa) cuando un tenant pida dominio propio.
- Migración de R2 paths de `clients/pasteleria-america` a `tenants/{slug}` para uniformidad.
- Selector de tenant en admin para users que pertenezcan a múltiples tenants.

---

## Referencias

- `docs/mvp1/tenant-identification.md` — contratos concretos de identificación
- `docs/mvp1/sprint-1-scope.md` — alcance del sprint
- `docs/mvp1/deferred-decisions.md` — deuda y decisiones diferidas
- `docs/saas-evolution-notes.md` — notas previas (queda como historial; este ADR las reemplaza para MVP)
