# Flujo de ventas — sugerencias para sprints posteriores

Decisiones que se difirieron explícitamente al planear el sprint de ventas.
Cada una con su disparador (cuándo deja de ser sugerencia y se vuelve obligatorio).

---

## 1. Lead time por producto

**Qué.** Columna `lead_time_hours` en `products` (default 0). En checkout, validar
que `pickup_at - now() >= max(items[*].lead_time_hours)`.

**Por qué.** Sin esto, un cliente puede ordenar un pastel custom para mañana 8am
cuando la pastelería necesita 24h de anticipación para producirlo. Resultado:
pedido aceptado que no se puede cumplir, mal trato al cliente, refund manual.

**Disparador.** Cuando un tenant pida poder configurar tiempos mínimos por
producto, o cuando llegue el primer "no pude entregarlo a tiempo" como caso
real.

---

## 2. Cupos por día y sucursal

**Qué.** Tabla `location_daily_capacity(location_id, weekday, max_orders)` o
similar. En checkout, validar `count(orders en mismo día/sucursal) < cap`.

**Por qué.** Sin esto, una sucursal con capacidad de 30 pedidos por día puede
recibir 200 si el sistema no bloquea. La pastelería se ve forzada a cancelar
y refund-ear masivamente, dañando la reputación.

**Disparador.** Primer fin de semana donde una sucursal reciba más pedidos de
los que pueda producir. O cuando un tenant lo pida activamente.

---

## 3. Verificación de email en pickup para pedidos de alto valor

**Qué.** Para pedidos sobre umbral configurable (ej. $1500 MXN), el empleado
pide al cliente leer los últimos N caracteres de su email como verificación
adicional.

**Por qué.** Pickup-only confía en código + nombre. Para pedidos chicos eso
es suficiente. Para pedidos grandes, agregar una capa más reduce el riesgo de
que un atacante con el código pueda recoger pedidos costosos haciéndose pasar
por el cliente real.

**Disparador.** Antes de aceptar pedidos sobre $1500 de forma habitual. O
después de cualquier incidente de pickup fraudulento.

**Implementación.** Es UI + SOP de empleado, no código backend complejo. La
vista del pedido en el admin debe mostrar (por ejemplo) "Verificar:
\*\*\*\*@gmail.com" en el panel de pickup.

---

## 4. Email de seguimiento post-entrega

**Qué.** Email opcional que se dispara cuando el pedido pasa a `picked_up`, con
un CTA real: pedir reseña, ofrecer cupón de retorno, encuesta NPS, o invitación
a seguir al tenant en redes.

**Por qué se difirió.** En el MVP existía un `OrderCompletedMail` genérico
("gracias por tu compra") que se eliminó porque no aportaba valor operativo —
el cliente ya se fue con su pedido y un correo de cortesía sin CTA es ruido.
El reemplazo correcto debe diseñarse desde cero alrededor de un objetivo de
negocio concreto, no como cierre de ciclo genérico.

**Disparador.** Cuando el tenant defina qué quiere lograr con ese contacto:
- Si quiere reseñas Google → CTA con link directo.
- Si quiere retención → cupón de descuento con expiración.
- Si quiere medir satisfacción → NPS de una pregunta.

Sin objetivo claro, no implementar.

**Implementación esperada.** Restaurar el side effect en
`OrderService::transition()` para `PickedUp`, nuevo mailable y template con el
CTA correspondiente, y posiblemente columna en `tenants` o `tenant_settings`
para que el tenant configure qué tipo de seguimiento quiere.

---

## 5. Welcome email con magic-link en lugar de password en plaintext

**Qué.** Reemplazar el correo de bienvenida actual (que incluye email +
password en texto) por un correo con un link de "establece tu contraseña"
que use el mismo flujo de password reset (token de un solo uso, expira a
60 min). El admin del tenant nunca ve la password en su buzón.

**Por qué.** Enviar passwords en texto plano por email tiene problemas
conocidos: queda en archivos del proveedor de correo, en backups del
cliente, en screenshots compartidos en chats internos, indexado si el
buzón está en un IMAP comprometido. El magic-link transfiere el secreto
al canal HTTPS y obliga a un cambio inmediato.

**Disparador.** Antes del primer cliente fuera de Pastelería América.
Para Pastelería América (cliente conocido, founder controla la cuenta) la
implementación actual es aceptable. A partir del segundo tenant onboarded
externamente, hacer el switch.

**Implementación esperada.** Reusar `Password::createToken($user)` y un
mailable nuevo `TenantWelcomeSetPasswordMail` con link a
`route('password.reset', ['token' => $token, 'email' => $user->email])`.
El correo deja de depender de `admin_password_mode` (siempre va sin
password). El super-admin sigue eligiendo modo: el modo "generate" se
puede mostrar en pantalla si lo necesita para troubleshooting interno,
pero NO se incluye en el correo.

---

## 6. Otros temas explícitamente fuera del MVP de ventas

- CFDI / factura electrónica (cliente factura manualmente fuera del sistema).
- Cancelación / refund self-service por el cliente (siempre vía admin).
- Suscripciones o pedidos recurrentes.
- Métodos de pago alternativos: OXXO voucher, SPEI (Stripe los soporta, agregar
  vale la pena para conversión MX cuando crezca volumen).
- Cupones / descuentos.
- Stripe Connect / comisión por transacción.
- App nativa para empleado de pickup (todo via web admin).
- Multi-currency (solo MXN).
- Notificación push al admin cuando entra un pedido nuevo (solo email al cliente).
