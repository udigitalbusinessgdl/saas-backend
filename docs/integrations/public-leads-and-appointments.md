# Integración pública — Leads y Citas

Guía para implementar los formularios de captura en el **repo del sitio
público** (React). Documenta los contratos exactos, validaciones, errores y
casos de borde.

---

## Resumen

| Módulo | Endpoint | Throttle | Gating | Honeypot |
|---|---|---|---|---|
| Leads | `POST /api/v1/leads` | 5/min/IP | `module:leads` | sí |
| Citas | `POST /api/v1/appointments` | 5/min/IP | `module:appointments` | sí |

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
    "enabled_modules": ["orders", "leads", "appointments", "products", "..."]
  }
}
```

- Si `enabled_modules` incluye `"leads"` → renderizar el botón **CTA en la
  ficha de producto**.
- Si incluye `"appointments"` → renderizar la **sección/landing de
  agendamiento**.

Si el frontend ignora esto y muestra el CTA igual: el usuario podrá hacer
click pero recibirá `404` al hacer POST. Es defensivo en el backend pero la
UX correcta es ocultar el botón.

---

## 2. POST `/api/v1/leads`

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
  "website": ""
}
```

### Campos

| Campo | Tipo | Requerido | Notas |
|---|---|---|---|
| `product_slug` | string | sí | Slug del producto. Debe pertenecer al tenant y estar publicado. |
| `name` | string ≤200 | sí | |
| `email` | email ≤255 | sí | |
| `phone` | string ≤30 | sí | Sin formato impuesto. Solo se almacena. |
| `message` | string ≤1000 | no | Texto libre. |
| `website` | string ≤255 | **siempre vacío** | **Honeypot**. Ver sección dedicada abajo. |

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

**`422 Unprocessable Entity`**:
```json
{
  "message": "El email no tiene un formato válido.",
  "errors": {
    "email": ["El email no tiene un formato válido."],
    "phone": ["El teléfono es obligatorio."]
  }
}
```

**`404 Not Found`**: el tenant no tiene el módulo `leads` activo.
Solución: hacer el polling de `enabled_modules` ANTES de mostrar el CTA.

**`429 Too Many Requests`**: el cliente excedió 5 requests/min/IP.
Mostrar mensaje "espera un momento antes de reintentar".

---

## 3. POST `/api/v1/appointments`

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
  "website": ""
}
```

### Campos

| Campo | Tipo | Requerido | Notas |
|---|---|---|---|
| `name` | string ≤200 | sí | |
| `email` | email ≤255 | sí | |
| `phone` | string ≤30 | sí | |
| `topic` | string ≤300 | no | |
| `requested_at` | ISO 8601 datetime | sí | Debe ser **fecha futura**. NO valida disponibilidad real (eso requiere integración con calendar — fase posterior). |
| `website` | string ≤255 | **siempre vacío** | Honeypot. |

### Respuestas

**`201 Created`**:
```json
{
  "message": "Cita recibida. Te contactaremos para confirmar.",
  "data": { "id": 18 }
}
```

**`422`**: validación. El error más común es `requested_at must be after now`.

**`404`** / **`429`**: igual que leads.

---

## 4. Honeypot (importante)

Ambos endpoints tienen un campo `website` que **debe estar vacío** o
ausente. Si el frontend lo manda con cualquier valor:

- El backend responde `201` igual (mismo formato, parece exitoso).
- **No crea** el registro.
- **No envía** correos.

Esto detecta bots que llenan TODOS los campos automáticamente. La regla en
el frontend:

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

Si tu librería de forms (React Hook Form, Formik, etc.) requiere el campo
en el state, **manténlo siempre como string vacío**. Nunca lo bindings a
input visible.

---

## 5. Notificaciones por correo

Después de un POST exitoso (no honeypot), el backend dispara dos correos
en paralelo:
1. Aviso al admin del tenant.
2. Confirmación al cliente que envió el form.

Ambos via SMTP del tenant. Si el tenant aún no configuró su SMTP, los
correos NO se envían pero el registro SE CREA igual (fail-open). El cliente
no se entera de eso — el frontend muestra "recibimos tu solicitud" siempre
que la respuesta sea 2xx.

---

## 6. Ejemplo `fetch` listo para copiar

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
};

export async function submitLead(input: LeadInput): Promise<{ id: number }> {
  const res = await fetch(`${API_BASE}/api/v1/leads`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-Tenant-Slug': TENANT_SLUG,
    },
    body: JSON.stringify({ ...input, website: '' }),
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

---

## 7. Checklist de integración

- [ ] Cargar `GET /api/v1/site-settings` al iniciar la app.
- [ ] Ocultar el CTA del producto si `!enabled_modules.includes('leads')`.
- [ ] Ocultar la sección de citas si `!enabled_modules.includes('appointments')`.
- [ ] Incluir el campo `website` invisible (honeypot) en ambos forms.
- [ ] Manejar `422` mostrando errores junto a cada campo.
- [ ] Manejar `429` con mensaje de "espera un momento".
- [ ] Mostrar éxito al recibir `201` (independiente de si el correo se
  envió o no — el backend no expone esa info).
- [ ] **No** mostrar al cliente si el correo de confirmación falló.

---

## Referencias

- ADR del módulo: `docs/mvp1/0015-crm-module.md`.
- Backlog futuro: `docs/mvp1/crm-future-suggestions.md`.
