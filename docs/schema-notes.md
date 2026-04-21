# Schema Notes — Pastelería América Backend

Documento de referencia para el schema MySQL 8 final del proyecto.
Detalla las decisiones de modelado, diferencias respecto al schema PostgreSQL original
y convenciones aplicadas en las migraciones Laravel.

---

## 1. Resumen del schema final

### Tablas MVP (activas en producción desde el inicio)

| Tabla                       | Descripción                                          |
|-----------------------------|------------------------------------------------------|
| `users`                     | Usuarios admin (equivale a admin_users del spec PG)  |
| `product_categories`        | Categorías de productos con status editorial         |
| `product_category_translations` | Traducciones de categorías (lang_code flexible)  |
| `products`                  | Catálogo de productos con precio desnormalizado      |
| `product_translations`      | Traducciones de productos (nombre, descripción)      |
| `product_prices`            | Historial de precios; is_current marca el vigente    |
| `media_assets`              | Biblioteca de archivos (Cloudflare R2)               |
| `mediables`                 | Pivot polimórfico media ↔ entidades                  |
| `promotions`                | Promociones del carrusel público                     |
| `promotion_translations`    | Traducciones de promociones                          |
| `promotion_products`        | Pivot N:N promociones ↔ productos                    |
| `audit_logs`                | Bitácora de acciones editoriales                     |

### Tablas de infraestructura Laravel

| Tabla                  | Origen                      |
|------------------------|-----------------------------|
| `sessions`             | Laravel session driver DB   |
| `cache` / `cache_locks`| Laravel cache driver DB     |
| `jobs` / `job_batches` | Laravel queue                |
| `failed_jobs`          | Laravel queue                |
| `password_reset_tokens`| Laravel auth                 |

### Tablas de expansión (schema creado, módulo admin pendiente)

| Tabla                       | Módulo futuro     |
|-----------------------------|-------------------|
| `galleries`                 | Galería de fotos  |
| `gallery_translations`      | i18n galería      |
| `gallery_items`             | Ítems de galería  |
| `videos`                    | Video embed       |
| `video_translations`        | i18n video        |
| `blog_posts`                | Blog/Noticias     |
| `blog_post_translations`    | i18n blog         |
| `testimonials`              | Testimonios       |
| `testimonial_translations`  | i18n testimonios  |
| `locations`                 | Sucursales/Mapa   |
| `location_translations`     | i18n sucursales   |
| `page_blocks`               | CMS liviano       |
| `page_block_translations`   | i18n bloques CMS  |
| `site_settings`             | Config global     |

---

## 2. Diferencias clave vs. schema PostgreSQL original

### 2.1 admin_users / admin_user_roles → users.role

El schema PostgreSQL original planteaba una tabla `admin_users` separada de los
usuarios públicos, y una tabla `admin_user_roles` para la relación roles.

**Decisión:** En este proyecto no existe registro público de usuarios. La tabla
estándar `users` de Laravel funciona como `admin_users`. Los roles se modelan como
una columna `role varchar(20)` en `users`, mapeada al enum PHP `UserRole`.

No se crea tabla `admin_user_roles` — la relación es 1:1 (un usuario tiene un rol).
Si en el futuro se necesitan múltiples roles por usuario, se puede migrar a una tabla
pivot sin cambiar el schema de `users`.

### 2.2 PostgreSQL CREATE TYPE ENUM → VARCHAR(20) con validación en app

PostgreSQL usa tipos ENUM rígidos (`CREATE TYPE status AS ENUM(...)`). Agregar
un nuevo valor requiere `ALTER TYPE` que bloquea la tabla.

**Decisión:** En MySQL se convirtieron las columnas ENUM a `VARCHAR(20)`:
- `product_categories.status`
- `products.status`
- `promotions.status`
- `users.role`

La validación de valores permitidos vive en los enums PHP `ContentStatus` y `UserRole`.
Esto permite agregar nuevos estados sin migraciones bloqueantes.

### 2.3 JSONB → JSON

PostgreSQL usa `JSONB` (binario, indexable). MySQL 8 usa `JSON` estándar.

**Impacto:** Sin índices funcionales sobre campos JSON en MySQL. Si se necesita
filtrar por un campo dentro de JSON (ej. `site_settings.value->>'color'`), se
debe extraer a columna propia o usar índices generados (MySQL 8 los soporta).

**Columnas afectadas:** `audit_logs.before_json`, `audit_logs.after_json`,
`audit_logs.meta`, `page_blocks.content`, `page_block_translations.content`,
`site_settings.value`.

### 2.4 TIMESTAMPTZ → TIMESTAMP

PostgreSQL usa `TIMESTAMPTZ` (con timezone). MySQL 8 usa `TIMESTAMP` que almacena
en UTC internamente y convierte a la timezone de la sesión.

**Decisión:** La aplicación Laravel opera en UTC (`config/app.php timezone = 'UTC'`).
Toda conversión de timezone se hace en la capa de presentación (frontend React /
Blade), no en la DB.

### 2.5 UUID generado por DB → UUID generado en aplicación

El schema PostgreSQL usaba `gen_random_uuid()` como default de columnas UUID.

**Decisión:** Los IDs son `BIGINT AUTO_INCREMENT` (pk estándar Laravel). Los UUIDs
que aparecen en el sistema (nombres de archivo en R2, keys de sesión) se generan
en PHP con `Str::uuid()` antes de persistir.

No se usan UUIDs como PK en ninguna tabla para simplificar joins y paginación.

### 2.6 product_prices: temporal → simple con is_current

El schema PostgreSQL original modelaba el historial de precios con
`effective_from` / `effective_to` para rangos temporales solapados.

**Decisión final:** Modelo simple con `is_current` boolean:
- Un producto tiene muchos `product_prices` en historial.
- Solo **uno** puede tener `is_current = true`.
- `PricingService.setCurrent()` garantiza esto con `lockForUpdate()` en transacción.
- No hay restricción UNIQUE en DB sobre `(product_id, is_current)` — la garantía
  vive en el servicio para permitir tests y seeds sin transacción completa.

Campos renombrados (migración 013):
- `amount` → `price_amount` (nombre semántico explícito)
- `set_by` → `created_by` (consistencia con auditoría)

Campos agregados:
- `cost_amount decimal nullable` (costo interno para cálculo de margen)
- `deleted_at` / `deleted_by` (soft delete en historial de precios)

### 2.7 lang_code: CHAR(2) → VARCHAR(10)

CHAR(2) solo soporta ISO 639-1 de dos letras (`es`, `en`).
VARCHAR(10) soporta tags BCP-47 completos: `es-MX`, `en-US`, `pt-BR`.

Afecta todas las tablas de traducciones existentes y nuevas (migración 012).

---

## 3. Decisiones de modelado

### 3.1 Soft delete

Todas las entidades operativas principales tienen `deleted_at` (SoftDeletes de Laravel)
y `deleted_by` (FK nullable a `users`, seteado por el service antes de `$model->delete()`).

**Entidades con soft delete:**
- `products`
- `product_categories`
- `product_prices`
- `promotions`
- `media_assets`
- Todas las tablas de expansión

**Sin soft delete:**
- `site_settings` (siempre presente)
- Tablas de traducciones (cascadeOnDelete con la entidad padre)
- Tablas pivot (`mediables`, `promotion_products`, `gallery_items`)
- Tablas de infraestructura Laravel

### 3.2 Traducción por entidad

Patrón consistente en todo el schema:

```
entidad (slug, status, sort_order, ...)
└── entidad_translations (entidad_id, lang_code VARCHAR(10), campo1, campo2, ...)
    UNIQUE (entidad_id, lang_code)
```

El idioma inicial es `es` (español). La clave `lang_code` flexible permite
agregar `en`, `fr`, `es-MX` sin cambios de schema.

### 3.3 Media (mediables polimórfico)

Los archivos se relacionan con entidades vía la tabla `mediables` (polimórfica).
Permite que múltiples entidades compartan assets sin duplicar archivos.

Las promociones usan adicionalmente `media_id` como FK directa para su banner
principal (un solo asset destacado, acceso directo sin join a mediables).

```
Regla: solo una media con collection='primary' por entidad.
Garantía: en ProductMediaService (no en DB).
```

### 3.4 Precio desnormalizado en products.price

`products.price` es una caché desnormalizada del precio actual.
`PricingService.setCurrent()` la sincroniza en la misma transacción.

Esta caché permite leer el precio sin JOIN a `product_prices` en listados públicos.
El precio "verdadero" y autorizado siempre es `product_prices WHERE is_current=1`.

### 3.5 Auditoría (audit_logs)

Campos:
- `auditable_type` / `auditable_id`: entidad afectada (estilo Eloquent MorphMap)
- `action`: `created|updated|published|archived|restored|deleted`
- `before_json`: snapshot del registro ANTES de la acción
- `after_json`: snapshot del registro DESPUÉS de la acción
- `meta`: datos auxiliares (IP, user_agent, contexto adicional)
- `user_id`: quién ejecutó la acción (nullable para acciones de sistema)

Índice: `(auditable_type, auditable_id, created_at)` para filtrado por entidad y fecha.

### 3.6 Roles

| Rol     | canPublish | Acceso                              |
|---------|------------|-------------------------------------|
| owner   | ✅          | Todo, incluyendo gestión de usuarios|
| admin   | ✅          | Todo el contenido                   |
| editor  | ❌          | CRUD básico, no puede publicar      |
| viewer  | ❌          | Solo lectura (sin acciones write)   |

---

## 4. Notas sobre tablas de expansión

Las tablas de expansión están **migradas en DB** pero sus módulos admin aún no
están implementados. Esto permite:

1. No bloquear el deploy de MVP por funcionalidades futuras.
2. Tener FK constraints correctas desde el inicio.
3. Hacer seeding de datos de prueba sin cambios de schema.

**Al implementar cada módulo, se necesitará:**
- Modelo Eloquent
- Service + Policy
- FormRequest Store/Update
- Admin Controller (CRUD + publish/archive/restore)
- Vistas Blade (index, create, edit, show)
- API Controller público (si aplica)
- Tests Feature

---

## 5. Índices importantes

```sql
-- Listado público de productos
products(status, deleted_at, sort_order, product_category_id)

-- Precio actual por producto
product_prices(product_id, is_current, created_at)

-- Carrusel de promociones públicas
promotions(status, deleted_at, priority, start_at, end_at)

-- Librería de media filtrada por tipo
media_assets(kind, deleted_at, created_at)

-- Historial de auditoría por entidad + fecha
audit_logs(auditable_type, auditable_id, created_at)
```

---

## 6. Comandos de referencia

```bash
# Aplicar todas las migraciones en orden
php artisan migrate

# Reiniciar DB completa + seeders (desarrollo)
php artisan migrate:fresh --seed

# Solo datos base (owner user)
php artisan db:seed --class=OwnerUserSeeder

# Verificar estado de migraciones
php artisan migrate:status

# Tests completos
php artisan test

# Tests de pricing (los más afectados por el rename)
php artisan test tests/Unit/Pricing/PricingServiceTest.php
```

---

## 7. Variables de entorno para seeder

```dotenv
# Configuración del usuario owner inicial
OWNER_NAME="Propietario América"
OWNER_EMAIL="owner@pasteleriaamerica.mx"
OWNER_PASSWORD="clave-segura-aqui"
```
