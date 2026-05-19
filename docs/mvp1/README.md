# MVP Sprint 1 — Multi-tenant + Roles definitivos

Documentación específica del primer sprint del MVP SaaS multi-tenant.

## Contenido

- [`0007-multi-tenant-strategy.md`](./0007-multi-tenant-strategy.md) — ADR: estrategia de aislamiento, modelo de datos, identificación de tenant, roles. Por qué single DB con `tenant_id` y trade-offs aceptados.
- [`0008-portal-module.md`](./0008-portal-module.md) — ADR: módulo "Portal" agrupando configuración general, galería, blogs, testimonios y colaboradores en un grupo colapsable del sidebar.
- [`0009-payment-gateway.md`](./0009-payment-gateway.md) — ADR: Stripe BYO keys (sin Connect, sin comisión). Modelo de orden, estados, snapshots, IVA, pickup code.
- [`0010-webhook-security-multitenant.md`](./0010-webhook-security-multitenant.md) — ADR: webhooks de Stripe por tenant con verificación de firma e idempotencia.
- [`0011-tenant-credentials-storage.md`](./0011-tenant-credentials-storage.md) — ADR: almacenamiento de credenciales (Stripe + SMTP) cifradas con `encrypted` cast.
- [`0012-tenant-modules.md`](./0012-tenant-modules.md) — ADR: módulos habilitables por tenant. Catálogo en `config/modules.php`, columna JSON `enabled_modules`, middleware `module:slug` con 404.
- [`0013-system-smtp.md`](./0013-system-smtp.md) — ADR: SMTP del sistema (Udigital) separado del SMTP por tenant. Usado para bienvenida de tenant nuevo y password reset.
- [`0014-product-types.md`](./0014-product-types.md) — ADR: tipos de producto multi-vertical. Schema JSON dinámico, pivot many-to-many tenant↔tipo, validación runtime de atributos.
- [`0015-crm-module.md`](./0015-crm-module.md) — ADR: módulo CRM (Leads y Citas). Endpoints públicos con throttle + honeypot, gating por módulo, notificaciones via SMTP del tenant.
- [`crm-future-suggestions.md`](./crm-future-suggestions.md) — Backlog ordenado del CRM (calendar, kanban, scoring, captcha, webhooks, etc.).
- [`sales-setup-guide.md`](./sales-setup-guide.md) — Guía operativa: cómo generar credenciales de Stripe y SMTP para probar el flujo end-to-end.
- [`sales-future-suggestions.md`](./sales-future-suggestions.md) — Mejoras al flujo de ventas diferidas (lead time, cupos, verificación email en pickup).
- [`tenant-identification.md`](./tenant-identification.md) — Contratos concretos: cómo se resuelve el tenant en admin (login-based), API pública (header), y super-admin (selector en sesión).
- [`sprint-1-scope.md`](./sprint-1-scope.md) — Qué entra y qué NO entra al sprint 1. Lista de tareas, criterios de aceptación, deuda diferida.
- [`deferred-decisions.md`](./deferred-decisions.md) — Decisiones que se difieren a sprints/fases posteriores y deben revisarse antes de cerrarlas.
- [`deployment.md`](./deployment.md) — Guía operativa de despliegue a Hostinger Business con GitHub Actions. Prod en `main` → `app.udigitalbusiness.com`, staging en `development` → `hstgr.io`. Incluye `deploy.sh` y workflows YAML.

## Contexto rápido

Sprint 1 cubre los dos primeros bloques del roadmap del MVP: multi-tenant y usuarios/roles. El resto (productos por sucursal, compras, hardening) llega en sprints siguientes.

DB local vacía → migraciones se reescriben in-place para empezar limpio. Cualquier dev con DB poblada hace `migrate:fresh`.

## Antes de cerrar el MVP

Hay hallazgos críticos de seguridad fuera del scope de este sprint que deben cerrarse antes de cualquier producción:

- Rotar credenciales R2 si las del `.env.example` son reales.
- Limpiar archivos sospechosos sin trackear (`cookies.txt`, `login.html`, etc.).
- Throttle/rate limit en login admin (`AuthController::login`).
- Rate limit en `/api/v1/*`.

Ver `deferred-decisions.md` para el listado consolidado.
