# ADR 0009 — Pasarela de pago: Stripe BYO keys

**Estado:** Aceptado
**Fecha:** 2026-04-27
**Autores:** Equipo Udigital

---

## Contexto

El SaaS de pastelerías necesita aceptar pagos online para el flujo de pickup.
Modelo de negocio actual: Saúl/Udigital cobra mensualidad fija al tenant, NO
toma comisión por transacción. Esto cambia drásticamente la arquitectura de la
integración de pagos.

Alternativas evaluadas:

1. **Stripe Connect** (Standard/Express/Custom). Requiere que Saúl actúe como
   plataforma con onboarding propio, recibe los fondos y los routea al tenant.
2. **BYO keys** ("bring your own"). Cada tenant pega sus propias credenciales
   de Stripe en el admin; los fondos van directo a su cuenta de Stripe; Saúl
   nunca toca dinero.
3. **PayPal Marketplace**. Similar a Stripe Connect pero con peor DX y menor
   conversión en MX.

## Decisión

**Stripe BYO keys**, sin Connect.

- Tenant configura `publishable_key`, `secret_key`, `webhook_secret` en el
  módulo de Integraciones del admin.
- Backend valida las keys contra Stripe API antes de aceptarlas
  (`accounts.retrieve`).
- Cliente paga con Stripe Elements en el frontend (no toca el server).
- Webhook por tenant: `/api/webhooks/stripe/{tenant_slug}` con verificación de
  firma usando el `webhook_secret` del tenant.
- Saúl nunca aparece en el flujo de pago. El cliente ve a la pastelería,
  no a Udigital.

## Razones

**Costo cero para Saúl.** No absorbe costos de transacción ni participa de
PCI compliance del tenant. Si en 12 meses el modelo cambia (Saúl quiere tomar
comisión), Stripe Connect Standard es retrofitting razonable — pero no se
hace ahora.

**PCI SAQ-A automático.** Como nunca pasa información de tarjeta por nuestro
server (Stripe Elements maneja todo client-side), el sistema queda en el nivel
más bajo de PCI. Casi cero compliance work.

**Tenant es dueño de su Stripe.** Ve su dashboard, sus reportes, sus refunds,
su KYC. Si suspende el SaaS de Saúl, sus pagos siguen funcionando independiente.

**MVP rápido.** Stripe Connect requiere onboarding hosted, manejo de KYC,
políticas de "fondos retenidos", customer support cuando algo va mal. Saltarlo
ahorra ~4 semanas de sprint.

## Estados de la orden

```
pending_payment ───┬──► paid ───► preparing ───► ready_for_pickup ───► picked_up
                   │
                   └──► payment_failed (Stripe error)

paid / preparing / ready_for_pickup ───► cancelled ───► refunded (admin)
```

Cada transición se registra en `order_status_history` con `user_id` (nullable
si fue webhook automático).

Refunds: solo admin con razón obligatoria. NO toca Stripe automáticamente
(decisión de Saúl: refunds en Stripe se hacen manualmente desde su dashboard
para evitar refunds accidentales). Solo cambia el estado a `refunded` en DB.

## Pickup code

Generado al confirmar pago, NO antes. Formato `{TENANT_PREFIX}-{6CHARS}`,
ej. `PA-X7K2QM`. Alfabeto sin O/0/I/1/L/l para evitar errores
orales/escritos. Empleado verifica código + nombre del cliente al entregar.

## IVA

Precios mostrados ya incluyen IVA (estándar MX consumidor final). Schema
guarda `subtotal_cents`, `tax_cents` (calculado al 16/116 del total), y
`total_cents`. Esto da reportes correctos sin alterar precio mostrado.

## Money

Integer en centavos siempre. NUNCA float. Stripe lo hace así nativamente.
Productos guardan `price` decimal en DB; al crear order_item se convierte a
centavos integer y se snapshotea ahí.

## Snapshots

`order_items` guarda `product_name_snapshot`, `product_slug_snapshot`,
`unit_price_cents` independientes del producto vivo. Si el tenant cambia
precio o borra el producto, el pedido histórico sigue siendo legible.

## Out of scope (ver `sales-future-suggestions.md`)

- Stripe Connect (cuando se sume comisión por transacción).
- Lead time por producto.
- Cupos por día/sucursal.
- OXXO/SPEI (agregar conversión MX en sprint posterior).
- CFDI / factura electrónica.
- Cancelación self-service por cliente.
