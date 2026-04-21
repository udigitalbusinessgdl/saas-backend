# Schema Notes — MySQL 8

Estado del schema alineado al backend/admin actual.

## 1) Núcleo implementado

## Dominio administrativo y contenido
- `users` (roles admin)
- `product_categories`
- `product_category_translations`
- `products`
- `product_translations`
- `product_prices`
- `media_assets`
- `mediables`
- `promotions`
- `promotion_translations`
- `promotion_products`
- `locations`
- `location_translations`
- `site_settings`
- `galleries`
- `gallery_translations`
- `gallery_items`
- `audit_logs`

## Infraestructura Laravel
- `sessions`
- `cache`, `cache_locks`
- `jobs`, `job_batches`, `failed_jobs`
- `password_reset_tokens`

## 2) Decisiones de modelado vigentes

- MySQL 8 como DB principal
- Estados editoriales en columnas `VARCHAR` + enums PHP
- Traducciones por tablas `*_translations` con `lang_code` flexible
- Soft delete en entidades operativas principales
- Media compartida via pivot polimórfico `mediables`
- Pricing simple con historial y único precio actual (`is_current`)
- Auditoría por acciones de dominio (`audit_logs`)

## 3) Observaciones de estado

- `IMPLEMENTED`: core de catálogo, pricing, media, promociones, locations, settings, galleries.
- `PARTIAL`: endurecimiento de reglas editoriales en publicación.

## 4) Expansión futura (no core cerrado hoy)

- Blog/news
- Videos
- Testimonios
- Page blocks CMS
- SEO dinámico
- Commerce (orders/payments)

## 5) Reglas operativas

- No modificar migraciones ya corridas en entornos compartidos.
- Todo cambio de schema debe entrar vía nueva migración incremental.
