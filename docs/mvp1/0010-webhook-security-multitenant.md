# ADR 0010 — Seguridad de webhooks Stripe en multi-tenant

**Estado:** Aceptado
**Fecha:** 2026-04-27
**Autores:** Equipo Udigital

---

## Contexto

Cada tenant tiene su propia cuenta de Stripe (ver ADR 0009). Stripe envía
webhooks para notificar eventos de pago: `payment_intent.succeeded`, etc. Sin
un diseño correcto, este endpoint es vulnerable a:

1. **Spoofing.** Atacante envía POST a `/webhooks/stripe/{tenant}` con
   payload falso de "pago confirmado" → órdenes marcadas como pagadas sin haber
   recibido dinero.
2. **Replay.** Atacante captura un webhook real y lo reenvía → emails
   duplicados, refunds dobles.
3. **Cross-tenant.** Atacante envía webhook al endpoint del tenant B con
   datos de tenant A → consumir order_id de otro tenant para confirmaciones
   falsas.

## Decisión

### Endpoint por tenant en URL

`POST /api/webhooks/stripe/{tenant_slug}`

El slug en URL identifica al tenant. No hay middleware `tenant.header` (Stripe
no manda el header), pero el slug en URL identifica qué credenciales usar.

### Verificación de firma con webhook_secret del tenant

Cada tenant configura su propio webhook signing secret en su dashboard de
Stripe (`whsec_...`). Al recibir el POST:

1. Cargamos `webhook_secret` del tenant indicado en URL.
2. Llamamos `\Stripe\Webhook::constructEvent($payload, $sig_header, $secret)`.
3. Si la firma no matchea → 400, no procesamos.

Esto frena el spoofing: un atacante necesitaría el `webhook_secret` específico
del tenant, que solo Stripe y nosotros conocemos.

### Idempotencia con `processed_webhook_events`

Tabla con `(provider, event_id)` UNIQUE. Antes de procesar:

```php
ProcessedWebhookEvent::create(['event_id' => $event->id, ...]);
// → 23000 / 1062 si duplicate → skip
```

El INSERT con UNIQUE es atómico: si dos workers reciben el mismo retry
simultáneamente, solo uno gana. El otro recibe `Duplicate entry` y aborta.

Stripe puede entregar el mismo evento N veces (timeouts, retries, network
issues). Sin idempotencia: pagos confirmados N veces, emails duplicados,
refunds dobles. Crítico.

### Response codes

- `200 OK` → procesado exitosamente o duplicado (Stripe no retry-ea).
- `400 Bad Request` → firma inválida o tenant_slug inválido. No retry.
- `500 Server Error` → error transitorio (DB caída, etc.). Stripe retry-ea
  con backoff exponencial.

### Cross-tenant protection

Aunque el atacante envíe POST a `/webhooks/stripe/tenant-b` con payload de
tenant A:

1. Cargamos `webhook_secret` de tenant B.
2. Verificación de firma falla (la firma fue calculada con secret de tenant A
   o sin secret válido).
3. 400.

Adicionalmente, el `metadata.tenant_id` en el PaymentIntent se setea al crear
la orden y se compara: si no matchea, log y skip.

## Eventos manejados (MVP)

- `payment_intent.succeeded` → `OrderService::markPaid()` (genera pickup_code,
  envía email).
- `payment_intent.payment_failed` → `OrderService::markPaymentFailed()`.

Todos los demás eventos se ignoran silenciosamente (log info). Si en el futuro
necesitamos `charge.refunded` (refund vía Stripe dashboard), se agrega el case.

## Configuración del webhook por tenant

Cada tenant, en su Stripe Dashboard:

1. Webhooks → Add endpoint.
2. URL: `https://admin.udigital.com/api/webhooks/stripe/{tu_slug}`.
3. Events: `payment_intent.succeeded`, `payment_intent.payment_failed`.
4. Copiar el `Signing secret` que Stripe genera, pegarlo en el módulo
   Integraciones del admin → Stripe.

## Logging y monitoring

Todos los webhooks (válidos e inválidos) se loguean a Laravel log con:

- `tenant_slug`
- `event_id` (si pudimos parsear)
- `event_type`
- error si aplica

En sprint posterior: agregar dashboard simple en admin con histórico de
webhooks recibidos y alertas si fallan N veces seguidas.

## Out of scope

- Webhook secret rotation automática (por ahora manual desde Stripe + pegar nuevo).
- Webhook event replay desde el dashboard del admin.
- Encolado a queue para procesar webhooks (de momento sincrónico — pagos
  confirman en ms, no es problema; cuando crezca volumen, mover a queue).
