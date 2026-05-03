# Integración pública — Detalle de producto

Guía completa para implementar la **página de detalle de un producto** en el
repo del sitio público (React). Documenta contrato exacto, manejo de errores,
edge cases y patrones recomendados.

> Diseñado para ser **autocontenido**: un agente o desarrollador debería poder
> implementar la página leyendo solo este documento, sin abrir el backend.

---

## TL;DR

```http
GET /api/v1/products/{slug}
X-Tenant-Slug: <slug-del-tenant>
Accept: application/json
```

Responde un objeto JSON con `data` que incluye nombre, descripción, galería
de imágenes, categoría, **tipo de producto + atributos dinámicos**, precio
con moneda, y metadata de publicación. Detalle más abajo.

---

## 1. Request

### URL

```
GET {API_BASE}/api/v1/products/{slug}
```

- **`{slug}`** — identificador del producto, no el ID numérico. Es URL-safe
  (kebab-case). Ejemplos: `pastel-tres-leches`, `casa-modelo-pinos`,
  `san-cristobal-reserva-del-lago-11902`.

### Headers

| Header | Requerido | Valor |
|---|---|---|
| `X-Tenant-Slug` | **Sí** | Slug del tenant (ej. `hernandez-hernandez`). El frontend lo tiene configurado al build (`VITE_TENANT_SLUG`). |
| `Accept` | Recomendado | `application/json` |

### Sin body — es un GET.

### Throttle

`60 requests/min/IP`. Compartido con el resto de `/api/v1/*`. No debería ser
problema en navegación normal.

---

## 2. Response 200 — éxito

### Ejemplo completo

```json
{
  "data": {
    "id": 42,
    "slug": "san-cristobal-reserva-del-lago-11902",
    "sku": "CAR11902",
    "name": "San Cristóbal Reserva del Lago",
    "description": "Casa residencial de 3 recámaras, 4 baños...",
    "image_path": "https://cdn.example.com/properties/11902/medium/cover.jpg",
    "featured_image": {
      "url": "https://cdn.example.com/properties/11902/medium/cover.jpg",
      "alt": "San Cristóbal Reserva del Lago"
    },
    "images": [
      { "url": "https://...", "alt": "Fachada",   "sort_order": 0, "is_featured": true },
      { "url": "https://...", "alt": "Cocina",    "sort_order": 1, "is_featured": false },
      { "url": "https://...", "alt": "Recámara 1","sort_order": 2, "is_featured": false }
    ],
    "category": {
      "id": 1,
      "slug": "residencial",
      "name": "Residencial"
    },
    "type": {
      "slug": "house-mx",
      "label": "Casa / Inmueble (MX)"
    },
    "attributes": {
      "ref": "CAR11902",
      "property_type": "Residential",
      "bedrooms": 3,
      "bathrooms": 4,
      "area_built_sqft": 0,
      "lot_size_sqft": 22566,
      "floors": 2,
      "parking": 30,
      "address": "RAMON CORONA ORIENTE ESQUINA ALLENDE",
      "city": "Chapala",
      "state": "Jalisco",
      "region": "San Cristobal Zapotitlan",
      "lat": 20.22511,
      "lng": -103.36729,
      "pool": false,
      "furnished": false,
      "gated": true,
      "with_view": "Lake and Mountain",
      "built_year": "2022",
      "subdivision": "",
      "original_currency": "MXN"
    },
    "price": {
      "amount": 106060200.0,
      "currency_code": "MXN",
      "formatted": "$106,060,200.00 MXN"
    },
    "published_at": "2026-04-28T15:30:00+00:00"
  }
}
```

### TypeScript types

```ts
export type Product = {
  id: number;
  slug: string;
  sku: string | null;
  name: string;
  description: string | null;
  image_path: string | null;          // URL absoluta o null
  featured_image: ImageRef | null;
  images: ProductImage[];             // puede venir vacío
  category: CategoryRef | null;
  type: ProductTypeRef | null;
  attributes: Record<string, unknown>; // ver §4 — shape varía según `type.slug`
  price: ProductPrice | null;
  published_at: string | null;        // ISO 8601
};

export type ImageRef = { url: string; alt: string | null };

export type ProductImage = {
  url: string;
  alt: string | null;
  sort_order: number;
  is_featured: boolean;
};

export type CategoryRef = { id: number; slug: string; name: string | null };
export type ProductTypeRef = { slug: string; label: string };

export type ProductPrice = {
  amount: number;          // siempre número, no string
  currency_code: string;   // ISO 4217: "MXN" | "USD" | "EUR"
  formatted: string;       // pre-formateado por el backend para fallback
};

export type ProductDetailResponse = { data: Product };
```

---

## 3. Errores

| Código | Cuándo | Body |
|---|---|---|
| **400** | Falta el header `X-Tenant-Slug` | `{ "message": "Missing X-Tenant-Slug header" }` |
| **404** | El slug del tenant no existe, o el producto no existe / no está publicado / no tiene traducción ES con nombre, o el tenant **no tiene el módulo `products`** activo | `{ "message": "Producto no encontrado." }` o `{ "message": "Tenant not found" }` o `{ "message": "Not found" }` |
| **429** | Excediste el rate limit (60/min/IP) | Header `Retry-After` con segundos |
| **503** | El tenant existe pero está suspendido / cancelado | `{ "message": "Tenant is not active" }` |

**Importante**: el backend devuelve `404` para casos legítimos (slug
inexistente, producto borrado) **y también** cuando el tenant deshabilitó
el módulo. No leak de detalles; el frontend solo necesita saber "este slug
no se puede mostrar" y mostrar página de "no encontrado".

---

## 4. `attributes` es dinámico — punto crítico

El campo `attributes` **no tiene shape fijo**. Su contenido depende del
tipo de producto del tenant (`type.slug`).

**Ejemplos**:

- Tenant pastelería (`type.slug: "cake"`):
  ```json
  "attributes": { "ingredients": "harina, huevo, leche, azúcar" }
  ```

- Tenant inmobiliaria (`type.slug: "house-mx"`):
  ```json
  "attributes": {
    "ref": "CAR11902", "bedrooms": 3, "bathrooms": 4,
    "lot_size_sqft": 22566, "lat": 20.22, "lng": -103.36,
    "pool": false, "city": "Chapala"
  }
  ```

- Tenant que no asignó tipo:
  ```json
  "attributes": {}
  ```

### Patrones recomendados

1. **No hardcodees keys**. Lee `attributes[key]` con default `undefined` y
   omite el render si no existe.

2. **Decide el layout por `type.slug`**. Para cada vertical, un componente
   de detalle distinto:
   ```tsx
   function ProductAttributesSection({ product }: { product: Product }) {
     switch (product.type?.slug) {
       case 'cake':       return <CakeAttributes attrs={product.attributes} />;
       case 'house-mx':   return <RealEstateAttributes attrs={product.attributes} />;
       default:           return <GenericAttributesList attrs={product.attributes} />;
     }
   }
   ```

3. **Componente fallback genérico** que itera sobre las keys y las renderiza
   como `<dt>/<dd>` para tipos que no tengan layout custom todavía:
   ```tsx
   function GenericAttributesList({ attrs }: { attrs: Record<string, unknown> }) {
     const entries = Object.entries(attrs).filter(([, v]) =>
       v !== null && v !== '' && v !== undefined
     );
     if (entries.length === 0) return null;
     return (
       <dl>
         {entries.map(([k, v]) => (
           <div key={k}>
             <dt>{k}</dt>
             <dd>{String(v)}</dd>
           </div>
         ))}
       </dl>
     );
   }
   ```

4. **Tipos de valor esperados** (no garantizado por el backend, validar):
   - `string` simple para strings y dates ISO.
   - `number` para precios, áreas, conteos.
   - `boolean` para flags.
   - `string[]` para multiselect.

---

## 5. Galería de imágenes

### Contrato

- `images[]` está **ordenado** por `sort_order` ascendente (el primero es
  el destacado).
- `images[0].is_featured === true` siempre que `images.length > 0`.
- `images` puede estar **vacío** — el producto no tiene galería todavía.
- `featured_image` se construye así:
  - Si `images[]` no está vacío → `images[0]`.
  - Si `images[]` está vacío pero `image_path` existe → `{ url: image_path, alt: name }`.
  - Si ninguno → `null`.

### Patrón recomendado

```tsx
const cover = product.featured_image;
const thumbs = product.images.filter(img => !img.is_featured);

return (
  <>
    {cover ? <CoverImage src={cover.url} alt={cover.alt ?? product.name} /> : <PlaceholderCover />}
    {thumbs.length > 0 && <ThumbStrip images={thumbs} />}
  </>
);
```

**No asumas** que `image_path` y `featured_image.url` siempre coinciden.
Pueden diferir cuando el producto tiene galería (en cuyo caso `featured_image`
viene de la galería, no del `image_path` legacy).

---

## 6. Precio

`price` puede ser `null` si nunca se registró un precio. Manejo:

```tsx
{product.price ? (
  <ProductPriceDisplay price={product.price} />
) : (
  <PriceOnRequest /> // "Precio bajo solicitud" o similar
)}
```

`price.formatted` ya viene formateado por el backend con la moneda — úsalo
como fallback. Si el frontend tiene su propio formateador (Intl.NumberFormat
con locale del usuario), usa `amount` y `currency_code`.

```tsx
const display = new Intl.NumberFormat(locale, {
  style: 'currency',
  currency: product.price.currency_code,
}).format(product.price.amount);
```

**Multi-currency**: distintos productos del mismo tenant pueden venir en
distintas monedas (`MXN`, `USD`, `EUR`). El frontend NO debe asumir una
moneda fija — siempre lee `price.currency_code`.

---

## 7. Ejemplo `fetch` listo para copiar

```ts
// src/api/products.ts

const API_BASE = import.meta.env.VITE_API_BASE;
const TENANT_SLUG = import.meta.env.VITE_TENANT_SLUG;

export class ProductNotFoundError extends Error {}
export class TenantUnavailableError extends Error {}
export class RateLimitError extends Error {
  constructor(public retryAfterSeconds: number) { super('Rate limit'); }
}

export async function fetchProductDetail(slug: string): Promise<Product> {
  const res = await fetch(`${API_BASE}/api/v1/products/${encodeURIComponent(slug)}`, {
    headers: {
      'X-Tenant-Slug': TENANT_SLUG,
      'Accept': 'application/json',
    },
  });

  if (res.status === 404) {
    throw new ProductNotFoundError(`Product ${slug} not found`);
  }
  if (res.status === 503) {
    throw new TenantUnavailableError('Tenant is currently unavailable');
  }
  if (res.status === 429) {
    const retry = parseInt(res.headers.get('Retry-After') ?? '60', 10);
    throw new RateLimitError(retry);
  }
  if (!res.ok) {
    throw new Error(`Unexpected error: ${res.status}`);
  }

  const body = (await res.json()) as ProductDetailResponse;
  return body.data;
}
```

### Uso con React Query / TanStack Query

```tsx
import { useQuery } from '@tanstack/react-query';

export function useProductDetail(slug: string) {
  return useQuery({
    queryKey: ['product', slug],
    queryFn: () => fetchProductDetail(slug),
    retry: (failureCount, error) => {
      // No reintentar 404 (no existe) ni 503 (tenant suspendido).
      if (error instanceof ProductNotFoundError) return false;
      if (error instanceof TenantUnavailableError) return false;
      return failureCount < 2;
    },
    staleTime: 5 * 60 * 1000, // 5 min — el detalle no cambia tan seguido
  });
}
```

---

## 8. Integración con otros endpoints

### `GET /api/v1/site-settings` — para CTAs condicionales

Si la página de detalle muestra un botón **"Solicitar información"** (lead),
ese módulo puede no estar activo en el tenant. Para evitar errores 404 al
hacer click, el frontend debe consultar `site-settings` al cargar la app y
guardar `enabled_modules` en estado global:

```tsx
const showLeadCTA =
  enabledModules.includes('leads') && product.id != null;
```

Contrato de `site-settings` documentado en
[`./public-leads-and-appointments.md`](./public-leads-and-appointments.md) §1.

### `POST /api/v1/leads` — captura desde la ficha

Si el usuario hace click en el CTA, el form de lead debe mandar
`product_slug` con el slug actual:

```ts
await submitLead({
  product_slug: product.slug,
  name: form.name,
  email: form.email,
  phone: form.phone,
  message: form.message,
  // honeypot vacío:
  website: '',
});
```

Contrato completo en
[`./public-leads-and-appointments.md`](./public-leads-and-appointments.md) §2.

---

## 9. Consideraciones de UX

### SEO / metadata

Usar el `name` y `description` del producto para `<title>` y meta tags.
Si tu app tiene SSR/SSG, llenar también:

```html
<meta property="og:title" content="{product.name}" />
<meta property="og:description" content="{product.description}" />
<meta property="og:image" content="{product.featured_image?.url}" />
```

### Estados a manejar

| Estado | Render |
|---|---|
| Cargando (primera vez) | Skeleton del layout (cover + 3 columnas) |
| `404` | Página "Producto no encontrado" con link a catálogo |
| `503` | Mensaje "Sitio temporalmente no disponible" |
| `429` | "Estamos recibiendo muchas solicitudes, espera un momento" |
| Sin galería (`images.length === 0`) | Mostrar placeholder o solo `featured_image` (que cae al `image_path`) |
| Sin precio (`price === null`) | "Precio bajo solicitud" |
| Sin categoría / sin tipo | Omitir esos breadcrumbs / chips |
| `attributes` vacío | No renderizar la sección de detalles técnicos |

### Performance

- Las URLs de imágenes ya vienen optimizadas medium-size del CDN. Aún así,
  considerar `loading="lazy"` para thumbs y `loading="eager"` solo para el
  cover.
- `staleTime` de 5 min está bien para productos que cambian poco. Si el
  tenant edita constantemente, bajar a 60s.

---

## 10. Checklist de implementación

- [ ] Configurar `VITE_API_BASE` y `VITE_TENANT_SLUG` en `.env`.
- [ ] Implementar `fetchProductDetail(slug)` con manejo de errores 404/429/503.
- [ ] Crear hook `useProductDetail` (o equivalente) con cache.
- [ ] Layout base de la página (cover + info + atributos + CTA).
- [ ] Componente `<ProductAttributesSection>` con switch por `type.slug`
      y fallback genérico.
- [ ] Galería con cover destacado + thumbs (manejo de `images.length === 0`).
- [ ] Precio con `Intl.NumberFormat` usando `currency_code` dinámico.
- [ ] Estados de error (404 = página dedicada, 429/503 = banner).
- [ ] Botón CTA "Solicitar información" condicionado a
      `enabledModules.includes('leads')` (consumido de `site-settings`).
- [ ] Meta tags OG con `name`, `description`, `featured_image.url`.
- [ ] Skeleton de carga.
- [ ] Tests: producto con galería, sin galería, sin precio, con `type=null`,
      con `attributes={}`.

---

## Apéndice — endpoints relacionados

| Endpoint | Propósito | Doc |
|---|---|---|
| `GET /api/v1/products` | Listado paginado | (mismo controller, sección `index()`) |
| `GET /api/v1/products/{slug}` | **Este documento** | — |
| `GET /api/v1/site-settings` | Toggles del tenant (qué CTAs renderizar) | `public-leads-and-appointments.md` §1 |
| `POST /api/v1/leads` | Capturar interés desde la ficha | `public-leads-and-appointments.md` §2 |
| `GET /api/v1/categories` | Lista de categorías para breadcrumbs | (similar shape) |
