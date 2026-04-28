# 0015 — Módulo CRM (Leads y Citas)

**Status**: aceptado · **Fecha**: 2026-04-28

## Contexto

Hasta este sprint el SaaS solo soportaba el flujo "carrito + checkout +
pickup" (módulo Pedidos). Verticales como inmobiliarias, asesorías o
consultorios no encajan con ese modelo: la conversión inicia con una
solicitud de información o una cita, y la venta cierra por fuera del
sistema.

Este sprint introduce dos módulos pasivos:
- **Leads**: formulario con CTA dentro de la ficha de producto. Captura
  contacto interesado en un producto específico.
- **Citas**: formulario independiente del catálogo. Captura solicitud de
  reunión (asesoría, demo, visita).

Ambos viven en el sistema solo como **registros**: la conversión real (la
llamada, el contacto, el cierre) ocurre fuera. El sistema notifica y
muestra; no automatiza la conversación.

## Decisiones

### Schema separado, no polimórfico

Tablas `leads` y `appointments` independientes. Comparten ~70% de campos
pero los flujos divergen (`lead.product_id` + `contacted_at` vs
`appointment.requested_at` + `decided_at`). Polimorfismo aquí costaría más
de lo que ahorra: queries más complejas, casts del status mezclados, y
los listados del admin son distintos.

### Estados

**Lead**: `new → contacted → qualified → won/lost`. Diseño lineal con
escape a `lost` desde cualquier estado activo. `won/lost` son terminales.
Transición desde el admin via `LeadStatus::allowedTransitionsFromAdmin()`.

**Appointment** (MVP): solo `pending → completed/cancelled`. El flujo de
"aceptar/rechazar con notificación al cliente" y la integración con
calendar quedan diferidos a `crm-future-suggestions.md`.

### Endpoints públicos

`POST /api/v1/leads` y `POST /api/v1/appointments` con:
- Throttle agresivo: `5/min/IP` (vs `60/min` del resto de la API).
- Honeypot field `website`: si llega no-vacío, el controller responde
  `201` fake sin crear el registro y sin enviar correos. Anti-bot básico.
- Validación estricta server-side. El producto del lead debe pertenecer
  al tenant del header `X-Tenant-Slug` y estar publicado.
- Gating con `module:leads` / `module:appointments` (404 si off).
- CAPTCHA NO en MVP — registrado en `crm-future-suggestions.md`.

### Notificaciones

Vía `TenantMailer` (SMTP del tenant). 4 mailables:
- `LeadCreatedAdminMail` → al admin (a la `from_address` del SMTP).
- `LeadCreatedClientMail` → al cliente que envió el lead.
- `AppointmentRequestedAdminMail` → al admin.
- `AppointmentRequestedClientMail` → al cliente.

Encapsulado en `App\Services\Crm\CrmNotifier` con `safeSend` que captura
excepciones — si el SMTP del tenant falla, el registro SE CREA igual y
solo se loggea warning. Política consistente con el resto del sistema.

**Destino del aviso al admin**: `tenant_smtp_credentials.from_address`.
Decisión cerrada con el founder: "lo que el tenant ya configuró". Si más
adelante se requiere un buzón distinto para notificaciones administrativas,
agregar campo `tenants.notifications_email` (registrado en el doc futuro).

### Catálogo de módulos

Slugs nuevos en `config/modules.php`: `leads`, `appointments`. Grupo nuevo
`crm` con label "CRM". Backfill: tenants existentes los reciben encendidos
(política consistente con el sprint pasado — el super-admin desactiva si
no aplica para esa vertical).

### Sidebar admin

Items planos "Leads" y "Citas" después de "Pedidos". Visibilidad atada a
`canManageUsers && hasModule(...)` — solo owner/admin pueden ver datos
personales de los clientes.

### Dashboard

Dos cards condicionales (solo si módulo activo):
- "Leads sin contactar" (count de status `new`).
- "Citas pendientes" (count de status `pending`).

### `site-settings` API extension

`GET /api/v1/site-settings` ahora devuelve `enabled_modules: [...]`. El
frontend React lo lee al cargar y decide si renderiza el CTA del producto
y la sección de citas. Sin esto, el frontend tendría que adivinar.

### Policies

`LeadPolicy` y `AppointmentPolicy`: solo `owner` y `admin` pueden ver y
gestionar. `editor` y `viewer` reciben 403. Los datos contienen información
personal del cliente — no se exponen a roles inferiores.

## Migración de datos

- `2026_04_28_000001_create_leads_table`
- `2026_04_28_000002_create_appointments_table`
- `2026_04_28_000003_backfill_crm_modules_for_existing_tenants` —
  agrega `leads` y `appointments` a `enabled_modules` de tenants existentes
  (idempotente).

## Lo que NO entra

Ver `crm-future-suggestions.md` para el detalle. Resumen:
- Aceptar/rechazar citas con notificación al cliente (estados extendidos).
- Integración Google Calendar / iCal.
- Asignación de leads a vendedores específicos.
- Pipeline kanban con drag-and-drop.
- Lead scoring.
- CAPTCHA para tenants con volumen alto de spam.
- Webhooks outbound.
- Recordatorios automáticos de citas.
- Cancelación por el cliente (link único).
- Validación de slots reales (disponibilidad).
- Métricas de conversión.

## Tests

- `tests/Feature/Api/PublicCrmTest.php` (7 tests): persistencia, validación,
  honeypot, gating del módulo, producto inválido, fecha pasada.
- `tests/Feature/Admin/CrmAdminTest.php` (6 tests): listado con filtros,
  transiciones permitidas y bloqueadas, autorización por rol.

## Documentos relacionados

- `docs/integrations/public-leads-and-appointments.md` — contrato API + ejemplos
  para el repo React.
- `docs/mvp1/crm-future-suggestions.md` — backlog ordenado del módulo.
