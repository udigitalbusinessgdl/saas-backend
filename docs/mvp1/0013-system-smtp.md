# 0013 — SMTP del SISTEMA (separado del SMTP por tenant)

**Status**: aceptado · **Fecha**: 2026-04-27

## Contexto

El sprint anterior implementó SMTP por tenant — cada tenant configura sus
propias credenciales en admin > Integraciones > SMTP, y el correo
transaccional del tenant (confirmación de pedido, etc.) sale desde ahí.

Surgieron dos casos donde **no aplica el SMTP del tenant**:

1. **Bienvenida al crear tenant nuevo.** El tenant aún no tiene SMTP
   configurado al momento de la creación — es lo primero que recibe.
2. **Password reset.** Para super-admin no hay tenant; para tenant user
   el SMTP del tenant podría no estar configurado o tener credenciales
   inválidas. Si el reset falla, el usuario queda sin acceso.

## Decisión

Existe **un mailer adicional**, el del SISTEMA (Udigital), separado del
SMTP por tenant.

### Configuración

El mailer del sistema es el `default` de Laravel (`MAIL_MAILER` en `.env`).
Se configuran las credenciales de Hostinger SMTP del dominio de Udigital:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=no-reply@udigital.mx
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=no-reply@udigital.mx
MAIL_FROM_NAME=Udigital
```

En desarrollo: `MAIL_MAILER=log` para que los correos queden en
`storage/logs` sin requerir SMTP real.

### Cuándo se usa cada uno

| Caso de uso                          | Mailer       | Mecanismo                          |
|--------------------------------------|--------------|------------------------------------|
| Bienvenida a admin de tenant nuevo   | SISTEMA      | `Mail::to(...)->send(...)`         |
| Password reset (todos los users)     | SISTEMA      | `User::sendPasswordResetNotification()` override |
| Confirmación de pedido               | TENANT       | `TenantMailer::send($tenant, ...)` |
| Pickup ready / actualizaciones order | TENANT       | `TenantMailer::send($tenant, ...)` |

`TenantMailer` (existente) hace runtime config swap para registrar un
mailer dinámico con las credenciales del tenant. Eso queda intacto.

### From address

El correo de bienvenida y el de password reset salen con
`MAIL_FROM_ADDRESS=no-reply@udigital.mx`. Para el cliente final del tenant
los correos transaccionales salen con el `from_address` del tenant (lo
configura él en su admin), no con el de Udigital.

### Por qué no usar el SMTP del tenant para password reset

Considerado: caer al SMTP del tenant para password reset de un tenant user,
con fallback al sistema si el SMTP del tenant falla.

Rechazado porque:
- Aumenta superficie de bugs (lógica de fallback, errores transitorios mal
  manejados, dependencia de credenciales que el tenant puede haber rotado
  sin avisar).
- Para password reset, lo último que queremos es que el correo no llegue.
  Un solo path desde la infra de Udigital es predecible y monitoreable.
- El usuario reconoce el dominio `udigital.mx` consistentemente para
  correos administrativos vs el dominio del tenant para correos
  transaccionales — separación cognitiva limpia.

## Operativa

- Las credenciales reales de SMTP NO van al `.env.example`. Solo placeholders
  + comentarios. Las creds reales van al `.env` del servidor en producción.
- En producción, la cuenta `no-reply@udigital.mx` debe estar configurada en
  Hostinger. Verificar SPF/DKIM del dominio para que los correos no caigan
  en spam.
- Si Hostinger limita el volumen y crece el número de tenants (>10),
  considerar migrar a un servicio transaccional dedicado (Resend / Postmark)
  registrado como deuda en `sales-future-suggestions.md` o aquí mismo.

## Tests

- `tests/Feature/SuperAdmin/TenantWelcomeMailTest.php` — verifica envío
  con/sin password según modo.
- `tests/Feature/Admin/PasswordResetTest.php` — verifica flow completo
  (request + reset).
