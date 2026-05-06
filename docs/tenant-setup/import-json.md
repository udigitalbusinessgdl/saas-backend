# Tenant Setup — Archivo de import (JSON v1)

Guía para preparar el JSON `tenant-export/v1` que se consume con
`php artisan tenant:import` o desde el UI super-admin (Tenants → Importar).

> **Importante** — Idempotencia es la regla principal: el importer hace
> `updateOrCreate` por slug en cada sección. Re-importar el mismo JSON
> NO duplica nada. Por eso todos los `slug` deben ser estables y deterministas.

---

## Resumen

| Sección                | Idempotencia por                   | Obligatoria | Assets que descarga el importer |
|------------------------|------------------------------------|-------------|--------------------------------|
| `tenant`               | `slug`                             | **sí**      | logo (1× por URL)              |
| `lead_types`           | `slug` (global)                    | recomendado | —                              |
| `appointment_types`    | `slug` (global)                    | recomendado | —                              |
| `product_types`        | `slug` (global)                    | recomendado | —                              |
| `site_settings`        | (`tenant_id`, `key`)               | recomendado | —                              |
| `locations`            | (`tenant_id`, `slug`)              | recomendado | —                              |
| `product_categories`   | (`tenant_id`, `slug`)              | si hay productos | —                         |
| `products`             | (`tenant_id`, `slug`)              | opcional    | 1ª imagen + precio (vía `PricingService`) |
| `blog_posts`           | (`tenant_id`, `slug`)              | opcional    | featured_image (1× por post)   |
| `testimonials`         | (`tenant_id`, `customer_name`)     | opcional    | —                              |
| `galleries`            | (`tenant_id`, `slug`)              | opcional    | TODAS las imágenes de `items[]`|
| `collaborators`        | (`tenant_id`, `slug`)              | opcional    | photo (1× por colaborador)     |

---

## Audiencia A — Operador / Super-admin (TL;DR)

**No armes el JSON a mano.** Usa el skill `tenant-config-builder` desde
Claude Code.

Solo necesitas reunir la siguiente info **antes** de invocarlo:

| Dato                          | Obligatorio | Cómo lo consigues                    |
|-------------------------------|-------------|--------------------------------------|
| Nombre del negocio            | sí          | El cliente                           |
| Slug (kebab-case)             | sí          | Derivable del nombre o dominio       |
| URL pública del sitio         | recomendado | Para auto-scrape de portal           |
| Colores primary/accent (hex)  | opcional    | Branding del cliente; default si no  |
| Currency                      | sí          | `MXN` para México                    |
| Email del admin del tenant    | sí          | Lo elige tu equipo (no scrapeable)   |
| Nombre del admin del tenant   | sí          | Idem                                 |
| ¿Importar productos?          | sí (sí/no)  | Con `--with-products` el skill scrappea catálogo |

Invoca el skill:

```
/tenant-config-builder
o di: "scrappea pasteleriasamerica.com y prepara su JSON con productos"
```

El skill genera el archivo en `storage/app/private/tenant-imports/` y te
imprime el comando exacto:

```bash
php artisan tenant:import storage/app/private/tenant-imports/<archivo>.json \
  --admin-email=admin@cliente.test \
  --admin-name="Nombre Apellido"
```

`--admin-email` y `--admin-name` solo son necesarios si el tenant **no
existe** todavía en este entorno. Si ya existe (por ejemplo: re-import
desde staging a prod), se omiten — la config se actualiza sobre el
tenant existente.

---

## Audiencia B — Dev armando JSON manual o programáticamente

### Esqueleto mínimo

El JSON más pequeño que el importer acepta:

```json
{
    "$schema": "tenant-export/v1",
    "schema_version": 1,
    "exported_at": "2026-05-04T13:00:00-06:00",
    "exported_from": "manual",
    "options": { "include_products": false },
    "tenant": {
        "slug": "mi-cliente",
        "name": "Mi Cliente",
        "status": "active",
        "primary_color": "#111827",
        "accent_color": "#f59e0b",
        "default_currency": "MXN",
        "logo_url": null,
        "settings": null,
        "enabled_modules": ["products", "categories", "media", "users", "portal_settings"]
    },
    "lead_types": [],
    "appointment_types": [],
    "product_types": [],
    "site_settings": [],
    "locations": []
}
```

`assertSchema()` valida solo dos cosas y aborta el import si fallan:
1. `schema_version` debe ser **exactamente `1`**.
2. `tenant.slug` y `tenant.name` deben estar presentes y no vacíos.

Todo lo demás se valida implícitamente al hacer `updateOrCreate` — si
falta una FK requerida (ej. categoría que no existe), Laravel tirará la
excepción dentro de la transacción y revertirá todo.

### `tenant`

| Campo               | Tipo     | Notas                                                                 |
|---------------------|----------|-----------------------------------------------------------------------|
| `slug`              | string   | kebab-case ASCII, ≤80 chars, único. **Inmutable post-creación.**     |
| `name`              | string   | ≤200 chars                                                            |
| `status`            | string   | `active` \| `suspended` \| `cancelled`                                |
| `primary_color`     | string   | `#RRGGBB` exacto (7 chars)                                            |
| `accent_color`      | string   | `#RRGGBB` exacto                                                      |
| `default_currency`  | string   | ISO 4217: `MXN`, `USD`, `EUR`                                         |
| `logo_url`          | string\|null | URL absoluta. Importer descarga y republica en `r2_root` bajo `tenants/{slug}/branding/...`. Si ya hay logo, **skip**. |
| `settings`          | object\|null | JSON libre por tenant (feature flags etc.)                        |
| `enabled_modules`   | string[] | Slugs de `config/modules.php`. Filtrados al importar — los desconocidos se descartan silenciosamente. |

**Tenant nuevo vs existente.** El importer hace `Tenant::withTrashed()->where('slug')->first()`:
- Si existe (incluso soft-deleted), se restaura y se actualiza.
- Si no existe, requiere `admin_email` + `admin_name` en `newTenantOptions` (CLI flags o form fields). Crea el `User` admin + `TenantUser` con role `admin`. Si no se proveen, lanza `RuntimeException`.

### `lead_types` / `appointment_types` / `product_types`

Tablas **globales** (compartidas entre tenants). El importer hace:
1. `updateOrCreate` por `slug` (puede crear el tipo si es nuevo).
2. `sync()` la asignación al tenant via la pivot.

Ver `dynamic-types.md` para el shape de `attributes_schema`.

```json
{
    "slug": "general-inquiry",
    "label": "Consulta general",
    "singular_label": "consulta",
    "plural_label": "consultas",
    "description": "Consulta general del sitio.",
    "attributes_schema": []
}
```

### `site_settings`

Key-value store por tenant. Keys estándar que la app usa:

| Key                     | Group     | Public | Value shape                       |
|-------------------------|-----------|--------|-----------------------------------|
| `contact.phone`         | contact   | true   | `"+52 333 123 4567"`              |
| `contact.email`         | contact   | true   | `"hola@cliente.com"`              |
| `contact.whatsapp`      | contact   | true   | `"+523331234567"`                 |
| `social.links`          | social    | true   | `{"facebook":"...", "instagram":"..."}` |
| `business.description`  | general   | true   | string largo                      |

Solo emite las que tengan valor real. **No crees keys vacías** — ensucian
la API pública (`/api/v1/site-settings`).

### `locations`

Sucursales. Slug único por tenant.

```json
{
    "slug": "centro",
    "address": "Av. Principal 123",
    "city": "Ciudad", "state": "Estado", "country_code": "MX",
    "lat": null, "lng": null,
    "phone": null, "email": null,
    "is_primary": true,
    "status": "published",
    "sort_order": 0,
    "published_at": "2026-05-04T13:00:00-06:00",
    "translations": [
        {"lang_code": "es", "name": "Sucursal Centro", "description": "...", "hours_text": null}
    ]
}
```

Sin lat/lng confiables, déjalos `null`. El admin los completa después.

### `products` (opcional, si `options.include_products: true`)

```json
{
    "slug": "tres-leches-vainilla",
    "sku": null,
    "price": 400,
    "status": "published",
    "sort_order": 0,
    "published_at": "2026-05-04T13:00:00-06:00",
    "category_slug": "pasteles",
    "product_type_slug": "cake",
    "image_url": "https://cliente.com/img/x.webp",
    "additional_image_urls": ["https://cliente.com/img/x2.webp"],
    "attributes": {"flavor": "Vainilla", "size": "mediano"},
    "translations": [
        {"lang_code": "es", "name": "Pastel Tres Leches Vainilla", "description": "..."}
    ]
}
```

Notas críticas:
- **`price`**: el importer usa `PricingService::setCurrent()` para crear
  la fila en `product_prices` con `is_current=true`. NO escribe directo a
  `products.price` (eso es solo caché desnormalizada — escribirla aisladamente
  rompe la API pública y el admin show).
- **`category_slug` y `product_type_slug`**: se resuelven a IDs en este
  entorno. La categoría debe existir en `product_categories` del mismo
  tenant; el tipo debe existir globalmente (lo creas en `product_types[]`).
- **`image_url`**: el importer descarga **una vez** y la guarda como `MediaAsset`
  vinculado al producto. Idempotencia: si `products.image_path` ya está seteado,
  **skip** la descarga (para forzar re-descarga, borrar la imagen desde el admin antes).
- **`additional_image_urls`**: NO se descargan. Van al reporte
  `missing_assets` con `reason: manual_upload_required`. Decisión deliberada
  para evitar hacer 800 descargas (100 productos × 8 imágenes) que rompen
  timeouts y cuotas del CDN del sitio cliente.

### `blog_posts`

```json
{
    "slug": "como-hornear-pasteles",
    "status": "published",
    "published_at": "2024-10-12T00:00:00-06:00",
    "featured_image_url": "https://cliente.com/img/post1.webp",
    "translations": [
        {
            "lang_code": "es",
            "title": "Cómo hornear pasteles",
            "subtitle": "Tips para tu primer pastel",
            "body": "<p>Contenido HTML...</p>",
            "meta_title": "Cómo hornear pasteles — Cliente",
            "meta_description": "Aprende los básicos."
        }
    ]
}
```

`body` puede ser HTML o Markdown — la app lo respeta.

### `testimonials`

```json
{
    "customer_name": "Ana Pantoja",
    "customer_title": "Cliente — Google Maps",
    "rating": 5,
    "status": "draft",
    "sort_order": 0,
    "published_at": null,
    "translations": [
        {"lang_code": "es", "body": "Pasteles deliciosos y atención increíble."}
    ]
}
```

Identidad por `customer_name`. Si dos testimonios reales tienen el mismo
nombre, el segundo sobrescribe al primero — trade-off aceptado para MVP.

### `galleries`

**Atención**: política asimétrica vs productos. **Todas** las imágenes de
`items[]` se descargan. Una galería sin imágenes está rota.

Idempotencia: si la galería ya tiene N items, **skip todas** las descargas
(para forzar re-descarga, vaciar `gallery_items` desde el admin antes).

```json
{
    "slug": "principal",
    "status": "published",
    "sort_order": 0,
    "published_at": "2026-05-04T13:00:00-06:00",
    "translations": [
        {"lang_code": "es", "name": "Galería principal", "description": "..."}
    ],
    "items": [
        {"image_url": "https://cliente.com/g/1.webp", "caption": "Pastel evento", "sort_order": 0},
        {"image_url": "https://cliente.com/g/2.webp", "caption": null,            "sort_order": 1}
    ]
}
```

> **Tip operacional.** Si la galería tiene >50 imágenes y el sitio fuente
> está en shared hosting (Hostinger, etc.), espera perder algunas
> descargas a throttling (cURL 35 = "Connection reset"). El importer hace
> 1 retry con backoff de 0.8s y User-Agent realista, pero algunas se
> pierden igual. Lo perdido va al reporte `missing_assets` para subida
> manual o re-import posterior.

### `collaborators`

```json
{
    "slug": "juan-perez",
    "full_name": "Juan Pérez",
    "role_label": "Repostero senior",
    "email": "juan@cliente.com",
    "phone": null,
    "social": {"instagram": "https://instagram.com/juanperez"},
    "photo_url": "https://cliente.com/team/juan.webp",
    "status": "published",
    "sort_order": 0,
    "published_at": "2026-05-04T13:00:00-06:00",
    "translations": [
        {"lang_code": "es", "bio": "10 años de experiencia en pastelería francesa."}
    ]
}
```

---

## Audiencia C — Claude futuro / referencia arquitectónica

### Reglas de oro

1. **Slugs estables y deterministas.** Nunca incluyas timestamps, IDs auto-generados, o UUIDs en slugs — rompe idempotencia. Slugs derivan del nombre o del dominio del cliente.

2. **Schema permanece en v1.** Los campos nuevos se agregan como **opcionales**. Si ves uno faltante en un export viejo, el importer hace `?? default` y sigue. Si en el futuro se necesita un cambio breaking, bumpear a v2 y actualizar `assertSchema()` para aceptar ambas.

3. **Fuente de verdad del precio = `product_prices.is_current`**. La caché en `products.price` se mantiene sincronizada vía `PricingService::setCurrent()`. NUNCA escribas directo a `products.price` — rompe API pública y admin show. Si se introduce un nuevo path de inserción (ej. importer batch), pasa por `PricingService`.

4. **Tenant context binding**. Dentro de `import()` se hace `app()->instance('tenant', $tenant)` durante la transacción para que el trait `BelongsToTenant` auto-fillee `tenant_id` en `MediaAsset`, `Location`, etc. Hay `try/finally` que limpia el binding al salir. Si agregas modelos nuevos al import, asumir que ese binding está activo.

5. **Política de assets es asimétrica por sección.** Documentado arriba pero resumiendo:
   - logo: 1 descarga, skip si ya hay.
   - producto.image_url: 1 descarga, skip si `image_path` ya seteado.
   - producto.additional_image_urls: NO descarga, va a reporte.
   - blog.featured_image_url: 1 descarga, skip si `featured_media_id` seteado.
   - gallery.items: TODAS, skip si gallery ya tiene items.
   - collaborator.photo_url: 1 descarga, skip si `photo_media_id` seteado.

   Esta asimetría es deliberada — no la "uniformes" sin pensarla bien.

### Errores comunes y diagnóstico

| Síntoma                                           | Causa probable                                                                 | Fix                                                                 |
|---------------------------------------------------|--------------------------------------------------------------------------------|---------------------------------------------------------------------|
| `Schema del export incompatible: se esperaba versión 1` | El JSON no trae `schema_version: 1`                                       | Verificar el campo. Si fuera v2 futuro, actualizar `assertSchema`.  |
| `El tenant 'X' no existe en este entorno`         | Importando a entorno limpio sin pasar `--admin-email`/`--admin-name`           | Pasar los flags. Solo necesarios para tenant nuevo.                 |
| Producto sin precio en API pública pero sí en datatable | Se escribió a caché (`products.price`) sin pasar por `PricingService`    | Re-importar (el importer ya usa `PricingService`).                  |
| 10-20% de imágenes fallaron con "Connection reset"| Throttling del CDN fuente (Hostinger/shared)                                   | Re-importar el mismo JSON — guard skip lo ya descargado, retry lo faltante. |
| `cURL error 35` durante descarga                  | Servidor reseteó conexión (rate-limit o sin User-Agent)                        | El importer ya manda UA + 1 retry; si persiste, descarga manual.    |

### Flujo recomendado staging → prod

1. En **staging**, configurar el tenant a mano (UI super-admin) o vía import de un JSON inicial.
2. **Probar la página pública** — branding, productos, leads/citas funcionando.
3. **Exportar**: `php artisan tenant:export <slug> --with-products --output=storage/app/private/tenant-imports/<slug>.json`
4. **Mover el JSON** al servidor de prod (scp/git/upload).
5. En **prod**, ejecutar `php artisan tenant:import <path> --admin-email=... --admin-name=...`
6. **Revisar reporte de `missing_assets`** y subir manualmente las que falten.

> **Riesgo conocido.** Las URLs del JSON deben ser alcanzables desde prod
> al momento del import. Si limpias staging entre el export y el import,
> los logos/imágenes referenciadas tirarán 404. Hacer export e import en
> ventana corta (mismo día).

### Cómo extender el schema

Si vas a agregar una sección nueva (ej. `events`, `faq`, etc.):

1. Agrega `serializeXxx()` a `TenantExportService`.
2. Agrega `upsertXxx()` a `TenantImportService` — idempotente por (tenant, slug) o por business key.
3. Si la sección descarga assets, decide la política (1 vez, todas, ninguna) y documéntala arriba.
4. Inyecta la llamada dentro del `try` block de `DB::transaction` en `import()`.
5. Agrega el contador correspondiente al array `$summary`.
6. Documenta en este archivo (sección B) y en `SKILL.md`.
7. Tests: nuevo + idempotency + asset-skip si aplica.

NO bumpees `schema_version` salvo que el cambio sea breaking — el importer
trata campos faltantes como opcionales (`?? default`), por lo que agregar
secciones nuevas es back-compat.

---

## Referencias

- `app/Services/Tenant/TenantExportService.php` — qué se serializa.
- `app/Services/Tenant/TenantImportService.php` — qué se persiste y cómo.
- `app/Console/Commands/TenantExportCommand.php` y `TenantImportCommand.php`.
- `app/Http/Controllers/SuperAdmin/TenantTransferController.php` — endpoints UI.
- `.claude/skills/tenant-config-builder/SKILL.md` — instrucciones para Claude Code al armar JSONs.
- `dynamic-types.md` — shape detallado de `attributes_schema`.
