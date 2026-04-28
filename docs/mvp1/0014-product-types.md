# 0014 — Tipos de producto multi-vertical

**Status**: aceptado · **Fecha**: 2026-04-27

## Contexto

El MVP arrancó casado con pastelería (campo `ingredients` en
`product_translations`, labels "Pastel de chocolate"). El producto-cliente
(Udigital SaaS) necesita ofrecerse a verticales distintos: pastelerías,
inmobiliarias, zapaterías, materiales de construcción, etc. Cada vertical
tiene atributos propios (porciones, recámaras, talla, calibre). Mantener
columnas hardcoded por vertical no escala.

## Decisión: modelo D — híbrido columnas + JSON validado por schema

Columnas comunes en `products` (id, tenant_id, slug, sku, status, price,
sort_order, image_path, etc.) **+** columna JSON `attributes` con valores
específicos del tipo **+** schema en `product_types.attributes_schema` que
define qué atributos válidos tiene el tipo.

### Entidades

- **`product_types`** (global, gestionado por super-admin): slug, label,
  singular_label, plural_label, description, `attributes_schema` JSON, soft
  delete.
- **`tenant_product_types`** (pivot many-to-many): un tenant puede tener
  varios tipos asignados.
- **`products.product_type_id`** FK nullable + **`products.attributes`** JSON.
- **`tenants.default_currency`** char(3) — pre-fill del selector de moneda
  en el form de producto.

### Tipos de atributo soportados (MVP)

`string`, `text`, `number`, `boolean`, `date`, `select`, `multiselect`.
Lista canónica en `App\Models\ProductType::SUPPORTED_ATTRIBUTE_TYPES`.

### Schema de un atributo

```json
{
  "key": "ingredients",
  "label": "Ingredientes",
  "type": "text",
  "required": false,
  "help": "Texto libre con los ingredientes principales.",
  "group": "composición",
  "options": [{ "value": "...", "label": "..." }]
}
```

`options` solo aplica a `select` / `multiselect`. La UI captura las opciones
como textarea `value:label` por línea y se parsea a array de objetos en
`prepareForValidation`.

### Validación dinámica

`StoreProductRequest` y `UpdateProductRequest` resuelven el tipo (del request
en create, del producto en update) y construyen reglas dinámicas:

- `string` → `string|max:500`
- `text` → `string|max:5000`
- `number` → `numeric`
- `boolean` → `boolean` (form usa hidden+checkbox para enviar 0/1)
- `date` → `date`
- `select` → `Rule::in(opciones)`
- `multiselect` → `array` + cada item `Rule::in(opciones)`

### Multi-tipo desde MVP

Pivot `tenant_product_types`. Un tenant puede tener N tipos. El form de
producto:
- 0 tipos: muestra mensaje "contacta a tu super-admin".
- 1 tipo: auto-selecciona, no muestra selector.
- >1 tipos: paso intermedio (radio buttons) para elegir, luego renderiza el
  form con el tipo en hidden.

### Tipo fijo post-creación

El `product_type_id` NO se actualiza desde `update()`. Cambiar el tipo
implicaría perder los atributos del tipo anterior — preferimos prohibirlo.
Si el tenant quiere un producto con otro tipo, lo crea de cero.

### Política de borrado / desasignación

- **Borrar tipo**: bloqueado si algún tenant lo tiene asignado o si hay
  productos con ese tipo. Solo soft delete vía UI.
- **Desasignar tipo del tenant**: bloqueado si el tenant tiene productos de
  ese tipo. Validación en `TenantController::update()` antes de hacer sync.

### Currencies

- `tenants.default_currency` char(3), default `MXN`.
- Soportadas en MVP: `MXN`, `USD`, `EUR` (config: `currencies.supported`).
- El selector de moneda en el form de producto se pre-fillea con el default
  del tenant. El admin puede cambiar la moneda producto por producto.
- `ProductService::store()` ya no hardcodea MXN; usa el `currency_code` del
  request (con fallback a `currencies.default`).

### API pública

`GET /api/v1/products` y `GET /api/v1/products/{slug}` ahora devuelven:

```json
{
  "type": { "slug": "cake", "label": "Pastel" },
  "attributes": { "ingredients": "harina, huevo, leche" }
}
```

El campo legacy `ingredients` (que vivía en `product_translations`) se quitó
del JSON. El frontend React debe leer `attributes.ingredients` en su lugar.
Para tenants donde el tipo es `cake`, esto es directo. Para otros tipos,
`attributes` lleva sus propias keys.

## Migración de datos

Migraciones nuevas (todas idempotentes):

1. `000010_create_product_types_table` — tabla nueva.
2. `000011_create_tenant_product_types_table` — pivot.
3. `000012_alter_tenants_add_default_currency` — columna char(3).
4. `000013_alter_products_add_type_and_attributes` — FK + JSON.
5. `000014_seed_default_cake_type_and_backfill_products` — crea tipo `cake`,
   lo asigna a tenants existentes, backfilla `products.product_type_id`,
   mueve `product_translations.ingredients` → `products.attributes->ingredients`.
6. `000015_drop_ingredients_from_product_translations` — drop columna legacy.

## Alternativas consideradas y descartadas

- **JSON puro sin schema** — flexible pero sin validación; cada tenant
  inventa atributos distintos. Caos en data quality.
- **Tabla SQL por tipo** (DDL en runtime) — mantenimiento imposible,
  migraciones explotan, multi-tenant + multi-vertical = infierno operativo.
- **EAV puro** (Magento-style) — overkill para MVP. Joins en cada filtro.

## Lo que queda fuera del scope

- **Filtros por atributo en la API pública** (ej. "casas con +3 recámaras").
  Fase 2 — implica virtual generated columns o joins EAV.
- **Versionado de schemas**. Si super-admin agrega un atributo nuevo, los
  productos viejos lo ven como `null`. No hay rollback automático.
- **Validaciones avanzadas** (regex, min/max para number, dependencias entre
  atributos). Solo `required` + tipo de dato en MVP.
- **Atributos por categoría** dentro de un tipo. Si una pastelería quiere
  "número de velas" solo para "Pastel de cumpleaños", se modela como
  atributo opcional del tipo.
- **Cambiar tipo de producto existente**. Decisión cerrada: no.
- **Atributos tipo `image`/`relation`**. Las imágenes ya viven en media
  library separada; relaciones cruzadas son scope futuro.

## Tests

- `tests/Feature/SuperAdmin/ProductTypeManagementTest.php` — CRUD + bloqueo
  delete + parseo de options + bloqueo de desasignación con productos.
- `tests/Feature/Admin/ProductAttributesTest.php` — validación dinámica
  (required, select, multiselect), persistencia, bloqueo de tipo no asignado.
- `tests/Feature/Api/ProductTypeApiTest.php` — API devuelve `attributes` y
  `type`.
