# ADR 0011 — Almacenamiento de credenciales por tenant

**Estado:** Aceptado
**Fecha:** 2026-04-27
**Autores:** Equipo Udigital

---

## Contexto

Cada tenant aporta dos juegos de credenciales sensibles:

1. **Stripe**: `publishable_key`, `secret_key`, `webhook_secret`.
2. **SMTP**: `host`, `username`, `password`, etc.

Estas credenciales NO pueden almacenarse en plain text. Si la DB se filtra,
todos los tenants quedan comprometidos (Stripe en modo live = movimiento de
dinero, SMTP = takeover de cuenta de email).

## Decisión

**Encriptación a nivel de columna usando Laravel `encrypted` cast (AES-256-GCM
con `APP_KEY`).**

```php
protected function casts(): array {
    return [
        'secret_key'     => 'encrypted',
        'webhook_secret' => 'encrypted',
        'password'       => 'encrypted',
    ];
}
```

Lectura/escritura es transparente al desarrollador: el cast cifra al guardar
y descifra al leer.

## Trade-offs aceptados

### Riesgo: rotación de APP_KEY

Si `APP_KEY` se pierde o se rota incorrectamente, **todas las credenciales
quedan inaccesibles** y hay que pedir a cada tenant que las re-suba.

**Mitigaciones:**

1. `APP_KEY` está fuera de git (en `.env` de hosting, nunca commiteado).
2. Backups del `.env` de Hostinger en password manager separado.
3. Antes de rotar `APP_KEY`, correr migration que descifre con la vieja y
   recifre con la nueva (Laravel ofrece `php artisan key:generate --show` y
   workflow documentado).
4. Documentar el procedimiento de rotación en runbook ops.

### Riesgo: leak de APP_KEY

Si un atacante obtiene `APP_KEY` y la DB, puede descifrar todo. Esto es el
threat model esperado de cualquier sistema de cifrado simétrico con clave
maestra.

**Mitigaciones:**

1. `APP_KEY` solo accesible por el proceso PHP del server, nunca expuesta a
   logs, error reports, ni clients.
2. Si se sospecha leak: rotar `APP_KEY`, invalidar todas las credenciales,
   pedir a cada tenant que las re-suba (notificación in-app).
3. Stripe permite revocar keys desde su dashboard (mitigation cliente-lado).

### Riesgo: insider con acceso a DB y APP_KEY

Saúl/Udigital con acceso a hosting puede descifrar todas las credenciales.
Para el MVP esto es aceptado: Saúl es el único operator y el modelo de
confianza ya asume su acceso.

## Validación al guardar

**Stripe**: hacer `accounts.retrieve()` con la `secret_key` antes de aceptar.
Si falla → no guardar, mostrar error al admin.

**SMTP**: hacer SMTP handshake (transport.start) con las creds antes de
aceptar. Si falla → no guardar, mostrar error.

Esto evita guardar creds erróneas que después rompen el checkout/email
silenciosamente.

`last_validated_at` se setea en cada validación exitosa.

## Out of scope

- KMS (AWS, GCP) o vault dedicado. Justificable cuando haya >50 tenants
  o requerimientos de compliance específicos.
- Encriptación per-tenant con keys derivadas (key derivation por tenant_id).
  Reduce blast radius si una key se compromete pero complica rotación.
- Auditoría a nivel de query sobre las columnas cifradas.

## Disparadores para revisar esto

- 50+ tenants en producción.
- Algún cliente con requisito de SOC 2 / ISO 27001.
- Incidente real de leak.
