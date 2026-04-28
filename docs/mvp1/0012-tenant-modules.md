# 0012 — Módulos habilitables por tenant

**Status**: aceptado · **Fecha**: 2026-04-27

## Contexto

El super-admin necesita controlar qué módulos del admin tiene disponibles
cada tenant. Casos típicos:
- Un tenant que paga el plan básico no debe ver "Integraciones".
- Un tenant que solo gestiona contenido editorial no necesita "Pedidos" ni
  "Promociones".
- Quitar un módulo del sidebar no es suficiente: las rutas también tienen
  que devolver 404 a quien intente entrar por URL directa, y la API pública
  debe respetar la decisión.

## Decisión

### Almacenamiento

Columna `tenants.enabled_modules` JSON. Array de slugs:

```json
["orders", "categories", "products", "users", "portal_settings", ...]
```

Migración incremental (`2026_04_27_000008_add_enabled_modules_to_tenants_table`)
agrega la columna y backfilla todos los tenants existentes con todos los
módulos habilitados.

### Catálogo

`config/modules.php` define:
- `core`: módulos NO desactivables (siempre disponibles): `dashboard`, `profile`.
- `modules`: catálogo plano `slug → { label, route_prefix }`.
- `groups`: agrupación visual usada en el form de tenant. No tiene impacto
  funcional — solo organiza checkboxes.

### Helper en el modelo

```php
$tenant->hasModule('orders');         // bool
$tenant->enabledModulesList();        // array filtrado contra catálogo
$tenant->syncModules($slugs);         // setter sanitizado
```

### Gating

**Middleware** `module:{slug}` registrado en `bootstrap/app.php`. Se aplica:
- En `routes/web.php` a cada bloque de rutas del módulo.
- En `routes/api.php` a cada endpoint público del módulo correspondiente.

Si el tenant no tiene el módulo:
- Web: lanza `NotFoundHttpException` → 404.
- API: devuelve `JsonResponse(['message' => 'Not found'], 404)`.

**Sidebar**: `resources/views/admin/layouts/app.blade.php` usa el helper
para ocultar items de módulos deshabilitados. El grupo "Portal" se oculta
si TODOS sus sub-items están deshabilitados.

### Política de "deshabilitar a sí mismo"

El super-admin puede desmarcar **cualquier** módulo, incluyendo "Usuarios"
del tenant que está editando. Si lo hace, el admin del tenant pierde
acceso al módulo de usuarios desde su propio admin — pero el super-admin
puede gestionar usuarios para ese tenant desde `/super-admin/*`.

Decisión consciente: super-admin tiene control total y la consecuencia es
predecible.

### Default al crear

Tenant nuevo: todos los módulos del catálogo habilitados. El super-admin
desmarca lo que no aplica.

## Por qué 404 y no 403

403 leakea la existencia del módulo al cliente. Un atacante podría
enumerar qué módulos tiene un tenant comparando 403 vs 404. Devolver
siempre 404 cuando no hay acceso (combinado con 404 cuando la ruta no
existe) hace ambos casos indistinguibles desde fuera.

## Por qué JSON y no tabla pivot

Pivot `tenant_modules(tenant_id, module_slug)` sería más relacional pero
implica:
- Migración adicional al agregar módulos nuevos al catálogo.
- JOIN extra al cargar el tenant (o un eager load que mete sutilezas).
- Más código para mantener el catálogo sincronizado con la BD.

JSON funciona porque:
- El catálogo es **chico** (~13 entradas) y crece despacio.
- La validación contra el catálogo es trivial con `Rule::in(...)`.
- Cargar `$tenant` ya trae `enabled_modules` sin queries extra.
- No hay queries cross-tenant del estilo "todos los tenants con módulo X".

Si en el futuro aparece esa necesidad, migrar a pivot es directo.

## Alternativas consideradas

- **Permisos por usuario** (Spatie/Bouncer). Resuelve un problema diferente
  — control de roles dentro de un tenant. Aquí el control es **por tenant**,
  no por user. Combinar ambos sería válido a futuro pero fuera de scope.
- **Sub-toggles por integración** (Stripe sí / SMTP sí). Diferido a fase 2.
  Hoy "Integraciones" es bloque único.

## Operativa

Para agregar un módulo nuevo:
1. Entrada en `config/modules.php`.
2. Asignación a un grupo en `config/modules.php`.
3. Aplicar middleware `module:{slug}` a sus rutas en `routes/web.php` y
   `routes/api.php`.
4. Migración separada para backfill de tenants existentes (no es
   automático — cada nuevo módulo debe documentar si los tenants existentes
   lo reciben encendido o apagado).
5. Item en el sidebar (`admin/layouts/app.blade.php`).
