# Estrategia de testing — Pastelería América Backend

---

## Principios generales

- Los tests de integración (Feature) son el nivel principal de cobertura. Prueban el comportamiento real de la aplicación, no implementaciones internas.
- Los tests unitarios (Unit) son para lógica de negocio aislada en Services y helpers que no dependen de HTTP ni base de datos.
- No se mockea la base de datos en Feature tests; se usa SQLite en memoria o MySQL de testing con `RefreshDatabase`.
- El objetivo del MVP no es 100% de cobertura, sino cobertura de los flujos críticos de negocio.

---

## Setup de testing

```bash
# Ejecutar suite completa
php artisan test

# Con reporte de cobertura (requiere Xdebug o PCOV)
php artisan test --coverage

# Paralelo (más rápido en suites grandes)
php artisan test --parallel
```

Configuración en `phpunit.xml`:
- `<testsuite name="Unit">` → `tests/Unit/`
- `<testsuite name="Feature">` → `tests/Feature/`
- DB de testing: SQLite en memoria (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`) o MySQL de testing separado

---

## Nivel 1 — Tests unitarios (`tests/Unit/`)

**Qué se testea:** Clases de servicio, scopes de modelos, helpers, lógica de negocio sin dependencia de HTTP.

**Candidatos prioritarios:**

| Clase | Qué verificar |
|---|---|
| `ProductPrice` (modelo) | Que `is_current` sea único por producto al crear precio nuevo |
| `User` (modelo) | Que `isOwner()`, `isAdmin()`, `canPublish()` retornen correcto según rol |
| `ProductService` (si existe) | Lógica de cambio de precio activo |
| Scopes en `Product` | `scopePublished()` solo retorna status='published' |
| Scopes en `Promotion` | `scopeActive()` filtra correctamente |

**Ejemplo mínimo:**

```php
// tests/Unit/Models/UserTest.php
it('returns true for isOwner when role is owner', function () {
    $user = User::factory()->make(['role' => UserRole::Owner]);
    expect($user->isOwner())->toBeTrue();
});
```

---

## Nivel 2 — Tests de integración HTTP (`tests/Feature/`)

**Qué se testea:** Flujo completo de petición HTTP → validación → base de datos → respuesta. Usan `RefreshDatabase`.

### Admin — Autenticación

```
tests/Feature/Admin/AuthTest.php
```

| Caso | Verificación |
|---|---|
| Login con credenciales válidas | Redirige a dashboard, sesión activa |
| Login con credenciales inválidas | Retorna error, sin sesión |
| Acceso a ruta protegida sin sesión | Redirige a `/admin/login` |
| Logout | Sesión destruida, redirige a login |

### Admin — Productos

```
tests/Feature/Admin/ProductTest.php
```

| Caso | Verificación |
|---|---|
| Listar productos (admin autenticado) | Respuesta 200, contiene productos |
| Crear producto válido | 201/redirect, registro en DB |
| Crear producto sin campos requeridos | Errores de validación |
| Editar producto existente | Datos actualizados en DB |
| Eliminar producto (soft delete) | `deleted_at` set, no visible en listado |
| Restaurar producto eliminado | `deleted_at` null, visible de nuevo |
| Publicar producto | `status = 'published'` en DB |
| Archivar producto | `status = 'archived'` en DB |
| Viewer intenta publicar | Respuesta 403 |
| Editor intenta eliminar | Respuesta 403 |

### Admin — Categorías

```
tests/Feature/Admin/CategoryTest.php
```

Misma cobertura que productos: CRUD, estados, soft delete, restricciones por rol.

### Admin — Precios

```
tests/Feature/Admin/ProductPriceTest.php
```

| Caso | Verificación |
|---|---|
| Agregar precio nuevo a producto | Nuevo registro en `product_prices`, `is_current = true` |
| Al agregar precio, el anterior queda `is_current = false` | Solo un precio activo por producto |
| Precio con `sale_amount` negativo | Error de validación |
| Viewer intenta agregar precio | 403 |

### Admin — Media

```
tests/Feature/Admin/MediaTest.php
```

| Caso | Verificación |
|---|---|
| Subir imagen válida | Registro en `media_assets`, archivo en storage |
| Subir archivo no permitido (ej. .exe) | Error de validación |
| Adjuntar media a producto | Registro en `mediables` |
| Desadjuntar media de producto | Registro eliminado de `mediables` |
| Eliminar media del sistema | Soft delete en DB, archivo en storage (según política) |

### Admin — Promociones

```
tests/Feature/Admin/PromotionTest.php
```

CRUD, estados, soft delete, restricciones de rol. Verificar asociación de productos a la promoción.

### API Pública

```
tests/Feature/Api/Public/ProductApiImagesTest.php
tests/Feature/Api/Public/PromotionApiTest.php
tests/Feature/Api/Public/LocationApiTest.php
tests/Feature/Api/Public/SiteSettingsApiTest.php
tests/Feature/Api/Public/GalleryApiTest.php
```

| Caso | Verificación |
|---|---|
| GET `/api/v1/products` | 200, JSON válido, solo productos publicados, incluye `images[]` |
| GET `/api/v1/products/{slug}` válido | 200, datos del producto |
| GET `/api/v1/products/{slug}` inexistente | 404 |
| GET `/api/v1/products` con producto archivado | No aparece en respuesta |
| GET `/api/v1/categories` | 200, JSON, solo categorías activas |
| GET `/api/v1/promotions` | 200, JSON, solo promociones activas |
| GET `/api/v1/locations` | 200, JSON, solo sucursales publicadas |
| GET `/api/v1/site-settings` | 200, JSON, estructura estable de contacto/redes/flags |
| GET `/api/v1/galleries` | 200, JSON, solo galerías publicadas con items |
| API retorna precio actual (`is_current = true`) | El campo precio en respuesta es el actual |

---

## Orden de prioridad de cobertura

Para el MVP, implementar en este orden:

1. **Auth admin** — sin esto, nada funciona
2. **API pública (smoke test)** — el sitio React depende de esto
3. **CRUD productos** — módulo principal del negocio
4. **Precios** — lógica crítica con el flag `is_current`
5. **Media** — integración con R2 (mockear el disco en tests)
6. **CRUD categorías**
7. **CRUD promociones**
8. **Roles y autorización** — verificar 403 en acciones prohibidas por rol

---

## Edge cases críticos

Estos casos deben tener test explícito porque son propensos a regresión:

**Precios:**
- Crear un segundo precio cuando ya existe uno activo: el primero debe quedar `is_current = false`
- Eliminar (soft delete) el precio actual: definir comportamiento esperado (¿qué precio queda activo?)

**Soft delete:**
- Un producto eliminado no debe aparecer en la API pública
- Un producto eliminado no debe aparecer en el listado admin por defecto (solo si se filtra con trashed)
- Restaurar un producto eliminado lo debe hacer visible nuevamente

**Autorización:**
- Un `viewer` no debe poder crear, editar, publicar ni eliminar ningún recurso
- Un `editor` no debe poder publicar ni eliminar
- Un `admin` puede todo excepto acciones de owner (ej. ver `cost_amount`)
- Rutas de API pública no deben requerir autenticación

**Media:**
- Subir un archivo mayor al límite permitido debe retornar error 422
- Intentar acceder a una imagen con URL directa de R2 desde un test no debe fallar por configuración

---

## Smoke test mínimo (antes de cada deploy)

El smoke test valida que la aplicación arranca y sus flujos principales responden. Marcar con `@group smoke`:

```php
#[Group('smoke')]
it('admin login page returns 200', function () {
    $this->get('/admin/login')->assertOk();
});

#[Group('smoke')]
it('api products endpoint returns 200', function () {
    $this->getJson('/api/v1/products')->assertOk();
});

#[Group('smoke')]
it('api categories endpoint returns 200', function () {
    $this->getJson('/api/v1/categories')->assertOk();
});

#[Group('smoke')]
it('authenticated admin can access dashboard', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
});
```

Ejecutar smoke test:

```bash
php artisan test --group=smoke
```

---

## Testing de media con Cloudflare R2

En tests, no conectar al bucket R2 real. Usar el driver `fake` de Laravel Storage:

```php
// En setUp() del test o en el test mismo
Storage::fake('r2');

// El archivo se guarda en memoria, no en R2
$response = $this->actingAs($admin)->post('/admin/media', [
    'file' => UploadedFile::fake()->image('producto.jpg'),
]);

Storage::disk('r2')->assertExists('productos/producto.jpg');
```

---

## Convenciones de testing

- Usar Pest PHP (si se adopta) o PHPUnit nativo con clases estándar
- Nombres de tests en español o inglés, consistentes dentro del archivo
- Un `it()` o método de test por caso; no agrupar múltiples assertions en un solo test cuando representan flujos distintos
- Factories para todos los modelos; nunca insertar datos directamente con `DB::insert` en tests
- `RefreshDatabase` en todos los Feature tests para garantizar aislamiento
- No testear la implementación interna de Eloquent (ej. que `save()` fue llamado); testear el resultado observable (registro en DB)
