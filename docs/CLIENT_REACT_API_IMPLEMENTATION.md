## Objetivo

Integrar en el frontend de esta pagina los endpoints públicos del backend y conectarlos con las secciones correspondientes de la pagina:

- `GET /api/v1/categories`
- `GET /api/v1/products`
- `GET /api/v1/products/{slug}`
- `GET /api/v1/promotions`
- `GET /api/v1/locations`
- `GET /api/v1/site-settings`
- `GET /api/v1/galleries`
- `GET /api/v1/galleries/{slug}`

La integración debe cubrir:

1. Cliente HTTP centralizado
2. Tipos/interfaces de respuesta
3. Servicios por recurso
4. Hooks para consumo en UI
5. Manejo de loading/error/retry
6. Uso en páginas/componentes principales

---

## Base URL de API
Usar variable de entorno del frontend:

- `VITE_API_BASE_URL`

Ejemplo:

```env
VITE_API_BASE_URL=https://<admin-domain>/api/v1
```

En local:

```env
VITE_API_BASE_URL=http://127.0.0.1:8000/api/v1
```
---

## Contrato de Endpoints

### 1) Categories

**GET** `/categories`

Respuesta esperada:

```json
{
  "data": [
    {
      "id": 1,
      "slug": "pasteles",
      "name": "Pasteles",
      "description": "...",
      "sort_order": 0
    }
  ]
}
```

---

### 2) Products (list)

**GET** `/products?page=1&category=<slug-opcional>`

Respuesta esperada:

```json
{
  "data": [
    {
      "id": 10,
      "slug": "pastel-chocolate",
      "sku": "PA-001",
      "name": "Pastel de chocolate",
      "description": "...",
      "ingredients": "...",
      "image_path": "media/2026/04/xxx.jpg",
      "featured_image": {
        "url": "https://...",
        "alt": "Pastel de chocolate"
      },
      "images": [
        {
          "url": "https://...",
          "alt": "Vista lateral",
          "sort_order": 0,
          "is_featured": true
        }
      ],
      "category": {
        "id": 1,
        "slug": "pasteles",
        "name": "Pasteles"
      },
      "price": {
        "amount": 399,
        "currency_code": "MXN",
        "formatted": "$399.00 MXN"
      },
      "published_at": "2026-04-20T10:00:00-06:00"
    }
  ],
  "meta": {
    "total": 120,
    "page": 1,
    "per_page": 15,
    "last_page": 8
  }
}
```

---

### 3) Product detail

**GET** `/products/{slug}`

Respuesta (200):

```json
{
  "data": {
    "id": 10,
    "slug": "pastel-chocolate",
    "sku": "PA-001",
    "name": "Pastel de chocolate",
    "description": "...",
    "ingredients": "...",
    "image_path": "media/2026/04/xxx.jpg",
    "featured_image": {
      "url": "https://...",
      "alt": "Pastel de chocolate"
    },
    "images": [
      {
        "url": "https://...",
        "alt": "Vista lateral",
        "sort_order": 0,
        "is_featured": true
      }
    ],
    "category": {
      "id": 1,
      "slug": "pasteles",
      "name": "Pasteles"
    },
    "price": {
      "amount": 399,
      "currency_code": "MXN",
      "formatted": "$399.00 MXN"
    },
    "published_at": "2026-04-20T10:00:00-06:00"
  }
}
```

No encontrado (404):

```json
{ "message": "Producto no encontrado." }
```

---

### 4) Promotions

**GET** `/promotions`

Respuesta esperada:

```json
{
  "data": [
    {
      "slug": "promo-semana",
      "kind": "banner",
      "priority": 100,
      "title": "Promo de la semana",
      "subtitle": "...",
      "description": "...",
      "button_label": "Ver promo",
      "cta_url": "https://...",
      "start_at": "2026-04-20T00:00:00-06:00",
      "end_at": "2026-04-30T23:59:59-06:00",
      "published_at": "2026-04-20T09:00:00-06:00",
      "media": {
        "url": "https://...",
        "alt_text": "Banner promo",
        "mime_type": "image/jpeg"
      },
      "products": [
        { "id": 10, "slug": "pastel-chocolate", "name": "Pastel de chocolate" }
      ]
    }
  ]
}
```

---

### 5) Locations

**GET** `/locations`

Respuesta esperada:

```json
{
  "data": [
    {
      "id": 1,
      "slug": "sucursal-centro",
      "name": "Sucursal Centro",
      "description": "...",
      "hours_text": "Lun-Sab 9:00-20:00",
      "address": "Calle 123",
      "city": "CDMX",
      "state": "CDMX",
      "country_code": "MX",
      "latitude": 19.4326,
      "longitude": -99.1332,
      "maps_url": "https://maps.google.com/...",
      "whatsapp_url": "https://wa.me/52...",
      "phone": "+52...",
      "phones": ["+52...", "+52..."],
      "email": "sucursal@dominio.com",
      "is_primary": true,
      "sort_order": 0
    }
  ]
}
```

---

### 6) Site settings

**GET** `/site-settings`

Respuesta esperada:

```json
{
  "data": {
    "phone": "+52...",
    "email": "hola@dominio.com",
    "whatsapp": "https://wa.me/52...",
    "social": {
      "facebook": "https://facebook.com/...",
      "instagram": "https://instagram.com/...",
      "tiktok": "https://tiktok.com/@...",
      "youtube": "https://youtube.com/...",
      "x": "https://x.com/..."
    },
    "visibility_flags": {
      "phone": true,
      "email": true,
      "whatsapp": true,
      "facebook": true,
      "instagram": true,
      "tiktok": true,
      "youtube": true,
      "x": true
    }
  }
}
```

---

### 7) Galleries

**GET** `/galleries`

Respuesta esperada:

```json
{
  "data": [
    {
      "id": 1,
      "slug": "home",
      "name": "Galería home",
      "description": "...",
      "sort_order": 0,
      "published_at": "2026-04-20T10:00:00-06:00",
      "items": [
        {
          "id": 99,
          "full_url": "https://...",
          "thumb_url": null,
          "alt": "Pastel",
          "caption": "Texto opcional",
          "sort_order": 0,
          "mime_type": "image/jpeg"
        }
      ]
    }
  ]
}
```

**GET** `/galleries/{slug}`

Respuesta (200):

```json
{
  "data": {
    "id": 1,
    "slug": "home",
    "name": "Galería home",
    "description": "...",
    "sort_order": 0,
    "published_at": "2026-04-20T10:00:00-06:00",
    "items": []
  }
}
```

No encontrado (404):

```json
{ "message": "Galería no encontrada." }
```

---

## Instrucciones para Claude Code (React)

Implementa exactamente lo siguiente:

### 1) Estructura sugerida

Crear (o adaptar) esta estructura:

```txt
src/
  api/
    http.ts
    endpoints.ts
    types/
      category.ts
      product.ts
      promotion.ts
      location.ts
      siteSettings.ts
      gallery.ts
    services/
      categories.service.ts
      products.service.ts
      promotions.service.ts
      locations.service.ts
      siteSettings.service.ts
      galleries.service.ts
  hooks/
    useCategories.ts
    useProducts.ts
    useProductDetail.ts
    usePromotions.ts
    useLocations.ts
    useSiteSettings.ts
    useGalleries.ts
    useGalleryDetail.ts
```

### 2) Cliente HTTP centralizado

- Usar `fetch` o `axios` (preferir lo ya existente en proyecto).
- Configurar base URL desde `VITE_API_BASE_URL`.
- Header default: `Accept: application/json`.
- Normalizar errores a una forma única (`{ message, status }`).

### 3) Tipado

- Crear tipos TS para **todas** las respuestas.
- Tipar también wrappers como `ApiListResponse<T>`, `ApiItemResponse<T>` y `PaginationMeta`.

### 4) Servicios por recurso

- `getCategories()`
- `getProducts(params?: { page?: number; category?: string })`
- `getProductBySlug(slug: string)`
- `getPromotions()`
- `getLocations()`
- `getSiteSettings()`
- `getGalleries()`
- `getGalleryBySlug(slug: string)`

### 5) Hooks de consumo

Cada hook debe exponer:

- `data`
- `isLoading`
- `error`
- `refetch`

Si ya usan React Query/TanStack Query, integrar con query keys estables:

- `['categories']`
- `['products', page, category]`
- `['product', slug]`
- `['promotions']`
- `['locations']`
- `['site-settings']`
- `['galleries']`
- `['gallery', slug]`

### 6) Integración UI mínima obligatoria

- Home:
  - cargar `site-settings`
  - cargar `promotions`
  - cargar `locations` (si aplica sección)
  - cargar `galleries` (si aplica sección)
- Catálogo:
  - cargar `categories` para filtros
  - cargar `products` paginados
- Detalle producto:
  - cargar `product` por slug
- Footer/Header:
  - consumir `site-settings` (phone, email, whatsapp, social)

### 7) Manejo de `image_path`

- Si viene URL absoluta, usarla tal cual.
- Si viene path relativo (`media/...`), construir URL absoluta con base del CDN/backend según config del frontend.
- Para promociones usar preferentemente `promotion.media.url` cuando exista.
- Para producto usar prioridad:
  1. `featured_image?.url`
  2. primer elemento de `images[]`
  3. `image_path`
  4. placeholder local

### 8) Fallbacks de UI

- Si `social` viene vacío, ocultar bloque de redes.
- Si `visibility_flags.<canal>` es `false`, ocultar botón aunque exista URL.
- Si `locations` viene vacío, ocultar sección sucursales.
- Si `galleries` viene vacío, ocultar sección de galería.
- Si `products` vacíos, mostrar estado vacío amigable.

### 9) Criterios de aceptación

- No hay hardcode de datos en UI (en la data referente a los endpoints que te estoy pasando).
- Todas las secciones dependen de endpoints reales.
- Errores de API se muestran sin romper render.

---

## Ejemplo rápido de contrato de endpoints

```ts
// endpoints.ts
export const ENDPOINTS = {
  categories: '/categories',
  products: '/products',
  productBySlug: (slug: string) => `/products/${slug}`,
  promotions: '/promotions',
  locations: '/locations',
  siteSettings: '/site-settings',
  galleries: '/galleries',
  galleryBySlug: (slug: string) => `/galleries/${slug}`,
};
```

---

## Nota final para Claude Code

Antes de implementar, inspecciona el proyecto React actual y adapta nombres/rutas a su arquitectura existente (sin romper estilo ni patrones actuales). Prioriza integración limpia sobre crear una arquitectura paralela.
