# 0016 — CRM dinámico (lead_types y appointment_types)

**Status**: aceptado · **Fecha**: 2026-05-02

## Contexto

El módulo CRM (ADR 0015) entró con campos fijos: name, email, phone,
message para leads; name, email, phone, topic, requested_at para citas.
Verticales distintas (inmobiliarias, consultorías, salud, etc.) necesitan
capturar campos diferentes desde el form público — presupuesto, ciudad de
interés, modalidad de reunión, etc.

Los productos ya tienen este patrón (ADR 0014: `product_types` global +
pivot tenant + `attributes` JSON + schema validado). Replicarlo para
leads y citas es la decisión natural; el costo es construir la infra de
tipos dinámicos otra vez (~50% del trabajo del sprint pasado de productos).

## Decisión: replicar el patrón de product_types

### Entidades

- **`lead_types`** y **`appointment_types`** — globales, gestionadas por
  super-admin. Mismo shape que `product_types`: slug, label,
  singular_label, plural_label, description, `attributes_schema` JSON,
  soft delete.
- **`tenant_lead_types`** y **`tenant_appointment_types`** — pivots N:N.
- **`leads.lead_type_id`** y **`appointments.appointment_type_id`** FK
  nullable + columna **`attributes`** JSON aparte de `meta`.
- A diferencia de `product_types`, `attributes_schema` puede estar vacío
  `[]`: un tipo "sin campos extra" es válido (solo expone los comunes).

### Modelo B: 1 tipo activo por tenant

A diferencia de productos, donde un tenant puede tener N tipos
asignados simultáneamente (multi-tipo), aquí restringimos a **un solo
`lead_type` y un solo `appointment_type` activos por tenant**:

- El cliente final no elige el tipo (no lo conoce). Atarlo al tenant
  globalmente es lo más simple para MVP.
- La pivot está implementada N:N — la regla "1 activo" vive en
  aplicación (UI con `<select>` + sync de array de 0 o 1 elemento).
- El día que un tenant requiera diferenciar formularios por línea de
  negocio (multi-vertical), migramos a **modelo A** (tipo atado al
  `product_type` para leads desde ficha; tipo elegido por el frontend
  para citas). Plan de migración documentado en
  `docs/integrations/public-leads-and-appointments.md` §10.

### API pública

`GET /api/v1/site-settings` ahora devuelve:

```json
{
  "lead_form_schema":        [ /* AttributeDefinition[] */ ] | null,
  "appointment_form_schema": [ /* AttributeDefinition[] */ ] | null
}
```

`null` cuando el módulo está apagado o el tenant no tiene tipo asignado.

`POST /api/v1/leads` y `/api/v1/appointments` aceptan `attributes: {}`
anidado además de los campos comunes. Errores 422 vienen como
`errors.attributes.<key>`. Honeypot `website` sigue siendo toplevel.
Validación dinámica resolve el tipo activo del tenant en
`StoreLeadRequest` / `StoreAppointmentRequest` y construye reglas
desde el schema. Keys no presentes en el schema se descartan
silenciosamente server-side (closed-world).

### Reservas de keys

El super-admin no puede definir un atributo del schema cuya `key`
colisione con un campo común o el honeypot. Lista en
`LeadType::RESERVED_ATTRIBUTE_KEYS` y
`AppointmentType::RESERVED_ATTRIBUTE_KEYS`. Validación con
`Rule::notIn` en `Store{Lead,Appointment}TypeRequest`.

### Política de borrado / desasignación

Igual que productos:
- **Borrar tipo**: bloqueado si algún tenant lo tiene asignado o si
  hay registros con ese tipo. Solo soft delete.
- **Desasignar tipo del tenant**: bloqueado si el tenant tiene
  registros del tipo. Validación en `TenantController::update()`.

### Tipo fijo post-creación

El `lead_type_id` y `appointment_type_id` NO se actualizan desde el
admin del tenant. Cambiar el tipo de un registro existente implicaría
reinterpretar atributos sin contexto — preferimos prohibirlo. Si se
requiere "convertir" un registro a otro tipo, se crea uno nuevo.

### Listado admin

Solo columnas comunes (name/email/phone/status/created_at). El detalle
(`show`) renderiza `attributes` leyendo el schema del tipo del registro
vía partial `_attributes-card.blade.php`. NO se permite al super-admin
marcar atributos como "show_in_list" en MVP. Filtros server-side por
atributo dinámico quedan diferidos.

### Notificaciones

`LeadCreatedAdminMail` y `AppointmentRequestedAdminMail` iteran
`attributes` en el cuerpo via partial
`emails/_partials/attributes-rows.blade.php`. Los mailables al cliente
quedan iguales — no se les muestra detalle, solo confirmación de
recepción.

### Refactor compartido

Para no duplicar código entre el patrón de productos y el nuevo:

- Trait `App\Http\Requests\Concerns\PreparesAttributesSchema` —
  parseo de options + cleanup pre-validación. Usado por
  `Store{Lead,Appointment}TypeRequest`.
- Trait `App\Http\Requests\Concerns\ValidatesDynamicAttributes` —
  rules dinámicas + normalización (boolean coerce, multiselect
  default, drop unknowns). Usado por
  `Store{Lead,Appointment}Request`.
- Componente Blade `<x-super-admin.attributes-schema-builder />` con
  el repeater de filas + JS reusable. Los componentes de identidad
  por tipo (`lead-type-form`, `appointment-type-form`) lo embeben.

`StoreProductTypeRequest` y `StoreProductRequest` siguen con código
inline por ahora — el refactor a los traits/componentes compartidos
queda como deuda técnica menor (ítem futuro). El comportamiento es
idéntico, solo cambia la organización del código.

## Migración de datos

Migraciones nuevas (idempotentes):

1. `2026_05_02_000001_create_lead_types_table`
2. `2026_05_02_000002_create_tenant_lead_types_table`
3. `2026_05_02_000003_create_appointment_types_table`
4. `2026_05_02_000004_create_tenant_appointment_types_table`
5. `2026_05_02_000005_alter_leads_add_type_and_attributes`
6. `2026_05_02_000006_alter_appointments_add_type_and_attributes`
7. `2026_05_02_000007_seed_default_crm_types_and_backfill` —
   crea tipos `lead-default` y `appointment-default` con
   `attributes_schema = []`, los asigna a tenants existentes y
   backfilla `lead_type_id` / `appointment_type_id` en registros sin
   tipo.

## Lo que NO entra

Ver `crm-future-suggestions.md` para el detalle. Resumen relativo al
sistema dinámico:
- Filtros server-side por atributo dinámico en el listado admin.
- Show-in-list flag por atributo (que el super-admin elija qué
  mostrar en columnas).
- Modelo A (tipo atado a `product_type`) — diferido hasta tenant
  multi-vertical real.
- Versionado de schemas. Si el super-admin agrega un atributo nuevo,
  los registros viejos lo ven como ausente (no `null`).
- Validaciones avanzadas (regex, min/max, dependencias entre
  atributos). Solo `required` + tipo de dato en MVP.
- Editar `attributes` desde el admin del tenant. Hoy son read-only:
  los captura el cliente vía API pública, el admin solo los lee.

## Tests

- `tests/Feature/SuperAdmin/LeadTypeManagementTest.php` —
  CRUD + bloqueo delete/desasignación + parseo options + reserved keys.
- `tests/Feature/SuperAdmin/AppointmentTypeManagementTest.php` — idem.
- `tests/Feature/Api/PublicCrmDynamicAttributesTest.php` —
  validación dinámica del POST público (required, select, multiselect,
  drop unknowns), schema en site-settings, persistencia de attributes,
  honeypot, fail-open de notificaciones.

## Documentos relacionados

- `docs/integrations/public-leads-and-appointments.md` — contrato API
  para el frontend, ahora con sección §2 de schemas dinámicos.
- `docs/mvp1/0014-product-types.md` — patrón base del que se hereda.
- `docs/mvp1/0015-crm-module.md` — ADR original del módulo CRM.
