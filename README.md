# Pastelería América — Backend / Panel Admin

Sistema de gestión de contenido para Pastelería América. Monolito Laravel 13 que sirve tanto el panel de administración (Blade + Tailwind CSS) como la API pública JSON consumida por el sitio React.

---

## Stack

| Capa | Tecnología |
|---|---|
| Framework | Laravel 13 (PHP 8.3) |
| Admin UI | Blade + Tailwind CSS |
| Base de datos | MySQL 8 |
| Storage | Cloudflare R2 (driver S3-compatible) |
| Colas / Caché / Sesiones | Database driver |
| Testing | PHPUnit 12 |
| Linting | Laravel Pint |

El sitio público es una SPA React 18 independiente (`../pasteler-a-am-rica-digital/`) que consume la API pública JSON de este backend.

---

## Requisitos de entorno

- PHP 8.3+ con extensiones: `pdo_mysql`, `fileinfo`, `gd`, `mbstring`, `xml`, `curl`
- Composer 2.x
- MySQL 8.0+
- Node.js 20+ / npm (compilación de assets Tailwind del admin)
- Cuenta Cloudflare con bucket R2 activo (para media en producción)

---

## Instalación local

```bash
# 1. Instalar dependencias PHP y JS
cd backend/
composer install
npm install

# 2. Configurar entorno
cp .env.example .env
php artisan key:generate

# 3. Crear base de datos MySQL
mysql -u root -p -e "CREATE DATABASE pastelerias_america CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Ejecutar migraciones y seeders
php artisan migrate --seed

# 5. Compilar assets Tailwind del admin
npm run build

# 6. Levantar servidor local
php artisan serve
```

Panel admin disponible en `http://localhost:8000/admin/login`.

Para desarrollo con hot-reload, worker de colas y logs en tiempo real:

```bash
composer dev
# Ejecuta en paralelo:
#   php artisan serve
#   php artisan queue:work
#   php artisan pail
#   npm run dev
```

---

## Variables de entorno principales

Todas las variables disponibles en `.env.example`. Las críticas:

```dotenv
APP_NAME="Pastelería América"
APP_ENV=local
APP_URL=http://localhost:8000
APP_LOCALE=es
APP_TIMEZONE=America/Mexico_City

# Base de datos MySQL
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pastelerias_america
DB_USERNAME=root
DB_PASSWORD=

# Cloudflare R2 — obtener en Cloudflare > R2 > Manage R2 API Tokens
FILESYSTEM_DISK=r2
R2_ACCESS_KEY_ID=
R2_SECRET_ACCESS_KEY=
R2_BUCKET=backend-saas
R2_ENDPOINT=https://<ACCOUNT_ID>.r2.cloudflarestorage.com
R2_URL=https://<DOMINIO_PUBLICO_DEL_BUCKET>
R2_ROOT=clients/pasteleria-america
R2_PUBLIC_PREFIX=backend-saas/clients/pasteleria-america
```

Para desarrollo local sin R2, usar `FILESYSTEM_DISK=local`. Los archivos se guardarán en `storage/app/public/` y se requiere `php artisan storage:link`.

---

## Configuración de MySQL

```sql
-- Crear base de datos (utf8mb4 es obligatorio para acentos y caracteres especiales)
CREATE DATABASE pastelerias_america
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- Usuario dedicado (recomendado en producción)
CREATE USER 'pastelerias'@'localhost' IDENTIFIED BY 'contraseña_segura';
GRANT ALL PRIVILEGES ON pastelerias_america.* TO 'pastelerias'@'localhost';
FLUSH PRIVILEGES;
```

---

## Configuración de Cloudflare R2

1. Cloudflare Dashboard > R2 > Crear bucket `backend-saas`
2. **Manage R2 API Tokens** > crear token con permisos `Object Read & Write`
3. Copiar `Access Key ID`, `Secret Access Key` y el Account ID
4. Para URLs públicas: configurar dominio personalizado en el bucket, o habilitar el acceso público via `.r2.dev`
5. El bucket debe ser accesible públicamente para que las imágenes se vean en el navegador
6. Configurar las variables `R2_*` en `.env`

El driver en `config/filesystems.php` usa `use_path_style_endpoint = true`, que es requerido por R2.

---

## Comandos de migración y seed

```bash
# Migrar (primera vez o entorno limpio)
php artisan migrate

# Migrar con seed (datos de prueba)
php artisan migrate --seed

# Reset completo: destruye y recrea toda la BD
php artisan migrate:fresh --seed

# Solo ejecutar seeders (sin migrar)
php artisan db:seed

# Seeder específico
php artisan db:seed --class=ProductSeeder
```

---

## Comandos de test

```bash
# Suite completa
composer test
# equivale a: php artisan test

# Solo tests unitarios
php artisan test --testsuite=Unit

# Solo feature tests
php artisan test --testsuite=Feature

# Test específico por clase o método
php artisan test --filter=ProductControllerTest

# Smoke test mínimo de admin (ver docs/testing-strategy.md)
php artisan test --group=smoke

# Con reporte de cobertura (requiere Xdebug o PCOV)
php artisan test --coverage
```

---

## Estructura general del proyecto

Ver [`docs/project-structure.md`](docs/project-structure.md) para descripción detallada por capa.

```
backend/
├── app/
│   ├── Enums/                   # Enums PHP 8.1+ (UserRole, estados)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/           # Panel admin — responden con Blade
│   │   │   └── Api/V1/Public/   # API pública — responden JSON
│   │   └── Requests/            # Form Requests (validación de input)
│   ├── Models/                  # Eloquent models con relaciones
│   ├── Policies/                # Autorización por rol
│   ├── Providers/               # AppServiceProvider y bootstrapping
│   └── Services/                # Lógica de negocio extraída de controllers
├── database/
│   ├── migrations/              # 24+ migraciones ordenadas cronológicamente
│   ├── factories/               # Factories para testing
│   └── seeders/                 # Datos iniciales y de prueba
├── docs/                        # Documentación técnica
│   ├── adr/                     # Architecture Decision Records
│   ├── schema-notes.md          # Notas detalladas de esquema y decisiones DB
│   ├── project-structure.md     # Descripción de capas y responsabilidades
│   ├── deployment-notes.md      # Guía de despliegue en producción
│   └── testing-strategy.md      # Estrategia y convenciones de testing
├── lang/es/                     # Diccionario español (admin UI)
├── resources/
│   ├── css/                     # Tailwind CSS (compilado por Vite)
│   └── views/admin/             # Plantillas Blade del panel admin
├── routes/
│   ├── web.php                  # Rutas admin (sesión + Blade)
│   └── api.php                  # Rutas API pública (JSON, prefijo /api/v1)
└── tests/
    ├── Feature/                 # Tests HTTP e integración por módulo
    └── Unit/                    # Tests unitarios de servicios y modelos
```

---

## Rutas principales

### Panel Admin (Blade + sesión Laravel)

| Método | URI | Descripción |
|---|---|---|
| GET | `/admin/login` | Formulario de login |
| GET | `/admin/dashboard` | Dashboard con métricas |
| GET/POST | `/admin/categories` | Listado y creación de categorías |
| GET/PUT/DELETE | `/admin/categories/{id}/edit` | Edición y eliminación |
| POST | `/admin/categories/{id}/publish` | Publicar categoría |
| POST | `/admin/categories/{id}/archive` | Archivar categoría |
| POST | `/admin/categories/{id}/restore` | Restaurar (soft delete) |
| GET/POST | `/admin/products` | Listado y creación de productos |
| GET/PUT/DELETE | `/admin/products/{id}/edit` | Edición y eliminación |
| POST | `/admin/products/{id}/publish\|archive\|restore` | Transiciones de estado |
| GET/POST | `/admin/products/{id}/prices` | Historial de precios |
| GET/POST/DELETE | `/admin/products/{id}/media` | Media asociada al producto |
| GET/POST/DELETE | `/admin/media` | Biblioteca de medios global |
| GET/POST | `/admin/promotions` | Listado y creación de promociones |
| GET/PUT/DELETE | `/admin/promotions/{id}/edit` | Edición y eliminación |
| POST | `/admin/promotions/{id}/publish\|archive\|restore` | Transiciones de estado |
| GET/POST | `/admin/locations` | Listado y creación de sucursales |
| GET/PUT/DELETE | `/admin/locations/{id}/edit` | Edición y eliminación |
| POST | `/admin/locations/{id}/publish\|archive\|restore` | Transiciones de estado |
| GET/POST | `/admin/galleries` | Listado y creación de galerías |
| GET | `/admin/galleries/{id}` | Detalle de galería + gestión de items |
| GET/PUT/DELETE | `/admin/galleries/{id}/edit` | Edición y eliminación |
| POST | `/admin/galleries/{id}/publish\|archive\|restore` | Transiciones de estado |
| GET/PUT | `/admin/settings` | Configuración global del sitio |

### API Pública (JSON, sin autenticación)

Contrato canónico: `/api/v1/*`. Sin prefijo `/public/`.

| Método | URI | Descripción |
|---|---|---|
| GET | `/api/v1/products` | Productos publicados |
| GET | `/api/v1/products/{slug}` | Detalle de producto por slug |
| GET | `/api/v1/categories` | Categorías publicadas |
| GET | `/api/v1/promotions` | Promociones activas (order: priority DESC, start_at DESC) |
| GET | `/api/v1/locations` | Sucursales publicadas |
| GET | `/api/v1/site-settings` | Contacto/redes/flags de visibilidad |
| GET | `/api/v1/galleries` | Galerías publicadas con items |
| GET | `/api/v1/galleries/{slug}` | Galería publicada por slug |

---

## Flujo básico de desarrollo

**Nueva funcionalidad admin:**
1. Migración → Modelo → Controller en `Admin/` → Vista Blade → Ruta en `web.php`
2. Agregar Policy si la acción está sujeta a roles
3. Agregar claves de traducción en `lang/es/admin.php`

**Nueva funcionalidad API pública:**
1. Controller en `Api/V1/Public/` → API Resource si aplica → Ruta en `api.php`

**Cambios de esquema:**
- Siempre vía migración nueva; nunca editar migraciones ya ejecutadas

**Estilos Tailwind:**
- Usar clases directamente en Blade; compilar con `npm run build` o `npm run dev`

---

## Notas de despliegue

Ver [`docs/deployment-notes.md`](docs/deployment-notes.md) para la guía completa.

El backend se despliega en `admin.pasteleriaamerica.mx`. La API pública queda en `admin.pasteleriaamerica.mx/api/v1/` y el sitio React apunta a esa base URL.

```bash
# Comandos esenciales post-deploy
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force
```

---

## Módulos MVP (implementados)

- [x] Autenticación admin con sesión Laravel
- [x] Sistema de roles: owner, admin, editor, viewer
- [x] CRUD categorías de productos con estados y soft delete
- [x] CRUD productos con traducciones (es), estados y soft delete
- [x] Historial de precios por producto (precio actual con flag `is_current`)
- [x] Biblioteca de medios en Cloudflare R2
- [x] Asociación de medios a productos (relación polimórfica)
- [x] CRUD promociones con estados y soft delete
- [x] CRUD sucursales con estados y soft delete
- [x] CRUD galerías + items con estados y soft delete
- [x] Configuración global del sitio (contacto + redes)
- [x] Dashboard con métricas básicas
- [x] API pública JSON (productos, categorías, promociones, sucursales, site-settings, galerías)
- [x] Audit log de acciones admin con snapshots JSON

## Módulos futuros (schema listo, sin UI)

- [ ] Videos embebidos
- [ ] Blog / Noticias
- [ ] Testimonios
- [ ] CMS bloques de página
- [ ] Soporte multiidioma en admin UI (esquema ya compatible BCP-47)
