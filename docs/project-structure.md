# Project Structure — Backend/Admin

Estructura actual del monolito Laravel que entrega Admin (Blade) + API pública JSON.

## Mapa de directorios

```txt
backend/
├── app/
│   ├── Enums/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   └── Api/V1/Public/
│   │   └── Requests/
│   ├── Models/
│   ├── Policies/
│   └── Services/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── docs/
│   ├── adr/
│   └── *.md
├── lang/es/
├── resources/views/admin/
├── routes/
│   ├── web.php
│   └── api.php
└── tests/
    ├── Feature/
    └── Unit/
```

## Capas

## Controllers Admin
Responsables de backoffice:
- autenticación y dashboard
- categorías
- productos
- pricing
- media
- promociones
- locations
- site settings
- galleries

## Controllers API pública
Responsables de `/api/v1/*`:
- categories
- products (list/detail)
- promotions
- locations
- site settings
- galleries (list/detail)

## Services
Contienen lógica de negocio de dominio:
- `ProductService`
- `PricingService`
- `MediaService`
- `PromotionService`
- `LocationService`
- `SiteSettingService`
- `GalleryService`
- `AuditService`

## Models principales
- `User`
- `ProductCategory` + `ProductCategoryTranslation`
- `Product` + `ProductTranslation` + `ProductPrice`
- `MediaAsset`
- `Promotion` + `PromotionTranslation` + `PromotionProduct`
- `Location` + `LocationTranslation`
- `SiteSetting`
- `Gallery` + `GalleryTranslation` + `GalleryItem`
- `AuditLog`

## Rutas

- `routes/web.php`: admin autenticado con sesión
- `routes/api.php`: API pública sin autenticación bajo `/api/v1`

## Referencias

- Arquitectura funcional: `docs/architecture/backend-core.md`
- Contrato API: `docs/public-api-contract.md`
- Estado de módulos: `docs/module-status.md`
