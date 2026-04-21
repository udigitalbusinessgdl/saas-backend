# API v1 Changelog — Pastelerías América

Base path: `/api/v1`
Auth: none (public endpoints)

---

## [1.3.0] — 2026-04-21

### Sincronización de contrato — BE/FE docs

#### `GET /categories`
- **[DOCS]** Se documenta contrato vigente:
  `id`, `slug`, `name`, `description`, `sort_order`.
  `name` puede ser `null` si no existe traducción ES.

#### `GET /products` · `GET /products/{slug}`
- **[DOCS]** Se documenta contrato vigente con `featured_image` e `images[]`.
  `name` puede ser `null` si no existe traducción ES.
- **[STABLE]** `images` siempre es array (puede ser `[]`), nunca `null`.
  Garantía activa desde v1.2.0.
- **[STABLE]** `featured_image` es `null` o `{ url, alt }`.
  No se duplica en `images[]`.

#### `GET /site-settings`
- **[STABLE]** `visibility_flags` siempre presente y completo con las 8 llaves:
  `phone`, `email`, `whatsapp`, `facebook`, `instagram`, `tiktok`, `youtube`, `x`.
  Si no existe configuración, todas las llaves retornan `true` (visible).
  Garantía activa desde v1.2.0.

#### `GET /galleries` · `GET /galleries/{slug}`
- **[CLARIFICATION]** Endpoint oficial: `GET /galleries`.
  No existe un endpoint `GET /gallery` plano. El cliente debe usar `/galleries`.
  Items por galería siguen el contrato:
  ```json
  {
    "id": 1,
    "full_url": "https://...",
    "thumb_url": null,
    "alt": "string | null",
    "caption": "string | null",
    "sort_order": 0,
    "mime_type": "image/jpeg"
  }
  ```
  `thumb_url` siempre `null` en v1 (reservado para CDN futuro).

---

## [1.2.0] — 2026-04-17

### Módulo Galerías

#### `GET /galleries`
- **[NEW]** Lista galerías publicadas ordenadas por `sort_order`.
- Incluye `items[]` con contrato lightbox: `full_url`, `thumb_url`, `alt`, `caption`, `sort_order`, `mime_type`.

#### `GET /galleries/{slug}`
- **[NEW]** Galería individual por slug. Retorna 404 si draft, eliminada o inexistente.

#### `GET /products` · `GET /products/{slug}`
- **[NEW]** Campo `featured_image`: primera imagen del `collection='gallery'` o fallback a `image_path`.
- **[NEW]** Campo `images[]`: array ordenado por `sort_order` con `{ url, alt, sort_order, is_featured }`.
- **[NEW]** Filtro por categoría: `?category=slug`.

#### `GET /site-settings`
- **[NEW]** Campo `visibility_flags`: objeto completo de booleanos por canal de contacto/social.
- `social` retorna objeto estable con las 5 llaves aunque sean `null`.

#### `GET /locations`
- **[STABLE]** Contrato completo establecido. Campos: `id`, `slug`, `name`, `description`, `hours_text`, `address`, `city`, `state`, `country_code`, `latitude`, `longitude`, `maps_url`, `whatsapp_url`, `phone`, `phones[]`, `email`, `is_primary`, `sort_order`.

---

## [1.1.0] — 2026-04-15

### Módulo Sucursales

#### `GET /locations`
- **[NEW]** Lista sucursales publicadas ordenadas por `sort_order`.

---

## [1.0.0] — 2026-04-01

### Release inicial

- `GET /products` — lista paginada con `meta`.
- `GET /products/{slug}` — detalle por slug.
- `GET /categories` — lista publicadas.
- `GET /promotions` — lista activas (filtra por `start_at`/`end_at` y estado Published).
- `GET /site-settings` — configuración pública (phone, email, whatsapp, social).

---

## Política de versiones

| Tipo de cambio | Acción |
|---|---|
| Campo nuevo (backward-compatible) | Mismo `v1` + entrada en changelog |
| Campo eliminado o renombrado | `v2` o feature flag de transición |
| Cambio de tipo (e.g., `string` → `object`) | `v2` |
| Filtro adicional que reduce resultados | Documentar como `[BREAKING-FILTER]` en changelog; window de transición mínimo 1 sprint |

### Campos requeridos por recurso

| Recurso | Campos siempre presentes |
|---|---|
| `Category` | `id`, `slug` |
| `Product` | `id`, `slug`, `images` (array), `featured_image` (null o objeto) |
| `Promotion` | `slug`, `kind`, `priority` |
| `Location` | `id`, `slug`, `address`, `phones` (array), `is_primary`, `sort_order` |
| `SiteSettings` | `visibility_flags` (objeto completo 8 llaves), `social` (objeto completo 5 llaves) |
| `Gallery` | `id`, `slug`, `items` (array) |
| `GalleryItem` | `id`, `full_url`, `thumb_url`, `alt`, `caption`, `sort_order`, `mime_type` |

### Campos opcionales / nullable permitidos

- `Product.description`, `Product.ingredients`, `Product.image_path`, `Product.price`, `Product.category`
- `Location.name`, `Location.description`, `Location.hours_text`, `Location.city`, `Location.state`, `Location.latitude`, `Location.longitude`, `Location.maps_url`, `Location.whatsapp_url`, `Location.phone`, `Location.email`
- `SiteSettings.phone`, `SiteSettings.email`, `SiteSettings.whatsapp`, todos los campos de `social`
- `GalleryItem.thumb_url` (siempre null en v1)

---

## Decisiones pendientes

| # | Tema | Estado |
|---|---|---|
| 1 | `GET /gallery` plano (flat items) vs `GET /galleries` | Decidido: solo `/galleries`. No existe `/gallery`. |
| 2 | Galería en home: items aplanados vs bloques por galería | Pendiente decisión de producto/UX |
| 3 | `thumb_url` en GalleryItem via CDN | Pendiente integración CDN |
| 4 | Limpieza de `featured_image` duplicada en `images[]` | Aceptado temporalmente; pendiente limpieza backend |
