# Integración pública — Leads y Citas

Guía para implementar los formularios de captura en el **repo del sitio
público** (React). Documenta los contratos exactos, validaciones, errores y
casos de borde.

> **Importante** — Cada tenant define **un solo `lead_type` y un solo
> `appointment_type` activos** con sus campos específicos (atributos
> dinámicos), encima de los campos comunes que siempre existen. El frontend
> NO hardcodea los campos: lee el schema desde `site-settings` y renderiza
> los inputs en runtime. Ver §2 y §7.

---

## Resumen

| Módulo | Endpoint | Throttle | Gating | Honeypot | Campos dinámicos |
|---|---|---|---|---|---|
| Leads | `POST /api/v1/leads` | 5/min/IP | `module:leads` | sí | sí (`attributes`) |
| Citas | `POST /api/v1/appointments` | 5/min/IP | `module:appointments` | sí | sí (`attributes`) |

Ambos requieren el header `X-Tenant-Slug` que el frontend ya envía con
todas las llamadas de `/api/v1/*`.

---

## 1. Decidir si renderizar el CTA

Antes de mostrar un botón "Solicitar info" o un form de "Agendar cita", el
frontend debe consultar **una sola vez al cargar** los settings públicos:

```http
GET /api/v1/site-settings
X-Tenant-Slug: pasteleria-america
```

Respuesta (extracto relevante):

```json
{
  "data": {
    "phone": "...",
    "email": "...",
    "enabled_modules": ["orders", "leads", "appointments", "products"],
    "lead_form_schema": [ /* ver §2 */ ],
    "appointment_form_schema": [ /* ver §2 */ ]
  }
}
```

- Si `enabled_modules` incluye `"leads"` → renderizar el botón **CTA en la
  ficha de producto** y leer `lead_form_schema`.
- Si incluye `"appointments"` → renderizar la **sección/landing de
  agendamiento** y leer `appointment_form_schema`.

Si el frontend ignora esto y muestra el CTA igual: el usuario podrá hacer
click pero recibirá `404` al hacer POST. Es defensivo en el backend pero la
UX correcta es ocultar el botón.

---

## 2. Schemas dinámicos — punto crítico

Cada tenant tiene su propio `lead_type` (y `appointment_type`). El schema
es un **array de definiciones de atributo** — el mismo shape que ya conoces
del detalle de producto (`attributes_schema`).

### Shape del schema

`lead_form_schema` y `appointment_form_schema` son arrays de objetos:

```ts
type AttributeDefinition = {
  key: string;          // ej. "presupuesto", "ciudad_interes"
  label: string;        // mostrar al usuario
  type: 'string' | 'text' | 'number' | 'boolean' | 'date' | 'select' | 'multiselect';
  required: boolean;
  help?: string;        // texto auxiliar bajo el input
  group?: string;       // agrupación opcional (ej. "ubicación", "preferencias")
  options?: { value: string; label: string }[]; // solo para select / multiselect
};
```

### Cuándo el schema es `null` o vacío

| Estado | Render |
|---|---|
| `lead_form_schema: null` | Tenant no asignó tipo de lead. Mostrar **solo campos comunes** (name/email/phone/message). |
| `lead_form_schema: []` | Tenant tiene tipo pero el tipo no define atributos extra. Igual que arriba. |
| `enabled_modules` no incluye `"leads"` | NO renderizar el form. El CTA no aparece. |

Mismo criterio para `appointment_form_schema`.

### Ejemplos por vertical

**Pastelería** (`lead_form_schema`):
```json
[
  { "key": "porciones", "label": "Porciones aproximadas", "type": "number", "required": false },
  { "key": "fecha_entrega", "label": "Fecha de entrega", "type": "date", "required": true }
]
```

**Inmobiliaria** (`lead_form_schema`):
```json
[
  { "key": "presupuesto", "label": "Presupuesto", "type": "number", "required": false, "group": "preferencias" },
  { "key": "recamaras_min", "label": "Recámaras (mínimo)", "type": "number", "required": false, "group": "preferencias" },
  { "key": "ciudad_interes", "label": "Ciudad de interés", "type": "select", "required": true,
    "options": [
      { "value": "cdmx", "label": "Ciudad de México" },
      { "value": "gdl",  "label": "Guadalajara" }
    ]
  }
]
```

### Patrón de render

```tsx
function DynamicField({ def, value, onChange }: { def: AttributeDefinition; value: unknown; onChange: (v: unknown) => void }) {
  switch (def.type) {
    case 'string':
      return <input type="text" value={value as string ?? ''} onChange={e => onChange(e.target.value)} />;
    case 'text':
      return <textarea value={value as string ?? ''} onChange={e => onChange(e.target.value)} />;
    case 'number':
      return <input type="number" value={value as number ?? ''} onChange={e => onChange(e.target.value === '' ? null : Number(e.target.value))} />;
    case 'boolean':
      return <input type="checkbox" checked={!!value} onChange={e => onChange(e.target.checked)} />;
    case 'date':
      return <input type="date" value={value as string ?? ''} onChange={e => onChange(e.target.value)} />;
    case 'select':
      return (
        <select value={value as string ?? ''} onChange={e => onChange(e.target.value)}>
          <option value="">—</option>
          {def.options?.map(o => <option key={o.value} value={o.value}>{o.label}</option>)}
        </select>
      );
    case 'multiselect':
      return (
        <select multiple value={(value as string[]) ?? []} onChange={e =>
          onChange(Array.from(e.target.selectedOptions).map(o => o.value))
        }>
          {def.options?.map(o => <option key={o.value} value={o.value}>{o.label}</option>)}
        </select>
      );
  }
}
```

---

## 3. POST `/api/v1/leads`

### Cuándo se usa

Cliente está viendo la ficha de un producto y hace click en
"Solicitar información" / "Agendar visita".

### Request

```http
POST /api/v1/leads
Content-Type: application/json
Accept: application/json
X-Tenant-Slug: pasteleria-america
```

```json
{
  "product_slug": "casa-modelo-pinos",
  "name": "Ana Pérez",
  "email": "ana@example.com",
  "phone": "5512345678",
  "message": "Quiero agendar una visita el sábado.",
  "attributes": {
    "presupuesto": 5000000,
    "recamaras_min": 3,
    "ciudad_interes": "gdl"
  },
  "website": ""
}
```

### Campos comunes

| Campo | Tipo | Requerido | Notas |
|---|---|---|---|
| `product_slug` | string | sí | Slug del producto. Debe pertenecer al tenant y estar publicado. |
| `name` | string ≤200 | sí | |
| `email` | email ≤255 | sí | |
| `phone` | string ≤30 | sí | Sin formato impuesto. Solo se almacena. |
| `message` | string ≤1000 | no | Texto libre. |
| `attributes` | object | depende del schema | Ver §2 y abajo. |
| `website` | string ≤255 | **siempre vacío** | **Honeypot**. Ver §5. |

### Campo `attributes`

- Es un **objeto plano** con keys que existen en `lead_form_schema`.
- Cualquier key que no esté en el schema se **ignora** server-side
  (validación `prohibits` los unknowns para evitar payload inflation).
- Si el schema marca un atributo como `required: true`, debe venir con
  valor no vacío. Si lo omites o lo mandas vacío, recibes `422`.
- Si `lead_form_schema` está vacío o nulo, manda `attributes: {}` o omite
  el campo. Ambos son válidos.

### Mapeo tipo → JSON

| `type` | JSON value | Vacío equivale a "no enviado" |
|---|---|---|
| `string`, `text` | string | `""` o ausente |
| `number` | number (no string) | `null` o ausente |
| `boolean` | `true` / `false` | `false` cuenta como provisto; usa ausencia para "sin respuesta" |
| `date` | `"YYYY-MM-DD"` | `""` o ausente |
| `select` | string (uno de los `value`) | `""` o ausente |
| `multiselect` | string[] (subset de `value`s) | `[]` o ausente |

### Respuestas

**`201 Created` (éxito)**:
```json
{
  "message": "Lead recibido. Te contactaremos pronto.",
  "data": { "id": 42 }
}
```

**`201 Created` (honeypot detectado, fake)**:
Mismo cuerpo. El backend ignora silenciosamente; no se crea registro.

**`422 Unprocessable Entity`** — errores en campos comunes y/o dinámicos:
```json
{
  "message": "El email no tiene un formato válido.",
  "errors": {
    "email": ["El email no tiene un formato válido."],
    "attributes.ciudad_interes": ["El campo ciudad de interés es obligatorio."],
    "attributes.presupuesto": ["El campo presupuesto debe ser un número."]
  }
}
```

> Nota: las keys de errores de campos dinámicos vienen prefijadas con
> `attributes.`. El frontend debe mapear el error al input correcto.

**`404 Not Found`**: el tenant no tiene el módulo `leads` activo.
Solución: hacer el polling de `enabled_modules` ANTES de mostrar el CTA.

**`429 Too Many Requests`**: el cliente excedió 5 requests/min/IP.
Mostrar mensaje "espera un momento antes de reintentar".

---

## 4. POST `/api/v1/appointments`

### Cuándo se usa

Cliente accede a una sección "Agendar cita" del sitio (no atada a producto).

### Request

```http
POST /api/v1/appointments
Content-Type: application/json
Accept: application/json
X-Tenant-Slug: pasteleria-america
```

```json
{
  "name": "Luis Hernández",
  "email": "luis@example.com",
  "phone": "5512345678",
  "topic": "Asesoría sobre crédito hipotecario",
  "requested_at": "2026-05-15T10:30:00-06:00",
  "attributes": {
    "modalidad": "video",
    "tema_principal": "credito"
  },
  "website": ""
}
```

### Campos comunes

| Campo | Tipo | Requerido | Notas |
|---|---|---|---|
| `name` | string ≤200 | sí | |
| `email` | email ≤255 | sí | |
| `phone` | string ≤30 | sí | |
| `topic` | string ≤300 | no | |
| `requested_at` | ISO 8601 datetime | sí | Debe ser **fecha futura**. NO valida disponibilidad real. |
| `attributes` | object | depende del schema | Mismas reglas que en leads (§3). |
| `website` | string ≤255 | **siempre vacío** | Honeypot. |

### Respuestas

**`201 Created`**:
```json
{
  "message": "Cita recibida. Te contactaremos para confirmar.",
  "data": { "id": 18 }
}
```

**`422`**: validación. Errores en `errors.<campo>` o `errors.attributes.<key>`.
El error más común es `requested_at must be after now`.

**`404`** / **`429`**: igual que leads.

---

## 5. Honeypot

Ambos endpoints tienen un campo `website` (toplevel) que **debe estar vacío**
o ausente. Si el frontend lo manda con cualquier valor:

- El backend responde `201` igual (mismo formato, parece exitoso).
- **No crea** el registro.
- **No envía** correos.

```jsx
<input
  type="text"
  name="website"
  value=""
  tabIndex={-1}
  autoComplete="off"
  style={{ position: 'absolute', left: '-9999px', height: 0, width: 0 }}
  aria-hidden="true"
/>
```

> **Reservado**: el super-admin no puede definir un atributo del schema con
> `key: "website"` (ni con keys de los campos comunes: `name`, `email`,
> `phone`, `message`, `topic`, `requested_at`, `product_slug`, `attributes`).
> El honeypot vive **toplevel**; las keys del schema viven anidadas en
> `attributes.*`, así que no hay colisión real, pero la lista negra evita
> confusión visual.

---

## 6. Notificaciones por correo

Después de un POST exitoso (no honeypot), el backend dispara dos correos
en paralelo:
1. Aviso al admin del tenant.
2. Confirmación al cliente que envió el form.

Ambos via SMTP del tenant. Si el tenant aún no configuró su SMTP, los
correos NO se envían pero el registro SE CREA igual (fail-open). El cliente
no se entera de eso — el frontend muestra "recibimos tu solicitud" siempre
que la respuesta sea 2xx.

Los templates iteran `attributes` para incluir todos los campos dinámicos
en el cuerpo del correo. El frontend no necesita hacer nada al respecto.

---

## 7. Ejemplo `fetch` listo para copiar

```ts
// src/api/crm.ts
const TENANT_SLUG = import.meta.env.VITE_TENANT_SLUG;
const API_BASE = import.meta.env.VITE_API_BASE;

export type LeadInput = {
  product_slug: string;
  name: string;
  email: string;
  phone: string;
  message?: string;
  attributes?: Record<string, unknown>;
};

export async function submitLead(input: LeadInput): Promise<{ id: number }> {
  const res = await fetch(`${API_BASE}/api/v1/leads`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-Tenant-Slug': TENANT_SLUG,
    },
    body: JSON.stringify({
      ...input,
      attributes: input.attributes ?? {},
      website: '',
    }),
  });

  if (res.status === 422) {
    const err = await res.json();
    throw new ValidationError(err.errors);
  }
  if (res.status === 429) {
    throw new RateLimitError('Demasiados intentos. Espera un momento.');
  }
  if (res.status === 404) {
    // Módulo no activo. NO debería pasar si filtramos por enabled_modules,
    // pero defendemos en caso de race condition.
    throw new ModuleNotEnabledError();
  }
  if (! res.ok) {
    throw new Error('Error inesperado.');
  }

  const body = await res.json();
  return body.data;
}
```

Análogo para `submitAppointment` con su shape.

### Mapeo de errores `422` a inputs

```ts
// errors viene como { "email": ["..."], "attributes.ciudad_interes": ["..."] }
function fieldError(errors: Record<string, string[]>, field: string): string | undefined {
  return errors[field]?.[0];
}
function attributeError(errors: Record<string, string[]>, key: string): string | undefined {
  return errors[`attributes.${key}`]?.[0];
}
```

---

## 8. Render completo del form (patrón sugerido)

```tsx
function LeadForm({ productSlug, schema, onSuccess }: {
  productSlug: string;
  schema: AttributeDefinition[];
  onSuccess: (id: number) => void;
}) {
  const [common, setCommon] = useState({ name: '', email: '', phone: '', message: '' });
  const [attrs, setAttrs] = useState<Record<string, unknown>>({});
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [submitting, setSubmitting] = useState(false);

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    setSubmitting(true);
    setErrors({});
    try {
      const { id } = await submitLead({
        product_slug: productSlug,
        ...common,
        attributes: attrs,
      });
      onSuccess(id);
    } catch (err) {
      if (err instanceof ValidationError) setErrors(err.errors);
      else throw err;
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <form onSubmit={handleSubmit}>
      {/* Campos comunes */}
      <Field label="Nombre"   error={errors.name?.[0]}><input value={common.name}    onChange={e => setCommon({ ...common, name: e.target.value })} /></Field>
      <Field label="Email"    error={errors.email?.[0]}><input value={common.email}   onChange={e => setCommon({ ...common, email: e.target.value })} /></Field>
      <Field label="Teléfono" error={errors.phone?.[0]}><input value={common.phone}   onChange={e => setCommon({ ...common, phone: e.target.value })} /></Field>
      <Field label="Mensaje"  error={errors.message?.[0]}><textarea value={common.message} onChange={e => setCommon({ ...common, message: e.target.value })} /></Field>

      {/* Campos dinámicos */}
      {schema.map(def => (
        <Field
          key={def.key}
          label={def.label + (def.required ? ' *' : '')}
          help={def.help}
          error={errors[`attributes.${def.key}`]?.[0]}
        >
          <DynamicField
            def={def}
            value={attrs[def.key]}
            onChange={v => setAttrs(prev => ({ ...prev, [def.key]: v }))}
          />
        </Field>
      ))}

      {/* Honeypot */}
      <input type="text" name="website" value="" tabIndex={-1} autoComplete="off"
             style={{ position: 'absolute', left: '-9999px' }} aria-hidden="true" readOnly />

      <button type="submit" disabled={submitting}>
        {submitting ? 'Enviando…' : 'Enviar'}
      </button>
    </form>
  );
}
```

---

## 9. Checklist de integración

- [ ] Cargar `GET /api/v1/site-settings` al iniciar la app y guardar
      `enabled_modules`, `lead_form_schema`, `appointment_form_schema` en
      estado global.
- [ ] Ocultar el CTA del producto si `!enabled_modules.includes('leads')`.
- [ ] Ocultar la sección de citas si `!enabled_modules.includes('appointments')`.
- [ ] Renderizar inputs dinámicos con `<DynamicField>` (uno por entry del schema).
- [ ] Si el schema es `null` o `[]`, renderizar solo campos comunes (no romper).
- [ ] Mandar `attributes: {}` cuando no hay schema (consistencia del payload).
- [ ] Incluir el campo `website` invisible (honeypot) en ambos forms.
- [ ] Manejar `422` mapeando errores de campos comunes (`errors.<field>`) y
      dinámicos (`errors.attributes.<key>`) al input correcto.
- [ ] Manejar `429` con mensaje de "espera un momento".
- [ ] Mostrar éxito al recibir `201` (independiente de si el correo se
      envió o no — el backend no expone esa info).
- [ ] **No** mostrar al cliente si el correo de confirmación falló.
- [ ] Probar al menos: schema vacío, schema con cada `type` (string/text/
      number/boolean/date/select/multiselect), required activado, error 422
      en campo dinámico.

---

## 10. Trade-off del modelo actual (B) y cuándo migrar a A

**Modelo B (actual)** — un solo `lead_type` y un solo `appointment_type`
**activos por tenant**. El schema vive en `site-settings` y aplica a todo
el sitio del tenant.

- Ventaja: simple. Un solo schema por tipo. Frontend renderiza un único
  form por módulo.
- Limitación: si un tenant maneja **múltiples verticales** simultáneas
  (ej. una agencia que vende casas Y consultoría legal), no puede tener
  dos formularios distintos. Hoy esto no aplica a ningún tenant del MVP.

**Modelo A (futuro)** — `lead_type` ligado a `product_type`. Cada producto
tiene su tipo, y el lead generado desde su ficha hereda el `lead_type`
asociado.

- Cuándo migrar: cuando aparezca el primer tenant que cumpla **al menos
  uno** de estos criterios:
  - Tiene >1 `product_type` asignado y necesita formularios diferenciados.
  - El equipo de ventas pide diferenciar leads por línea de negocio.
- Cómo migrar (boceto): agregar `product_types.lead_type_id` y
  `product_types.appointment_type_id`. `site-settings` empieza a devolver
  un map `lead_form_schema_by_product_type: { [productTypeSlug]: schema[] }`
  además del default. El frontend, al saber el `product_type` del producto
  actual, escoge el schema correcto.
- El contrato del POST no cambia — el backend resuelve el tipo
  server-side a partir del `product_slug`.

Mientras eso no pase, mantenemos B.

---

## Referencias

- ADR del módulo CRM: `docs/mvp1/0015-crm-module.md`.
- ADR de tipos dinámicos (patrón base): `docs/mvp1/0014-product-types.md`.
- Backlog futuro CRM: `docs/mvp1/crm-future-suggestions.md`.
- Detalle de producto (donde vive el CTA del lead): `docs/integrations/public-product-detail.md`.
