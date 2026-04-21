# Public API Contract (Canónico)

Base path: `/api/v1`

Principios:
- Formato de respuesta estable con `data` en primer nivel
- Errores como `{ "message": "..." }` + HTTP status correcto
- Campos opcionales pueden ser `null`
- Contrato documentado en OpenAPI (`docs/openapi.yaml`)

## Endpoints canónicos

- `GET /categories`
- `GET /products`
- `GET /products/{slug}`
- `GET /promotions`
- `GET /locations`
- `GET /site-settings`
- `GET /galleries`
- `GET /galleries/{slug}`

## Garantías de contrato vigentes

### 1) Categories
- Devuelve `data[]` con: `id`, `slug`, `name`, `description`, `sort_order`
- Solo categorías publicadas

### 2) Products list
- Devuelve `data[]` + `meta` (`total`, `page`, `per_page`, `last_page`)
- Soporta filtro por `category` slug
- Incluye:
  - `featured_image` (`null` o `{url,alt}`)
  - `images` (siempre array, nunca `null`)
  - `image_path` (legacy)

### 3) Products detail
- Devuelve `data` con mismo shape de producto
- Si no existe/publicado: `404` con `{message}`

### 4) Promotions
- Solo publicadas y vigentes
- Orden: `priority DESC`, `start_at DESC`, `created_at DESC`
- Incluye media y productos relacionados

### 5) Locations
- Solo publicadas
- Incluye geodatos, contacto y orden editorial (`sort_order`)

### 6) Site settings
- Devuelve objeto estable:
  - `phone`, `email`, `whatsapp`
  - `social`
  - `visibility_flags`
- Valores faltantes retornan `null` (flags con defaults)

### 7) Galleries
- Endpoint oficial: `/galleries` y `/galleries/{slug}`
- No existe endpoint plano `/gallery`
- Items con `full_url`, `thumb_url`, `alt`, `caption`, `sort_order`, `mime_type`

## Estabilidad de contrato

- `IMPLEMENTED`: endpoints anteriores y estructura general
- `PARTIAL`: faltan reglas editoriales más estrictas en publicación para algunos módulos
- `PLANNED`: congelar contrato BE/FE por versión release

## Fuente de verdad

1. `docs/openapi.yaml` (esquema)
2. `docs/changelog-api.md` (cambios)
3. Tests en `tests/Feature/Api/Public/*` (validación ejecutable)
