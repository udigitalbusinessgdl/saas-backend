# Estructura del proyecto — Backend Laravel

Descripción de capas, responsabilidades y convenciones del monolito Laravel que sirve el panel admin (Blade + Tailwind) y la API pública JSON.

---

## Mapa de directorios

```
backend/
├── app/
│   ├── Enums/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   └── Api/V1/Public/
│   │   └── Requests/
│   ├── Models/
│   ├── Policies/
│   ├── Providers/
│   └── Services/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── docs/
│   ├── adr/
│   └── *.md
├── lang/es/
├── public/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
│       ├── admin/
│       └── components/
├── routes/
│   ├── api.php
│   └── web.php
├── storage/
└── tests/
    ├── Feature/
    └── Unit/
```

---

## Capas y responsabilidades

### `app/Enums/`

Enums PHP 8.1+ para valores controlados. No son ENUMs de base de datos (ver ADR 0002); la validación de valores se hace en la capa de aplicación.

```
UserRole.php       # owner | admin | editor | viewer
```

Uso en modelos: `protected $casts = ['role' => UserRole::class]`.

---

### `app/Http/Controllers/Admin/`

**Responsabilidad:** Manejar peticiones HTTP del panel admin. Retornan respuestas Blade (vistas renderizadas). Usan sesión Laravel para autenticación.

**Convenciones:**
- Un controller por recurso principal
- Los métodos siguen nomenclatura RESTful estándar: `index`, `create`, `store`, `edit`, `update`, `destroy`
- Transiciones de estado como métodos adicionales: `publish`, `archive`, `restore`
- No contienen lógica de negocio compleja; delegan a Services
- Usan Form Requests para validación de input

```
Admin/
├── AuthController.php          # login, logout
├── DashboardController.php     # index con métricas
├── ProductCategoryController.php
├── ProductController.php
├── ProductPriceController.php  # index, store (historial de precios)
├── ProductMediaController.php  # index, attach, detach
├── MediaController.php         # Biblioteca de medios global
└── PromotionController.php
```

---

### `app/Http/Controllers/Api/V1/Public/`

**Responsabilidad:** Servir la API pública JSON que consume el sitio React. Sin autenticación. Solo datos publicados. Solo métodos GET.

**Convenciones:**
- Solo expone recursos publicados (status = 'published' / is_active = true)
- Respuestas en JSON via `response()->json()` o API Resources
- Sin paginación compleja en MVP; parámetros de filtro básicos si aplica
- Prefijo de ruta: `/api/v1/`

```
Api/V1/Public/
├── ProductController.php     # index (listado), show (por slug)
├── CategoryController.php    # index
└── PromotionController.php   # index
```

---

### `app/Http/Requests/`

**Responsabilidad:** Validación y autorización de input de formularios admin. Los Form Requests centralizan las reglas de validación y mantienen los controllers limpios.

**Convenciones:**
- Un Request por operación o por recurso si las reglas son similares
- El método `authorize()` verifica roles via Policies cuando aplica
- Los mensajes de error deben usar `lang/es/validation.php`

---

### `app/Models/`

**Responsabilidad:** Representación de entidades de base de datos. Definen relaciones Eloquent, casts, scopes y soft deletes.

**Convenciones:**
- Soft delete (`SoftDeletes` trait) obligatorio en entidades operativas: Product, ProductCategory, Promotion, MediaAsset, ProductPrice
- Relaciones siempre definidas en ambas direcciones cuando aplica
- Scopes nombrados: `scopePublished()`, `scopeActive()`
- El campo `lang_code` en tablas de traducción usa BCP-47 (ej. `es`, `en`, `es-MX`)

```
Models/
├── User.php                        # Con rol enum y helpers: isOwner(), isAdmin()
├── Product.php                     # hasMany translations, prices; morphToMany media
├── ProductTranslation.php
├── ProductCategory.php
├── ProductCategoryTranslation.php
├── ProductPrice.php                # is_current flag, soft delete
├── MediaAsset.php                  # Archivos en R2
├── Promotion.php                   # hasMany translations, belongsToMany products
├── PromotionTranslation.php
└── PromotionProduct.php            # Pivot con campos adicionales si aplica
```

**Relación de media (polimórfica):**
```php
// En Product o Promotion:
public function media(): MorphToMany
{
    return $this->morphToMany(MediaAsset::class, 'mediable');
}
```

---

### `app/Policies/`

**Responsabilidad:** Autorización granular por rol. Cada Policy mapea a un Modelo y define qué roles pueden ejecutar cada acción.

**Jerarquía de roles:**
- `owner`: acceso total, incluyendo precios de costo
- `admin`: acceso total excepto configuración de propietario
- `editor`: crear y editar, no puede publicar ni eliminar
- `viewer`: solo lectura

Las Policies se registran en `AuthServiceProvider` y se aplican en controllers via `$this->authorize()` o en Form Requests via `authorize()`.

---

### `app/Services/`

**Responsabilidad:** Lógica de negocio que no pertenece a un controller ni a un modelo. Clases de servicio puras, sin dependencia de la capa HTTP.

Ejemplos de candidatos a Service:
- Lógica de cambio de precio activo (desactivar `is_current` anterior, crear nuevo)
- Subida y registro de archivos a R2
- Transiciones de estado de productos/promociones con validaciones

**Convención:** Los services se inyectan en controllers via constructor o method injection de Laravel.

---

### `database/migrations/`

24 migraciones ordenadas cronológicamente. Las primeras tres son migraciones estándar de Laravel. Las del proyecto inician el `2026_04_17_*`.

**Convención estricta:** nunca modificar una migración ya ejecutada en producción. Siempre crear una nueva migración para cambios de esquema.

---

### `database/seeders/`

**Responsabilidad:** Datos iniciales (usuario owner, categorías base) y datos de prueba para desarrollo y testing.

**Convención:**
- `DatabaseSeeder` orquesta el orden de ejecución
- Seeders de testing usan factories
- Seeders de producción solo crean el usuario owner inicial y configuración base

---

### `database/factories/`

**Responsabilidad:** Generación de datos falsos para testing. Usan Faker con locale `es_MX`.

---

### `resources/views/admin/`

**Responsabilidad:** Plantillas Blade del panel admin. Usan Tailwind CSS vía clases directas.

**Estructura:**
```
views/
├── admin/
│   ├── layouts/app.blade.php    # Layout base: nav, sidebar, flash messages
│   ├── auth/login.blade.php
│   ├── dashboard/index.blade.php
│   ├── categories/              # index, create, edit
│   ├── products/                # index, create, edit, prices, media
│   ├── media/                   # index (biblioteca global)
│   └── promotions/              # index, create, edit, show
└── components/admin/            # Componentes Blade reutilizables
```

**Convención:** Todos los textos en vistas usan `__('admin.clave')` para soportar internacionalización futura.

---

### `lang/es/`

Diccionario en español para el admin UI. Archivos PHP con arrays asociativos.

```
lang/es/
├── auth.php          # Mensajes de autenticación
├── validation.php    # Mensajes de validación de formularios
├── passwords.php     # Mensajes de reset de contraseña
└── admin.php         # Textos propios del panel admin
```

---

### `routes/web.php`

Rutas del panel admin. Todas bajo el prefijo `/admin`. El grupo `auth` protege las rutas que requieren sesión activa. Solo accesibles vía navegador con sesión válida.

---

### `routes/api.php`

Rutas de la API pública JSON. Prefijo `/api/v1/`. Sin middleware de autenticación. Solo endpoints GET que retornan datos publicados.

---

### `tests/Feature/`

Tests de integración HTTP. Prueban el flujo completo: request HTTP → controller → base de datos → response.

**Estructura sugerida:**
```
tests/Feature/
├── Admin/
│   ├── AuthTest.php
│   ├── ProductTest.php
│   ├── CategoryTest.php
│   ├── PromotionTest.php
│   └── MediaTest.php
└── Api/
    ├── ProductApiTest.php
    ├── CategoryApiTest.php
    └── PromotionApiTest.php
```

---

### `tests/Unit/`

Tests unitarios de clases aisladas: Services, modelos (scopes, relaciones), helpers.

---

### `docs/`

Documentación técnica del proyecto.

```
docs/
├── adr/                        # Architecture Decision Records
│   ├── 0001-laravel-monolith.md
│   ├── 0002-mysql-over-postgres.md
│   ├── 0003-r2-storage.md
│   ├── 0004-simple-pricing-model.md
│   ├── 0005-react-public-laravel-admin.md
│   └── 0006-tailwind-admin-ui.md
├── schema-notes.md             # Decisiones detalladas del esquema DB
├── project-structure.md        # Este archivo
├── deployment-notes.md         # Guía de despliegue en producción
└── testing-strategy.md         # Estrategia de testing
```

---

## Flujo de una petición admin típica

```
Navegador
  → POST /admin/products/{id} (con sesión válida)
  → Middleware auth (verifica sesión)
  → routes/web.php → ProductController@update
  → UpdateProductRequest@authorize() (verifica rol)
  → UpdateProductRequest@rules() (valida input)
  → ProductController delega a ProductService si lógica compleja
  → Eloquent actualiza Product en MySQL
  → AuditLog registra la acción
  → redirect()->back()->with('success', __('admin.product.updated'))
  → Blade renderiza flash message
```

## Flujo de una petición API pública típica

```
React (sitio público)
  → GET /api/v1/products
  → routes/api.php → ProductController@index
  → Query Eloquent: Product::published()->with(['currentPrice', 'esTranslation', 'media'])
  → JSON response con colección de productos
```
