---
name: tenant-config-builder
description: Genera un JSON `tenant-export/v1` listo para `php artisan tenant:import` a partir de información estructurada del cliente y/o de scraping a su sitio web público. NO ejecuta el import — solo escribe el JSON al disco. Úsalo cuando el usuario pida "crear/configurar un nuevo tenant", "scrappear un sitio para preparar tenant", "generar el JSON de import de cliente X", o pase un dominio + datos de un negocio para alta.
allowed-tools: WebFetch, Read, Write, Bash, Grep
---

# Tenant Config Builder

Construye un JSON de export del tenant (schema `tenant-export/v1`) para ser importado vía `php artisan tenant:import`. Este skill **solo genera el archivo** — el import lo ejecuta el humano de forma explícita.

## Cuándo se invoca

El usuario te dice algo como:
- "Configura un nuevo tenant para X"
- "Scrappea pasteleriasamerica.com y prepara su JSON"
- "Genera el JSON de import para este cliente: nombre, dominio, ..."
- "Prepara la configuración del tenant Y, sin productos"

Si solo te pasa un dominio y datos sueltos, infiere el resto. Si la información es ambigua (ej. faltan colores, no hay slug claro), **pregunta antes de inventar**.

## Inputs que el skill espera

Mínimos:
- **Nombre del negocio** (string, obligatorio).
- **Slug** (kebab-case sin acentos; si no se da, derivarlo del nombre y confirmar).

Opcionales:
- **URL pública** del sitio del cliente — para scraping.
- **Modo productos**: `--with-products` (default: NO incluir productos).
- **Tipo de producto sugerido** (slug) — si el usuario lo conoce.
- **Datos manuales adicionales**: colores hex, email de contacto, horarios, etc.

## Output

UN archivo JSON en disco:

```
storage/app/private/tenant-imports/<slug>-<YYYYMMDD-HHMMSS>.json
```

Y un mensaje al usuario con:
1. Path absoluto del archivo generado.
2. Comando exacto para importarlo: `php artisan tenant:import <path>`.
3. **Confidence report**: qué campos vienen del scraping vs defaults vs preguntados al usuario.
4. **Manual TODO list**: qué tendrá que ajustar el usuario después del import (ej. subir logo manual, configurar colores, definir horarios).

NUNCA ejecutes `tenant:import` desde este skill. El usuario lo corre cuando esté listo.

## Schema del JSON v1 (referencia normativa)

Sigue exactamente el shape que produce `app/Services/Tenant/TenantExportService.php` (lo puedes leer si necesitas confirmar el formato actual). Estructura:

```json
{
  "$schema": "tenant-export/v1",
  "schema_version": 1,
  "exported_at": "<ISO-8601>",
  "exported_from": "skill:tenant-config-builder",
  "options": { "include_products": false },
  "tenant": {
    "slug": "...",
    "name": "...",
    "status": "active",
    "primary_color": "#RRGGBB",
    "accent_color": "#RRGGBB",
    "default_currency": "MXN",
    "logo_url": null,
    "settings": null,
    "enabled_modules": [...]
  },
  "lead_types": [ { "slug", "label", "singular_label", "plural_label", "description", "attributes_schema": [] } ],
  "appointment_types": [ ... ],
  "product_types": [ { "slug", "label", "singular_label", "plural_label", "description", "attributes_schema": [...] } ],
  "site_settings": [ { "key", "group", "value", "is_public", "description" } ],
  "locations": [ { "slug", "address", "city", "state", "country_code", "lat", "lng", "phone", "email", "is_primary", "status", "sort_order", "published_at", "translations": [{"lang_code":"es","name","description","hours_text"}] } ],
  "product_categories": [ ... ],   // solo si include_products
  "products": [ ... ],             // solo si include_products

  // Secciones de contenido portal (todas opcionales — si no se scrappean,
  // omitirlas o dejarlas como []).
  "blog_posts":    [ { "slug", "status", "published_at", "featured_image_url", "translations":[{"lang_code","title","subtitle","body","meta_title","meta_description"}] } ],
  "testimonials":  [ { "customer_name", "customer_title", "rating", "status", "sort_order", "published_at", "translations":[{"lang_code","body"}] } ],
  "galleries":     [ { "slug", "status", "sort_order", "published_at", "translations":[{"lang_code","name","description"}], "items":[{"image_url","caption","sort_order"}] } ],
  "collaborators": [ { "slug", "full_name", "role_label", "email", "phone", "social", "photo_url", "status", "sort_order", "published_at", "translations":[{"lang_code","bio"}] } ]
}
```

**No agregues campos que no existan en el schema** — el importer los ignora silenciosamente y eso esconde bugs.

## Procedimiento (sigue este orden estricto)

### 1. Recolección y confirmación

a. Si el usuario pasa un dominio: **fetch a la home con WebFetch**. Pídele al modelo del WebFetch que extraiga: title, meta, OG tags, JSON-LD, logo URL, redes sociales, sucursales/direcciones, categorías de productos visibles, descripción del negocio.

b. Si hay sub-rutas obvias (ej. `/sucursales`, `/contacto`, `/menu`), fetch adicionales **solo si valen la pena** — no más de 2-3 fetches totales por defecto.

c. **Reporta al usuario qué encontraste y qué falta.** Pregunta solo lo que no puedas inferir razonablemente. Ejemplos:
   - Si no hay colores en el HTML: pregunta primary/accent o usa defaults `#111827`/`#f59e0b` (avisando).
   - Si no hay email: déjalo vacío.
   - Si no hay slug obvio: deriva del dominio (`pasteleriasamerica.com` → `pasteleria-america`) y confirma.
   - Si hay ambigüedad en el tipo de producto, pregunta.

### 2. Construcción del JSON

a. **`tenant`**:
   - `slug`: kebab-case, ASCII puro, ≤ 80 chars.
   - `status`: `active`.
   - `primary_color` / `accent_color`: hex `#RRGGBB` (7 chars con #). Si no se sabe → defaults documentados.
   - `default_currency`: `MXN` para clientes en México (default), o lo que diga el usuario.
   - `logo_url`: si hay URL pública absoluta, ponla. Si es relativa (ej. `/logo.png`), construir absoluta con el dominio. Si no hay, `null`.
   - `enabled_modules`: deriva del giro del negocio. Mira `config/modules.php` para slugs válidos. Recomendaciones por giro:
     - **Pastelería/restaurante/retail físico**: `products`, `categories`, `locations`, `media`, `users`, `portal_settings`, `galleries`, `blog_posts`, `testimonials`, `collaborators`, `leads`, `appointments`. Si vende online: + `orders`, `promotions`, `integrations`.
     - **Inmobiliaria/servicios**: `products`, `categories`, `locations`, `media`, `users`, `leads`, `appointments`, `portal_settings`, `galleries`, `blog_posts`, `testimonials`, `collaborators`, `integrations`. Sin `orders` ni `promotions`.
   - `settings`: `null` (los settings concretos van en `site_settings`).

b. **`product_types`**: 1 tipo razonable para el giro. Para pastelería usa este shape (puedes copiarlo casi tal cual):

```json
{
  "slug": "cake",
  "label": "Pastel / Postre",
  "singular_label": "pastel",
  "plural_label": "pasteles",
  "description": "Producto de pastelería: pasteles, muffins, galletas, postres.",
  "attributes_schema": [
    {"key": "servings",   "label": "Porciones",      "type": "number",  "required": false, "group": "info"},
    {"key": "flavor",     "label": "Sabor",          "type": "string",  "required": false, "group": "info"},
    {"key": "size",       "label": "Tamaño",         "type": "select",  "required": false, "group": "info",
     "options": [
        {"value": "individual", "label": "Individual"},
        {"value": "pequeño",    "label": "Pequeño"},
        {"value": "mediano",    "label": "Mediano"},
        {"value": "grande",     "label": "Grande"}
     ]},
    {"key": "vegan",      "label": "Vegano",         "type": "boolean", "required": false, "group": "dieta"},
    {"key": "gluten_free","label": "Sin gluten",     "type": "boolean", "required": false, "group": "dieta"},
    {"key": "lead_time_h","label": "Anticipación (h)","type": "number","required": false, "group": "operación"}
  ]
}
```

Para otros giros (inmobiliaria, restaurante, joyería, etc.), inventa atributos razonables siguiendo el mismo patrón. Mantén `attributes_schema` corto (≤ 12 atributos), agrupado, y con tipos válidos: `string|text|number|boolean|date|select|multiselect`.

c. **`lead_types`** y **`appointment_types`**: 1 cada uno para empezar. Schema vacío `[]` es válido — los campos comunes (name, email, phone, message/topic) son suficientes. Solo agrega `attributes_schema` si el negocio tiene un campo específico claro (ej. inmobiliaria → `presupuesto`, `zona_interes`).

Default para cualquier giro de retail/servicios:
```json
{ "slug": "general-inquiry",       "label": "Consulta general",  "singular_label": "consulta",  "plural_label": "consultas",  "description": "Consulta o lead general del sitio.",  "attributes_schema": [] }
```
```json
{ "slug": "general-consultation",  "label": "Cita general",      "singular_label": "cita",      "plural_label": "citas",      "description": "Cita general (degustación, asesoría, visita).", "attributes_schema": [] }
```

d. **`site_settings`**: por cada dato de contacto/red disponible, una entrada. Keys estándar usados por la app:
   - `contact.phone`, `contact.email`, `contact.whatsapp` (group: `contact`, `is_public: true`).
   - `social.links` (group: `social`, `is_public: true`, value: objeto `{"facebook": "...", "instagram": "...", "tiktok": "...", "youtube": "..."}`).
   - `business.description` (group: `general`, `is_public: true`) — descripción del negocio si la tienes.

   Solo emite las que tengan valor real. NO crees claves vacías.

e. **`locations`**: una por sucursal detectada.
   - `slug`: kebab-case del nombre de sucursal (ej. `chapala-centro`, `ajijic`, `cafeteria-chapala`). Único por tenant.
   - `address`: texto completo de la dirección.
   - `city`, `state`: extráelos del texto de dirección si puedes (regex/heurística simple). `country_code: "MX"` por defecto en México.
   - `phone`: si hay un teléfono específico de la sucursal úsalo, si no, déjalo `null` y pon el general en `site_settings.contact.phone`.
   - `is_primary`: marca `true` la primera/principal.
   - `status`: `published`.
   - `published_at`: timestamp ISO del momento de generación.
   - `translations`: array con un objeto `{"lang_code":"es","name":"<nombre amigable>","description":null,"hours_text":null}`. Si extrajiste horarios, ponlos.
   - `lat`/`lng`: `null` salvo que tengas datos confiables; el admin los completa después.

f. **`products` y `product_categories`** (solo si `--with-products`):
   - 1 categoría por menú/sección visible (ej. `pasteles`, `muffins`, `galletas`, `postres`). Cada una con su `translations[0]`.
   - Productos: lo que extrajiste de las páginas de catálogo. **Sin imágenes** (todas las URLs de imagen → null y reportarlo).
   - `image_url`: `null`.
   - `additional_image_urls`: `[]`.
   - `category_slug`: el slug de la categoría a la que pertenece.
   - `product_type_slug`: el slug del tipo creado en (b).
   - `attributes`: solo si el sitio expone atributos extraíbles (ej. precio + sabor). Mejor poco que inventado.
   - `translations[0]`: `{"lang_code":"es","name":"...","description":"..."}`.

g. **`blog_posts`** (si el sitio tiene `/blog` o equivalente):
   - 1 fetch a `/blog` para listar posts. Si hay >5, fetch a la página de cada uno solo si necesitas el body completo; si no, deja `body` corto/null.
   - `slug`: kebab-case del título o del path observado en el sitio.
   - `featured_image_url`: URL absoluta. El importer la descarga 1 vez.
   - `translations[0]`: `{"lang_code":"es","title","subtitle","body","meta_title","meta_description"}`. Body puede ser HTML.
   - `status`: `published`.
   - `published_at`: fecha del post (ISO-8601). Si solo tienes el formato "Oct 12, 2024", convierte.

h. **`testimonials`** (si el sitio tiene `/testimonios`, `/reseñas` o sección dedicada):
   - `customer_name` (PK lógica), `customer_title` opcional ("Novia 2024"), `rating` 1-5, `status` `published`.
   - `translations[0]`: `{"lang_code":"es","body":"<texto del testimonio>"}`.
   - **Importante**: si el sitio NO los expone, no inventes. Deja `[]` y reportalo.

i. **`galleries`** (si el sitio tiene `/galeria`):
   - **Una sola gallery** con todos los items, salvo que veas agrupaciones explícitas (álbumes con título). Slug típico: `principal` o `eventos`.
   - `items`: cada uno con `image_url` absoluta, `caption` opcional, `sort_order`.
   - **El importer descarga TODAS las imágenes** de la gallery (a diferencia de productos). Avisa al usuario cuántas son. Si son >100, advierte que el import tomará varios minutos.

j. **`collaborators`** (si el sitio tiene `/equipo`, `/nosotros`, `/staff`):
   - `slug`, `full_name`, `role_label`. Email/phone opcionales.
   - `social`: objeto con keys `facebook|instagram|linkedin|twitter|tiktok|youtube`. Solo las que tengan URL real.
   - `photo_url`: si hay foto del colaborador, ponla. Se descarga 1 vez.
   - `translations[0]`: `{"lang_code":"es","bio":"<bio breve>"}`.

### 3. Validación pre-escritura

Antes de escribir el archivo, verifica:
- `schema_version === 1`.
- `tenant.slug` no vacío, kebab-case, sin acentos ni espacios.
- `tenant.primary_color` y `accent_color` matchean `^#[0-9a-fA-F]{6}$`.
- Cada `lead_types/appointment_types/product_types` tiene `slug`, `label`, `singular_label`, `plural_label`.
- `enabled_modules` solo contiene slugs válidos (puedes leer `config/modules.php` con Read si quieres ser estricto).
- Cada `location.translations[0].name` no está vacío.
- Cada `product.translations[0].name` no está vacío (si hay productos).

Si alguna validación falla, **arregla y re-valida**. No escribas un JSON inválido.

### 4. Escritura

```
storage/app/private/tenant-imports/<slug>-<YYYYMMDD-HHMMSS>.json
```

Crea el directorio si no existe. JSON pretty-printed, UTF-8 sin BOM, sin escape de slashes/unicode.

### 5. Reporte final al usuario

Imprime un mensaje breve con:

```
✓ JSON generado: <path absoluto>

Comando para importar:
  php artisan tenant:import <path> [--admin-email=... --admin-name=...]

Confianza por sección:
  - tenant.name           [scraping/usuario]
  - tenant.slug           [derivado/usuario]
  - tenant.primary_color  [usuario/default <hex>]
  - tenant.accent_color   [usuario/default <hex>]
  - tenant.logo_url       [scraping/null]
  - locations             [scraping: N sucursales]
  - site_settings         [scraping: phone=..., whatsapp=..., social=...]
  - product_types         [plantilla del giro]
  - lead_types            [default 'general-inquiry']
  - appointment_types     [default 'general-consultation']
  - products              [omitidos | scrapeados: N]

Pendientes manuales después del import:
  - <lista clara de cosas que el usuario debe completar/ajustar>
```

Luego **detente**. NO ejecutes el import.

## Reglas de oro

1. **Idempotencia**: el JSON debe ser re-importable sin duplicar. Como el importer hace `updateOrCreate` por slug, asegúrate de que TODOS los slugs sean estables y deterministas (no uses timestamps en slugs).

2. **No inventes datos**. Si no sabes el email, no pongas un placeholder; déjalo fuera. Es mejor que el admin lo agregue después que cargar basura.

3. **Pregunta antes de defaults silenciosos**. Si vas a usar el color default, **dilo en el reporte final** (`[default #111827]`).

4. **Respeta el schema actual**. Si tienes duda, lee `app/Services/Tenant/TenantExportService.php` para confirmar el shape exacto que produce el sistema. Cualquier campo extra es ignorado por el importer pero ensucia el JSON.

5. **Productos: poco y bueno**. Con `--with-products` no intentes capturar todo el catálogo: 1-3 productos por categoría es ejemplo suficiente para validar el flujo. El catálogo completo lo carga el cliente desde el admin.

6. **Si el sitio está protegido (Cloudflare, captcha, login)** o es SPA con JS-render que devuelve HTML vacío, repórtalo y pide al usuario los datos manualmente. No inventes contenido.

7. **No mezcles concerns**: este skill genera JSON. Punto. No edita BD, no llama al import, no hace deploy. Si el usuario te pide eso, dile que es paso separado.
