# Pastelería América — Backend/Admin (Core Web Platform v1)

Backend administrativo en Laravel para operar sitios web administrables con API pública para frontend React.

Este repositorio representa el **core reusable** del producto digital actual (delivery para múltiples clientes con el mismo paquete comercial) y no un SaaS multi-tenant implementado.

## Product Snapshot

- Producto: **Core Web Platform v1**
- Arquitectura: Laravel monolito (Admin Blade + API pública JSON)
- Objetivo comercial actual: entrega estable y repetible para múltiples clientes
- Estado general: **PARTIAL-CLOSE** (alto avance, con gaps finos de endurecimiento editorial/contrato)

## Stack Real

| Capa | Tecnología |
|---|---|
| Backend | Laravel 13 + PHP 8.3 |
| Admin UI | Blade + Tailwind CSS |
| API pública | REST JSON `/api/v1/*` |
| Base de datos | MySQL 8 |
| Storage | Cloudflare R2 (S3-compatible) |
| Auth admin | Sesión Laravel |
| Roles | `owner`, `admin`, `editor`, `viewer` |
| Testing | PHPUnit (Feature + Unit) |

## Estado del Producto (Backend/Admin)

### IMPLEMENTED

- Foundation Laravel (admin + API separadas)
- Auth + RBAC por roles
- Categorías (admin + API)
- Productos (admin + API)
- Pricing simple (precio actual + historial)
- Media + R2 (biblioteca, upload, asociación a productos)
- Promociones (admin + API)
- Sucursales/Locations (admin + API)
- Site Settings (admin + API)
- Galerías (admin + API)
- OpenAPI + guía de integración React

### PARTIAL

- Reglas editoriales de publicación aún por endurecer en algunos módulos
- UI editorial completa de `visibility_flags` en Site Settings
- Algunas validaciones/contratos finos adicionales en tests de integración

### PLANNED (Siguiente bloque de valor)

- Endurecer reglas de publicación
- Congelar contrato API BE/FE
- Cerrar checklist de QA/delivery estable
- Completar visibilidad editorial faltante

### FUTURE PHASE

- Paridad web de contenido: blog, videos, testimonios, page blocks, SEO básico
- Commerce: pedidos/compras + PayPal + estados/notificaciones
- Productización interna (delivery factory)
- Evolución SaaS multi-tenant (dirección futura, no implementado)

## Instalación Local

```bash
cd backend/
composer install
npm install
cp .env.example .env
php artisan key:generate

# Crear DB MySQL 8 (ejemplo)
mysql -u root -p -e "CREATE DATABASE pastelerias_america CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan migrate --seed
npm run build
php artisan serve
```

Admin: `http://localhost:8000/admin/login`

## Variables de Entorno Críticas

```dotenv
APP_URL=http://localhost:8000
APP_LOCALE=es
APP_TIMEZONE=America/Mexico_City

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pastelerias_america
DB_USERNAME=root
DB_PASSWORD=

FILESYSTEM_DISK=r2
R2_ACCESS_KEY_ID=
R2_SECRET_ACCESS_KEY=
R2_BUCKET=backend-saas
R2_ENDPOINT=https://<ACCOUNT_ID>.r2.cloudflarestorage.com
R2_URL=https://<DOMINIO_PUBLICO_DEL_BUCKET>
R2_ROOT=clients/pasteleria-america
R2_PUBLIC_PREFIX=backend-saas/clients/pasteleria-america
```

Si trabajas local sin R2:

```dotenv
FILESYSTEM_DISK=local
```

## Endpoints Públicos Canónicos

- `GET /api/v1/categories`
- `GET /api/v1/products`
- `GET /api/v1/products/{slug}`
- `GET /api/v1/promotions`
- `GET /api/v1/locations`
- `GET /api/v1/site-settings`
- `GET /api/v1/galleries`
- `GET /api/v1/galleries/{slug}`

## Documentación Canónica

- Arquitectura core: [`docs/architecture/backend-core.md`](docs/architecture/backend-core.md)
- Estado de módulos: [`docs/module-status.md`](docs/module-status.md)
- Contrato API pública: [`docs/public-api-contract.md`](docs/public-api-contract.md)
- Reglas editoriales/publicación: [`docs/editorial-publishing-rules.md`](docs/editorial-publishing-rules.md)
- Playbook de delivery backend: [`docs/delivery-playbook-backend.md`](docs/delivery-playbook-backend.md)
- Roadmap de producto: [`docs/product-roadmap.md`](docs/product-roadmap.md)
- Notas evolución SaaS: [`docs/saas-evolution-notes.md`](docs/saas-evolution-notes.md)
- OpenAPI: [`docs/openapi.yaml`](docs/openapi.yaml)
- Changelog API: [`docs/changelog-api.md`](docs/changelog-api.md)
- Integración frontend React: [`docs/CLIENT_REACT_API_IMPLEMENTATION.md`](docs/CLIENT_REACT_API_IMPLEMENTATION.md)
- Deployment: [`docs/deployment-notes.md`](docs/deployment-notes.md)
- Testing: [`docs/testing-strategy.md`](docs/testing-strategy.md)
- UAT checklist: [`docs/uat-checklist.md`](docs/uat-checklist.md)

## Comandos Útiles

```bash
# Tests
php artisan test
php artisan test tests/Feature/Api/Public

# Cache/config
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Límites de este Repositorio

- Este backend **no** es multi-tenant todavía.
- Commerce (orders/payments) **no** forma parte del core entregable actual.
- El roadmap futuro está documentado como dirección de producto, no como features implementadas.
