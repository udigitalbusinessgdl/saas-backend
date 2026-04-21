# Backend Core Architecture

## 1) Contexto

Este repositorio implementa el backend/admin de una **Core Web Platform v1** para sitios administrables. Está optimizado para delivery repetible por cliente usando el mismo core.

Estado del producto:
- `IMPLEMENTED`: monolito Laravel con Admin + API pública
- `PARTIAL`: endurecimiento editorial y algunos contratos finos
- `PLANNED`: estabilización de delivery y QA
- `FUTURE PHASE`: productización avanzada y SaaS multi-tenant

## 2) Arquitectura actual

- Monolito Laravel
- Admin server-rendered (Blade + Tailwind)
- API pública JSON para frontend React
- MySQL 8 como fuente de verdad
- Cloudflare R2 (S3-compatible) para media

Boundaries técnicos:
- `routes/web.php`: admin autenticado por sesión
- `routes/api.php`: API pública `/api/v1/*`
- `app/Http/Controllers/Admin/*`: backoffice
- `app/Http/Controllers/Api/V1/Public/*`: contrato público
- `app/Services/*`: lógica de negocio de dominio
- `app/Policies/*`: autorización por rol

## 3) Dominios del core reusable

### IMPLEMENTED
- Auth + RBAC
- Categorías
- Productos
- Pricing simple
- Media + R2
- Promociones
- Locations
- Site Settings
- Galleries
- Auditoría

### PARTIAL
- Reglas editoriales de publicación más estrictas
- Cobertura editorial total de `visibility_flags` en admin
- Tests de contrato adicionales en algunos bordes

## 4) Principios de diseño del core

- API pública estable bajo `/api/v1/*`
- Estados editoriales homogéneos (`draft/published/archived`)
- Soft delete en entidades operativas principales
- Slugs únicos por recurso
- Lógica de negocio en Services, no en vistas
- Roles con permisos explícitos via Policies
- Contratos públicos documentados en OpenAPI + docs de contrato

## 5) Qué es reusable hoy

Reusable de forma inmediata para nuevos clientes:
- Estructura de módulos de contenido y flujo editorial
- Contratos API públicos base para frontend React
- Integración media en R2
- Patrones de deployment y operación
- RBAC base para operación administrativa

## 6) Qué NO está implementado aún

- Multi-tenant real (aislamiento por tenant)
- Commerce productivo (orders + payments)
- Módulos de paridad completa de contenido (blog/videos/testimonios/page blocks/SEO) como core cerrado

## 7) Referencias

- `docs/module-status.md`
- `docs/public-api-contract.md`
- `docs/editorial-publishing-rules.md`
- `docs/product-roadmap.md`
- `docs/saas-evolution-notes.md`
