# Tenant Setup — Tipos dinámicos (productos, leads, citas)

Guía para crear y mantener los tipos dinámicos del SaaS:
**`product_types`**, **`lead_types`** y **`appointment_types`**.

Los tres comparten patrón, schema (`attributes_schema`) y casi todas las
reglas — por eso se documentan juntos. Las diferencias están marcadas
explícitamente cuando aplican.

> **Por qué existen.** El SaaS sirve a múltiples giros (pastelerías,
> inmobiliarias, joyerías, etc.). Cada giro necesita campos distintos en
> sus productos / leads / citas. En vez de hardcodear columnas para todos
> los giros posibles, los **tipos dinámicos** definen un schema de
> atributos por giro y la app los renderiza/valida en runtime.

---

## Resumen

| Aspecto                       | `product_types`                       | `lead_types`                           | `appointment_types`                     |
|-------------------------------|---------------------------------------|----------------------------------------|-----------------------------------------|
| Tabla                         | `product_types`                       | `lead_types`                           | `appointment_types`                     |
| Pivot con tenants             | `tenant_product_types`                | `tenant_lead_types`                    | `tenant_appointment_types`              |
| Modelo                        | `App\Models\ProductType`              | `App\Models\LeadType`                  | `App\Models\AppointmentType`            |
| Asignación por tenant         | **N tipos** (multi-tipo)              | **1 tipo activo** (modelo B)           | **1 tipo activo** (modelo B)            |
| `attributes_schema` puede ser vacío | **NO** (mínimo 1 atributo)      | sí                                     | sí                                      |
| Keys reservadas               | —                                     | `name, email, phone, message, product_slug, attributes, website` | `name, email, phone, topic, requested_at, attributes, website` |
| Crear via UI                  | Super-admin → Tipos de producto       | Super-admin → Tipos de lead            | Super-admin → Tipos de cita             |
| Crear via JSON                | sección `product_types[]`             | sección `lead_types[]`                 | sección `appointment_types[]`           |
| Borrado                       | soft delete + bloqueo si hay productos | soft delete + bloqueo si hay leads/tenants | soft delete + bloqueo si hay citas/tenants |

---

## 1. Audiencia A — Operador / Super-admin (TL;DR)

**Antes de crear el tenant**, decide qué tipo aplica:

1. **Reusa un tipo existente** si encaja al giro. Ej.: si ya hay `cake`
   y el cliente nuevo es otra pastelería → asígnalo, no crees uno nuevo.
2. **Crea un tipo nuevo** solo si el giro requiere atributos distintos.
3. Para tenants con CRM activo (módulos `leads`, `appointments`),
   asígnale **un** `lead_type` y **un** `appointment_type`. Si no
   sabes cuál, usa los defaults `general-inquiry` y `general-consultation`.

**Cómo crear el tipo (UI)**:

```
Super-admin → Tipos de producto / lead / cita → "Nuevo tipo"
```

Llena: slug, label singular/plural, descripción, y los atributos.
Cada atributo tiene: identificador (`key`), etiqueta, tipo, requerido sí/no,
y opciones si es `select`/`multiselect`.

**Cómo crear el tipo (JSON)**: ver §3 abajo. Usar JSON solo si vas a
exportar/importar la config del tenant entre entornos.

---

## 2. Audiencia B — Dev / Diseñando un schema

### 2.1. Anatomía de un tipo

```json
{
    "slug": "cake",
    "label": "Pastel / Postre",
    "singular_label": "pastel",
    "plural_label": "pasteles",
    "description": "Producto de pastelería: pasteles, muffins, galletas y postres artesanales.",
    "attributes_schema": [ /* ver §2.2 */ ]
}
```

| Campo            | Reglas                                                                 |
|------------------|------------------------------------------------------------------------|
| `slug`           | Único global, kebab-case ASCII, `^[a-z0-9-]+$`, ≤80 chars. **Inmutable post-creación.** |
| `label`          | Texto humano, ≤120 chars. Ej.: `"Pastel / Postre"`                     |
| `singular_label` | ≤80 chars. Usado en UI: "Crear nuevo pastel"                           |
| `plural_label`   | ≤80 chars. Usado en UI: "Lista de pasteles"                            |
| `description`    | Opcional, ≤5000 chars. Texto interno para el super-admin.              |

### 2.2. `attributes_schema` — shape detallado

Es un **array de objetos**. Cada objeto define un atributo:

```json
{
    "key": "servings",
    "label": "Porciones",
    "type": "number",
    "required": false,
    "group": "info",
    "help": "Número de porciones aproximadas.",
    "options": [ /* solo para select/multiselect */ ]
}
```

| Campo       | Obligatorio | Reglas                                                                  |
|-------------|-------------|-------------------------------------------------------------------------|
| `key`       | **sí**      | `^[a-z][a-z0-9_]*$`, ≤60 chars, único dentro del tipo, NO en `RESERVED_ATTRIBUTE_KEYS` (ver §2.3). |
| `label`     | **sí**      | Texto humano, ≤120 chars                                                |
| `type`      | **sí**      | Uno de `string \| text \| number \| boolean \| date \| select \| multiselect` |
| `required`  | no          | `boolean`. Default `false`                                              |
| `group`     | no          | ≤60 chars. Agrupa atributos visualmente en el form. Ej.: `"info"`, `"dieta"` |
| `help`      | no          | ≤300 chars. Texto auxiliar bajo el campo.                               |
| `options`   | depende     | **Obligatorio** si `type` es `select` o `multiselect`. Array de `{value, label}`. |

#### Tipos soportados (definidos en `Model::SUPPORTED_ATTRIBUTE_TYPES`)

| `type`        | Cómo se renderiza                | Cómo se valida en API                   |
|---------------|----------------------------------|-----------------------------------------|
| `string`      | `<input type="text">`            | string ≤255 chars                       |
| `text`        | `<textarea>`                     | string ≤5000 chars                      |
| `number`      | `<input type="number">`          | numeric (puede ser float)               |
| `boolean`     | `<input type="checkbox">`        | boolean coerce (`true|false|1|0`)       |
| `date`        | `<input type="date">`            | ISO date `YYYY-MM-DD`                   |
| `select`      | `<select>` con options           | string, debe estar en `options[].value` |
| `multiselect` | checkboxes / multi-select        | array de strings, todos en options      |

#### Ejemplo: `select` con options

```json
{
    "key": "size",
    "label": "Tamaño",
    "type": "select",
    "required": false,
    "group": "info",
    "options": [
        {"value": "individual", "label": "Individual"},
        {"value": "pequeño",    "label": "Pequeño"},
        {"value": "mediano",    "label": "Mediano"},
        {"value": "grande",     "label": "Grande"}
    ]
}
```

> **Convenio.** El `value` se guarda en `attributes` del producto/lead/cita.
> El `label` solo es para UI/displayed. Si renombras un `label` no rompes
> data; si renombras un `value`, sí (queda data huérfana). Cambiar values
> requiere migración de data.

### 2.3. Keys reservadas (solo `lead_types` y `appointment_types`)

Hay claves que **NO** puedes usar como `key` de un atributo, porque
colisionan con los campos comunes del endpoint público:

**LeadType**: `name, email, phone, message, product_slug, attributes, website`

**AppointmentType**: `name, email, phone, topic, requested_at, attributes, website`

(`website` es el honeypot anti-spam, NO un campo legítimo).

`ProductType` no tiene reservadas porque sus campos comunes (`slug`, `sku`,
`price`, etc.) viven como columnas dedicadas en `products`, no en `attributes`.

### 2.4. Diseño de un buen schema — heurísticas

1. **Mantenlo corto.** ≤12 atributos por tipo. Si necesitas más, probablemente son **dos** tipos distintos.
2. **Agrupa con `group`.** El UI agrupa visualmente. Grupos comunes:
   - `identidad` (ref/sku externos), `info` (descriptivos), `tamaño`,
     `ubicación`, `dieta`, `operación`, `características`.
3. **`required: true` con cuidado.** Hace bloqueante el guardado y la API
   pública para leads. Solo márcalo si el dato es realmente imprescindible.
4. **Naming**:
   - `key` en `snake_case`, sin acentos, ASCII.
   - `label` en español natural con acentos: `"Vegano"`, `"Año de construcción"`.
5. **Atributos vs columnas**: si TODOS los giros del SaaS necesitarían ese
   campo (ej. `published_at`), agrégalo como **columna** vía migración. Si
   es específico al giro (ej. `bedrooms` para inmobiliaria), va en `attributes`.

### 2.5. Ejemplos por giro

#### Pastelería (`cake`)

```json
{
    "slug": "cake",
    "label": "Pastel / Postre",
    "singular_label": "pastel",
    "plural_label": "pasteles",
    "attributes_schema": [
        {"key": "servings",   "label": "Porciones",        "type": "number",  "group": "info"},
        {"key": "flavor",     "label": "Sabor",            "type": "string",  "group": "info"},
        {"key": "size",       "label": "Tamaño",           "type": "select",  "group": "info",
         "options": [
            {"value": "individual", "label": "Individual"},
            {"value": "mediano",    "label": "Mediano"},
            {"value": "grande",     "label": "Grande"}
         ]},
        {"key": "vegan",       "label": "Vegano",          "type": "boolean", "group": "dieta"},
        {"key": "gluten_free", "label": "Sin gluten",      "type": "boolean", "group": "dieta"},
        {"key": "lead_time_h", "label": "Anticipación (h)","type": "number",  "group": "operación"}
    ]
}
```

#### Inmobiliaria (`house-mx`)

```json
{
    "slug": "house-mx",
    "label": "Casa / Inmueble (MX)",
    "singular_label": "inmueble",
    "plural_label": "inmuebles",
    "attributes_schema": [
        {"key": "ref",            "label": "Referencia MLS",      "type": "string",  "required": true, "group": "identidad"},
        {"key": "property_type",  "label": "Tipo de propiedad",   "type": "string",  "group": "identidad"},
        {"key": "bedrooms",       "label": "Recámaras",           "type": "number",  "group": "tamaño"},
        {"key": "bathrooms",      "label": "Baños",               "type": "number",  "group": "tamaño"},
        {"key": "lot_size_sqft",  "label": "Terreno (sqft/m²)",   "type": "number",  "group": "tamaño"},
        {"key": "city",           "label": "Ciudad",              "type": "string",  "group": "ubicación"},
        {"key": "lat",            "label": "Latitud",             "type": "number",  "group": "ubicación"},
        {"key": "lng",            "label": "Longitud",            "type": "number",  "group": "ubicación"},
        {"key": "pool",           "label": "Alberca",             "type": "boolean", "group": "características"},
        {"key": "gated",          "label": "Coto cerrado",        "type": "boolean", "group": "características"}
    ]
}
```

#### Lead "consulta general" (sin atributos extra)

```json
{
    "slug": "general-inquiry",
    "label": "Consulta general",
    "singular_label": "consulta",
    "plural_label": "consultas",
    "description": "Consulta o lead general del sitio.",
    "attributes_schema": []
}
```

Es válido. El lead solo tendrá los campos comunes (`name`, `email`,
`phone`, `message`).

#### Lead inmobiliario con atributos custom

```json
{
    "slug": "real-estate-lead",
    "label": "Lead inmobiliario",
    "singular_label": "lead",
    "plural_label": "leads",
    "attributes_schema": [
        {"key": "presupuesto",     "label": "Presupuesto (MXN)", "type": "number"},
        {"key": "zona_interes",    "label": "Zona de interés",   "type": "string"},
        {"key": "tipo_propiedad",  "label": "Tipo",              "type": "select",
         "options": [
            {"value": "casa",     "label": "Casa"},
            {"value": "depto",    "label": "Departamento"},
            {"value": "terreno",  "label": "Terreno"}
         ]},
        {"key": "compra_o_renta",  "label": "Operación",         "type": "select",
         "options": [
            {"value": "compra", "label": "Compra"},
            {"value": "renta",  "label": "Renta"}
         ]}
    ]
}
```

---

## 3. Cómo crear un tipo

### 3.1. Vía UI (super-admin)

```
Login como super-admin → menú lateral → Tipos de producto / lead / cita
→ "Nuevo tipo"
```

El form tiene un repeater de atributos. Para cada uno se llena: identificador
(`key`), etiqueta, tipo, requerido sí/no, ayuda y grupo. Para `select` /
`multiselect` se abre un textarea con formato:

```
value:Etiqueta visible
otro_value:Otra etiqueta
```

Una línea por opción, separadas por `:`. Si pones solo `value` (sin `:`),
el value se usa también como label.

`prepareForValidation()` en `StoreProductTypeRequest` parsea ese texto al
array `options[]` que la BD espera.

### 3.2. Vía JSON (export/import de tenant)

Dentro del JSON del tenant export:

```json
{
    "product_types": [
        { "slug": "cake", "label": "...", "attributes_schema": [...] }
    ],
    "lead_types": [
        { "slug": "general-inquiry", "label": "...", "attributes_schema": [] }
    ],
    "appointment_types": [
        { "slug": "general-consultation", "label": "...", "attributes_schema": [] }
    ]
}
```

El importer (`TenantImportService`):
1. Hace `updateOrCreate` por `slug` en la tabla global del tipo.
2. Hace `sync()` de la asignación al tenant via la pivot.

Idempotencia: re-importar el mismo JSON actualiza el schema del tipo y
re-confirma la asignación. **Atención**: si modificas `attributes_schema`
de un tipo existente y lo importas, los productos/leads/citas existentes
con `attributes` que ya no estén en el schema **no se borran**, pero
quedarán huérfanos (la UI no los renderiza, pero siguen en la BD).

### 3.3. Asignación al tenant

Independiente de cómo creaste el tipo, **debe asignarse al tenant** para
que aparezca en su admin:

- **UI**: Super-admin → Tenants → Editar → sección "Tipos de producto/lead/cita".
- **JSON**: implícito al incluir el tipo en el array correspondiente del export del tenant. El importer hace `sync()`.
- **Programático**: `$tenant->productTypes()->syncWithoutDetaching([$typeId])`.

> **Constraint del modelo B (lead/appointment).** Aunque la pivot
> soporta N:N, la regla de negocio MVP dicta **1 tipo activo por
> tenant**. El UI super-admin lo enforce vía `select` simple. Si vía
> JSON le pasas múltiples lead_types al mismo tenant, el `sync()` los
> guardará — pero la app solo respetará el primero (`activeLeadType()`
> hace `->first()`). Apégate a 1.

---

## 4. Borrar un tipo

### 4.1. Reglas

- **Soft delete + bloqueo**.
- **`product_types`**: bloqueado si algún tenant tiene productos de ese
  tipo. Borrar primero los productos (o reasignar) antes de eliminar el tipo.
- **`lead_types`** / **`appointment_types`**: bloqueado si algún tenant lo
  tiene asignado vía pivot, o si hay leads/citas creados con ese tipo.

El `destroy` action en los controllers super-admin valida estas
condiciones y devuelve un mensaje claro de qué bloquea el borrado.

### 4.2. Reusar slug de tipo borrado

`SoftDeletes` no libera el `slug` (sigue ocupado por la fila trashed).
Si necesitas reusar el slug, restaura el tipo (`restore()`) en lugar de
crear uno nuevo, o cambia el slug viejo antes de crear el nuevo.

---

## 5. Audiencia C — Claude futuro / referencia arquitectónica

### 5.1. Cómo se valida `attributes` al crear un producto/lead/cita

La validación es **dinámica**: lee `attributes_schema` del tipo asignado
y construye reglas en runtime. Vive en:
- `StoreProductRequest` / `UpdateProductRequest` para productos.
- `StoreLeadRequest` para POST público de leads.
- `StoreAppointmentRequest` para POST público de citas.

Cada request hace algo así:

```php
$schema = $type->attributes_schema ?? [];
$rules['attributes'] = ['nullable', 'array'];

foreach ($schema as $def) {
    $key = "attributes.{$def['key']}";
    $rules[$key] = $this->buildRulesFromDef($def);
}
```

El `buildRulesFromDef` mapea `type` a reglas Laravel:
- `string` → `['nullable', 'string', 'max:255']`
- `text` → `['nullable', 'string', 'max:5000']`
- `number` → `['nullable', 'numeric']`
- `boolean` → `['nullable', 'boolean']`
- `date` → `['nullable', 'date']`
- `select` → `['nullable', 'string', Rule::in(array_column($def['options'], 'value'))]`
- `multiselect` → `['nullable', 'array']` + el child rule también con `Rule::in`

Si `required: true`, se cambia `nullable` → `required`.

### 5.2. Cómo se renderiza `attributes` en frontend

El frontend público (Astro) consulta `GET /api/v1/site-settings` que
incluye los `attributes_schema` del tenant activo. NO hardcodea campos —
itera sobre `lead_type.attributes_schema` y renderiza inputs en runtime.

Ver `docs/integrations/public-leads-and-appointments.md` §2 para el contrato.

### 5.3. Trade-off del modelo B y migración futura

Documentado en memoria del proyecto:
- **Modelo B (actual MVP)**: 1 tipo activo por tenant para `leads`/`appointments`.
  Pivot N:N por compatibilidad futura, pero app solo lee `->first()`.
- **Modelo A (futuro)**: múltiples tipos por tenant. Requiere selector
  en el form público y agrupar leads/citas por tipo en el admin.

Para migrar de B → A: cambiar `activeLeadType()` para devolver collection,
extender selector en form público, agrupar UI admin por tipo. La data ya
soporta multi-tipo (la pivot existe), no requiere migración de schema.

### 5.4. Errores comunes y diagnóstico

| Síntoma                                                | Causa probable                                                          | Fix                                                                  |
|--------------------------------------------------------|-------------------------------------------------------------------------|----------------------------------------------------------------------|
| `attributes.X must be...` al crear producto/lead       | El schema cambió y el data viejo no encaja                               | Reasignar el data al admin para corregir, o sacar el atributo del schema. |
| `Ese identificador está reservado por el sistema`      | Usaste una key reservada (ej. `email` en un lead_type)                   | Cambiar la key. Ver §2.3.                                            |
| Tipo no aparece en el admin del tenant                 | No está asignado al tenant via pivot                                     | Super-admin → Tenants → Editar → asignar el tipo.                    |
| `select` no muestra ninguna opción                     | `options[]` vacío o mal formado                                          | Verificar que `options` es array de `{value, label}`.                |
| API pública devuelve `attributes_schema: []` para un tenant | El tenant no tiene `lead_type` / `appointment_type` asignado           | Asignarle el tipo. Ver §3.3.                                         |
| No se puede borrar un tipo (`Tienes productos con ese tipo`) | Hay productos vinculados aún                                          | Reasignar/eliminar productos, luego borrar el tipo.                  |

### 5.5. Cómo extender — agregar un nuevo `type` soportado

Si se necesita un tipo nuevo (ej. `email`, `phone`, `url`):

1. Agregar a `SUPPORTED_ATTRIBUTE_TYPES` en `ProductType`, `LeadType`, `AppointmentType` (los tres deben estar sincronizados).
2. Mapear las reglas Laravel en `buildRulesFromDef()` de los Form Requests dinámicos.
3. Renderizar el input correspondiente en los Blade del admin y en el Astro público.
4. Documentar en §2.2 de este archivo.

NO bumpear schema_version — agregar un type es back-compat (los tipos
viejos no usan el nuevo type, las queries no rompen).

---

## Referencias

- `app/Models/ProductType.php` — modelo y constantes.
- `app/Models/LeadType.php` — modelo y `RESERVED_ATTRIBUTE_KEYS`.
- `app/Models/AppointmentType.php` — modelo y `RESERVED_ATTRIBUTE_KEYS`.
- `app/Http/Requests/SuperAdmin/Store{Product,Lead,Appointment}TypeRequest.php` — validación al crear.
- `app/Http/Requests/Concerns/PreparesAttributesSchema.php` — trait de limpieza compartido.
- `app/Http/Controllers/SuperAdmin/{Product,Lead,Appointment}TypeController.php` — CRUD super-admin.
- `database/migrations/*_create_{product,lead,appointment}_types_table.php` — schema de las 3 tablas.
- `database/seeders/ProductTypeSeeder.php` — tipos seed iniciales.
- `import-json.md` — cómo viajan los tipos en el JSON de export/import del tenant.
- `docs/integrations/public-leads-and-appointments.md` — cómo el frontend público consume `attributes_schema`.
