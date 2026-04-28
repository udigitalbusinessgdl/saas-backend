# Guía de setup — flujo de ventas

Esta guía cubre todo lo que necesitas hacer **fuera del código** para probar el flujo de ventas end-to-end. El código ya está, lo que falta es generar credenciales y configurar.

---

## 1. Stripe — modo TEST primero

### 1.1 Crear cuenta de Stripe

1. Ir a [stripe.com](https://stripe.com) y crear cuenta. Para pruebas no necesitas verificación completa de identidad / KYC.
2. Idioma: español. País: México.
3. Saltar el onboarding del negocio si te lo pide (puedes completarlo después para activar live mode).

### 1.2 Sacar las claves API (modo TEST)

1. Dashboard → arriba a la derecha hay un toggle **"Test mode"**. Asegúrate que esté **ENCENDIDO** (background color amarillo).
2. Ir a **Developers → API keys** (o directamente https://dashboard.stripe.com/test/apikeys).
3. Ahí verás:
   - `Publishable key`: empieza con `pk_test_...` — copiable directamente.
   - `Secret key`: empieza con `sk_test_...` — debes hacer click en "Reveal test key" para verla. **Cópiala una sola vez** y guárdala en un password manager.

### 1.3 Configurar el webhook (modo TEST)

1. Dashboard → **Developers → Webhooks** → "Add endpoint" (o https://dashboard.stripe.com/test/webhooks).
2. **Endpoint URL**:
   - Si pruebas local: usa Stripe CLI (sección 1.4 abajo).
   - Si pruebas en staging/prod: `https://tu-dominio.com/api/webhooks/stripe/{tu_tenant_slug}` — ej. `https://admin.udigital.com/api/webhooks/stripe/pasteleria-america`.
3. **Events to send**: agrega exactamente estos dos:
   - `payment_intent.succeeded`
   - `payment_intent.payment_failed`
4. Add endpoint. Stripe te lleva al detalle del webhook.
5. Click en "Reveal" debajo de **Signing secret**. Copia el valor (`whsec_...`). Este es el `webhook_secret` que va al admin.

### 1.4 (Opcional, recomendado para dev local) Stripe CLI

Para que el webhook funcione localmente:

1. Instalar Stripe CLI: `scoop install stripe` (Windows) o `brew install stripe/stripe-cli/stripe` (Mac).
2. `stripe login`
3. `stripe listen --forward-to http://localhost:8000/api/webhooks/stripe/pasteleria-america`
4. La CLI te imprime un signing secret temporal (`whsec_...`). Úsalo en el admin → Stripe.

Mantén `stripe listen` corriendo en una terminal mientras pruebas. Verás los webhooks en tiempo real.

### 1.5 Tarjetas de prueba

Stripe da tarjetas que simulan distintos escenarios sin cobrar dinero real:

| Tarjeta | Resultado |
|---|---|
| `4242 4242 4242 4242` | Pago exitoso (siempre) |
| `4000 0000 0000 9995` | Pago rechazado por fondos insuficientes |
| `4000 0025 0000 3155` | Requiere autenticación 3D Secure |
| `4000 0000 0000 0002` | Generic decline |

Para todas: cualquier CVC de 3 dígitos, cualquier fecha futura, cualquier ZIP.

Lista completa: https://stripe.com/docs/testing#cards

### 1.6 Pasar a modo LIVE (después de probar)

Cuando todo funcione en TEST:

1. Apagar el toggle "Test mode" en el dashboard.
2. Sacar nuevas keys (`pk_live_...`, `sk_live_...`) en **Developers → API keys**.
3. Crear nuevo webhook (Developers → Webhooks) en modo live con la URL de producción.
4. Pegar las nuevas keys en el admin.
5. Activar la integración.

⚠ Las keys de test y live son distintas. Nunca mezcles.

---

## 2. SMTP del tenant

### 2.1 Si el tenant usa Hostinger (caso esperado)

1. Login en hPanel de Hostinger.
2. **Emails → Cuentas de email** → Crear cuenta nueva (ej. `pedidos@pasteleriaamerica.mx`).
3. En la lista de cuentas, click en la cuenta → "Configurar dispositivo".
4. Hostinger te muestra:
   - **SMTP host**: `smtp.hostinger.com`
   - **Puerto**: `587` (TLS) o `465` (SSL)
   - **Username**: `pedidos@pasteleriaamerica.mx`
   - **Password**: la que pusiste al crear la cuenta

### 2.2 Si el tenant usa Google Workspace

1. Necesitas activar "App passwords" en https://myaccount.google.com/apppasswords (requiere 2FA habilitada).
2. Generar app password para "Mail".
3. Configurar:
   - **SMTP host**: `smtp.gmail.com`
   - **Puerto**: `587` (TLS)
   - **Username**: el email completo
   - **Password**: la app password generada (NO la del Gmail)

Limit: 2000 emails/día por cuenta.

### 2.3 Si el tenant usa Office365

1. Habilitar "Authenticated SMTP" en Microsoft 365 admin (https://admin.microsoft.com).
2. Configurar:
   - **SMTP host**: `smtp.office365.com`
   - **Puerto**: `587` (TLS)
   - **Username**: el email completo
   - **Password**: la del usuario (o app password si tiene 2FA)

### 2.4 Configurar en el admin

1. Login en `/admin` como owner o admin del tenant.
2. Sidebar → **Integraciones** → **SMTP**.
3. Pegar todos los datos del paso 2.1, 2.2 o 2.3.
4. **Email de envío**: el mismo username (debe ser un email válido en ese dominio).
5. **Nombre de envío**: lo que verán los clientes en su bandeja, ej. "Pastelería América".
6. Marcar "Activar envío de correos".
7. **Guardar y validar conexión**: el sistema intenta SMTP handshake antes de aceptar. Si falla, te dice por qué (puerto bloqueado, credenciales mal, etc.).

---

## 3. Probar el flujo end-to-end

### 3.1 Prerequisitos

- Tenant tiene al menos 1 sucursal publicada (`/admin/locations`).
- Tenant tiene al menos 1 producto publicado con precio (`/admin/products`).
- Stripe configurado en `/admin/integrations/stripe` y **activo**.
- SMTP configurado en `/admin/integrations/smtp` y **activo**.

### 3.2 Crear un pedido (vía API, mientras frontend no esté listo)

```bash
curl -X POST https://tu-dominio.com/api/v1/orders \
  -H "Content-Type: application/json" \
  -H "X-Tenant-Slug: pasteleria-america" \
  -d '{
    "customer_email": "tu@correo.com",
    "customer_name": "Test Cliente",
    "customer_phone": "5551234567",
    "location_id": 1,
    "pickup_at": "2026-04-30T11:00:00Z",
    "items": [
      {"product_id": 1, "quantity": 2}
    ],
    "notes": "Sin chocolate"
  }'
```

Response:

```json
{
  "data": {
    "order_number": "PA-2026-000001",
    "total_cents": 50000,
    "currency": "MXN",
    "client_secret": "pi_xxx_secret_xxx"
  }
}
```

### 3.3 Confirmar pago con Stripe CLI (sin frontend)

```bash
# Trigger un pago exitoso
stripe trigger payment_intent.succeeded
```

Esto envía un webhook a tu app que:

1. Verifica firma.
2. Actualiza orden a `paid`.
3. Genera `pickup_code` (ej. `PA-X7K2QM`).
4. Envía email de confirmación al `customer_email` con el código.

### 3.4 Verificar

1. **Backend**: `/admin/orders` debe mostrar el pedido en estado "Pagado".
2. **Email**: revisa tu inbox. Debe llegar el correo con el código y los detalles.
3. **Dashboard del admin**: la card "Pedidos sin atender" debe mostrar el número actualizado.

### 3.5 Avanzar el pedido

Desde `/admin/orders/{id}`:

1. Click en "Marcar como Preparando".
2. Click en "Marcar como Listo para recoger" → cliente recibe segundo email.
3. Cliente llega físicamente a la sucursal con su código + nombre.
4. Empleado verifica → click en "Marcar como Entregado" → cliente recibe email de gracias.

---

## 4. Troubleshooting común

### "No se pudo conectar al SMTP"
- Verifica puerto (587 TLS, 465 SSL, 25 sin encriptar).
- Verifica que el password sea el de la cuenta de email, no el del cPanel/hosting.
- Si es Gmail/Office365, asegúrate de usar app password, no la password normal.
- Algunos hostings bloquean SMTP saliente del server por default. Pide a soporte que lo abran.

### "Secret key inválida" al guardar Stripe
- Asegúrate que la key empiece con `sk_test_` o `sk_live_`.
- Verifica que copiaste la key completa (sin espacios al inicio/final).
- Las keys de Stripe Connect (`rk_...`) NO funcionan en este flujo BYO.

### Webhook no llega al server
- Si pruebas local: necesitas Stripe CLI corriendo (`stripe listen`).
- Verifica que la URL configurada en Stripe sea exacta — incluyendo el slug del tenant.
- En Stripe → Webhooks → click en el endpoint → tab "Events" para ver intentos y respuesta del server.

### Webhook llega pero firma falla
- Asegúrate que el `webhook_secret` pegado en el admin sea el del **mismo endpoint** de Stripe (no de otro endpoint, no de otro tenant).
- Si rotaste el secret en Stripe, debes pegarlo de nuevo en el admin.

### "Tenant no tiene Stripe configurado"
- El tenant tiene creds guardadas pero `enabled = false`. Activar la integración desde `/admin/integrations/stripe`.

### Email enviado pero cae en spam
- Verifica SPF/DKIM en DNS del dominio del tenant. Hostinger los configura automáticamente para sus subdominios; si el tenant usa dominio custom apuntando a Hostinger, debe agregar los TXT records.
- El email "from_address" debe ser del dominio del tenant, no de gmail/yahoo (aunque uses SMTP de Gmail).

---

## 5. Checklist antes de pasar a producción

- [ ] Stripe en modo LIVE, no TEST.
- [ ] Webhook de Stripe en URL de producción (no `localhost`).
- [ ] SMTP del tenant validado y enviando emails reales.
- [ ] APP_KEY del backend en `.env` de hosting (NO en git).
- [ ] Backup del `.env` en password manager.
- [ ] Política de cancelación / reembolso publicada en el sitio público del tenant.
- [ ] Términos y condiciones + privacy policy publicados.
- [ ] Empleados de pickup entrenados: pedir código + nombre del cliente al entregar.
- [ ] Test con tarjeta REAL del founder (cantidad chica) para confirmar end-to-end.
- [ ] Test de refund manual desde Stripe dashboard (verificar que llega al cliente).
