# API Changelog (Canónico)

Base path: `/api/v1`

> Fuente histórica previa: `docs/CHANGELOG-api-v1.md`

## [1.3.0] — 2026-04-21

### Contract/docs sync

- Se consolida documentación de contrato público en:
  - `docs/public-api-contract.md`
  - `docs/openapi.yaml`
- Se confirma set canónico de endpoints:
  - `/categories`
  - `/products`
  - `/products/{slug}`
  - `/promotions`
  - `/locations`
  - `/site-settings`
  - `/galleries`
  - `/galleries/{slug}`
- Se mantiene decisión explícita: **no existe** endpoint plano `/gallery`.

## [1.2.0] — 2026-04-17

- Productos: `featured_image` + `images[]`.
- Site settings: `visibility_flags` estable.
- Galerías: endpoints públicos y contrato de items.
- Locations: contrato público ampliado.

## [1.1.0] — 2026-04-15

- Alta de endpoint público de sucursales (`/locations`).

## [1.0.0] — 2026-04-01

- Release inicial de API pública con:
  - products
  - product detail
  - categories
  - promotions
  - site-settings

## Política de versionado

- Cambios backward-compatible: se mantiene `v1` + entrada en changelog.
- Cambios breaking de contrato: requieren estrategia de transición/versionado.
