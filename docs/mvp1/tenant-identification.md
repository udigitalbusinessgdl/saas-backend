# Tenant Identification — Contratos concretos

Este doc describe **cómo** se resuelve el tenant en cada superficie de la aplicación. Es contrato vinculante para backend y para el repo React.

---

## 1) Admin (`/admin/*`)

**Modelo: identificación por login.** Todos los tenants comparten el mismo path `/admin/*`. El tenant se identifica a partir del usuario autenticado.

### Flujo

1. Usuario abre `/admin/login` y autentica con email/password.
2. Backend busca `tenant_users.where('user_id', $user->id)`.
3. Si tiene exactamente 1 row: ese es su tenant. Se fija en sesión:
   `session()->put('tenant_id', $tenantUser->tenant_id)`.
4. Si tiene 0 rows y `is_super_admin = false`: error de login (cuenta sin tenant asociado).
5. Si tiene >1 rows en MVP: error de configuración (no soportado en MVP — log + fallback al primero o reject según política definida en sprint 1).
6. Si `is_super_admin = true`: se redirige a `/super-admin/tenants` para que elija tenant antes de operar como admin de un tenant específico.

### Middleware

```
IdentifyTenant
  ↓ (si la ruta es /admin/* y user logueado)
  ↓ lee session('tenant_id')
  ↓ resuelve $tenant = Tenant::find($id)
  ↓ guarda app()->instance('tenant', $tenant)

EnsureUserBelongsToTenant
  ↓ (después de IdentifyTenant)
  ↓ verifica tenant_users.where(user_id, tenant_id) existe
  ↓ si no: logout + redirect login
```

### Limitación aceptada

Un usuario regular pertenece a **un solo tenant**. Si Udigital necesita gestionar múltiples tenants, crea cuentas separadas o usa el modo super-admin. Si en el futuro un cliente único quiere gestionar varios tenants con un solo login, se agrega selector — fuera del MVP.

---

## 2) API pública (`/api/v1/*`)

**Modelo: header `X-Tenant-Slug` obligatorio.** El sitio React envía el slug del tenant en cada request. El valor está baked al build vía `VITE_TENANT_SLUG`.

### Contrato

| Header | Valor | Obligatorio |
|---|---|---|
| `X-Tenant-Slug` | string, ej. `pasteleria-america` | Sí, en todas las requests `/api/v1/*` |
| `Accept` | `application/json` | Sí |

### Comportamiento del backend

- Si el header **falta**: respuesta `400 Bad Request` con `{ "message": "Missing X-Tenant-Slug header" }`.
- Si el slug **no existe** en `tenants`: respuesta `404 Not Found` con `{ "message": "Tenant not found" }`. NO `403`, para no filtrar enumeración de tenants.
- Si el tenant existe pero `status != 'active'`: respuesta `503 Service Unavailable` con `{ "message": "Tenant is not active" }`.
- Si todo OK: se fija `app('tenant')` y la request procede normal.

### Middleware

```
IdentifyTenant (modo API)
  ↓ lee header X-Tenant-Slug
  ↓ resuelve $tenant = Tenant::where('slug', $slug)->where('status', 'active')->first()
  ↓ si no: 400/404/503 según falla
  ↓ guarda app()->instance('tenant', $tenant)
```

### Cambios en el repo React

Mínimos. En `http.ts` o el wrapper de fetch existente:

```ts
const tenantSlug = import.meta.env.VITE_TENANT_SLUG;
fetch(url, {
  headers: {
    'X-Tenant-Slug': tenantSlug,
    Accept: 'application/json',
  },
});
```

Cada deploy del repo React tiene `VITE_TENANT_SLUG` baked. Por tenant = un build.

### CORS

`config/cors.php` debe agregar `X-Tenant-Slug` a `allowed_headers`. Hoy solo permite `Content-Type, Accept, X-Requested-With`.

---

## 3) Super-admin (`/super-admin/*`)

**Modelo: selector de tenant en sesión.** El super-admin (equipo Udigital) entra al admin general, ve un dashboard de tenants, y al "entrar" a un tenant fija ese tenant en sesión. Desde ese momento, navegando a `/admin/*` opera como si fuera admin del tenant activo.

### Flujo

1. Super-admin entra a `/admin/login` (mismo login que cualquier admin).
2. Tras auth exitoso, si `is_super_admin = true`, se redirige a `/super-admin/tenants` (no a `/admin/dashboard`).
3. En `/super-admin/tenants` ve listado, puede crear/editar/suspender tenants.
4. Al hacer click "Operar como admin" en un tenant: `session()->put('impersonating_tenant_id', $tenant->id)` + redirect a `/admin/dashboard`.
5. Toda navegación posterior a `/admin/*` toma el tenant impersonado.
6. Banner persistente en `/admin/*` cuando está impersonando: "Operando como [Tenant] — [Salir]".
7. Click "Salir": se limpia `impersonating_tenant_id` y vuelve a `/super-admin/tenants`.

### Middleware comportamiento

```
IdentifyTenant
  ↓ si user es super_admin Y session('impersonating_tenant_id') existe:
  ↓   resolver tenant impersonado y fijarlo
  ↓ si user es super_admin Y la ruta es /super-admin/*:
  ↓   no fijar tenant (super-admin opera cross-tenant)
  ↓ si user NO es super_admin:
  ↓   resolver tenant desde tenant_users (flujo §1)
```

### Auditoría

Todas las operaciones que el super-admin ejecuta mientras impersona se registran en `audit_logs` con `user_id` del super-admin (no del tenant_admin) y un campo `meta.impersonating = true` para distinguirlas. Esto evita confusión: queda claro quién hizo qué.

---

## 4) Errores de configuración detectables

Casos que el sistema debe rechazar explícitamente:

| Caso | Comportamiento |
|---|---|
| Usuario sin `tenant_users` y sin `is_super_admin` | Login falla con mensaje "Cuenta sin tenant asociado, contactar a soporte." |
| Header `X-Tenant-Slug` con slug existente pero `tenant.status='suspended'` | 503 |
| Header `X-Tenant-Slug` con slug que parece válido pero el tenant está soft-deleted | 404 (tratado como inexistente) |
| Super-admin con `impersonating_tenant_id` apuntando a tenant borrado | Banner muestra error, redirect a `/super-admin/tenants` |
| Usuario regular con >1 row en `tenant_users` (no soportado en MVP) | Log de error + login falla con "Configuración inválida, contactar a soporte." |

---

## 5) Helper para acceso al tenant en código

```php
// disponible en todo el código
$tenant = tenant(); // = app('tenant') o null si no hay contexto

// en un Service o Controller
$products = Product::where('status', 'published')->get();
// el global scope automáticamente filtra por tenant_id = tenant()->id
```

Si una pieza de código necesita operar cross-tenant (ej. super-admin viendo audit globales):

```php
$allLogs = AuditLog::withoutGlobalScope(TenantScope::class)->get();
// uso explícito y rastreable en grep
```

---

## 6) Resumen de URLs y headers

| Superficie | URL | Identificación de tenant |
|---|---|---|
| Admin (cliente) | `/admin/*` | Sesión post-login |
| API pública | `/api/v1/*` | Header `X-Tenant-Slug` |
| Super-admin | `/super-admin/*` | No aplica (cross-tenant) |
| Admin durante impersonación | `/admin/*` | `session('impersonating_tenant_id')` |
