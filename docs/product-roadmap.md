# Product Roadmap (Backend/Admin)

Este roadmap separa explícitamente estado actual vs evolución futura.

## 1) Core Web Platform v1 (Actual)

Estado: `IMPLEMENTED` / `PARTIAL-CLOSE`

Incluye:
- Admin administrable + API pública
- Catálogo y categorías
- Pricing simple
- Media + R2
- Promociones
- Locations
- Site settings
- Galleries
- RBAC
- Documentación de integración

Pendientes de cierre inmediato:
- Endurecer reglas editoriales/publicación
- Congelar contrato API BE/FE
- Completar checklist de delivery estable

## 2) Paridad total de contenido web

Estado: `PLANNED`

Objetivo:
- Blog 100% API
- Videos 100% API
- Testimonios 100% API
- Page blocks / homepage CMS
- SEO dinámico básico

## 3) Commerce phase

Estado: `FUTURE PHASE`

Objetivo:
- Pedidos/compras
- Integración PayPal
- Admin de pedidos
- Estados de pedido
- Notificaciones básicas

Nota: no documentar como implementado en v1.

## 4) Productization / Internal Platform

Estado: `FUTURE PHASE`

Objetivo:
- Delivery repetible por cliente (factory interna)
- Gestión operativa de usuarios/roles desde admin (según alcance)
- Estandarización de release/onboarding
- Mayor cobertura de QA automatizado

## 5) SaaS Multi-tenant

Estado: `FUTURE PHASE`

Objetivo:
- Tenant scoping
- Configuración, media, usuarios y branding por tenant
- Aislamiento de datos por tenant

Nota clave:
- Es dirección estratégica, no funcionalidad implementada en el core actual.
