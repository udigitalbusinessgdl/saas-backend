# SETUP — SaaS Backend

Guía para levantar el proyecto desde cero en una máquina nueva.

Está escrita para que un humano la siga **o** para que se la pase a Claude diciendo: *"lee `SETUP.md` y arranca el proyecto"*. La sección [Instrucciones para Claude](#instrucciones-para-claude-agente) le indica al agente cómo proceder.

---

## Instrucciones para Claude (agente)

Si el usuario te pide arrancar este proyecto:

1. Ejecuta los pasos de **Setup inicial** en orden, uno por uno.
2. **Detente y reporta** si cualquier paso falla — no intentes "arreglar" cosas saltándote validaciones (ej. no uses `--no-verify`, no borres `.env` existente, no hagas `migrate:fresh` sin confirmar).
3. Si encuentras un `.env` existente, **no lo sobrescribas**: pregunta al usuario.
4. Si encuentras una BD con datos, **no corras `migrate:fresh`** sin confirmar explícitamente.
5. Al terminar, imprime las credenciales de acceso (super-admin y admin del tenant demo) leídas desde `.env`.
6. Para correr el dev server usa `composer dev` (concurrently: backend + queue + logs + vite). Esto es un proceso de larga duración — lánzalo en background.

Plataforma: detecta `$IsWindows` / `process.platform` y usa los comandos PowerShell o bash según corresponda.

---

## Stack

- **PHP 8.3+** con extensiones: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd`
- **Composer 2.x**
- **Node.js 20+** y **npm 10+**
- **MySQL 8.x** (o MariaDB 10.6+)
- **Laravel 13** + **Vite** + **Tailwind 4**

---

## Setup inicial

### 1. Verificar prerequisitos

**PowerShell (Windows):**
```powershell
php -v; composer --version; node -v; npm -v; mysql --version
```

**bash (macOS/Linux):**
```bash
php -v && composer --version && node -v && npm -v && mysql --version
```

Si falta algo, instálalo antes de continuar.

### 2. Instalar dependencias

```powershell
composer install
npm install
```

(idéntico en bash)

### 3. Configurar `.env`

**PowerShell:**
```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
```

**bash:**
```bash
[ -f .env ] || cp .env.example .env
php artisan key:generate
```

Edita `.env` y ajusta como mínimo:

```env
DB_DATABASE=pastelerias_america
DB_USERNAME=root
DB_PASSWORD=tu_password_local
```

Las contraseñas de seeders (`SUPERADMIN_PASSWORD`, `DEMO_TENANT_ADMIN_PASSWORD`) puedes dejarlas como están **solo en local**. Cámbialas antes de cualquier deploy.

### 4. Crear la base de datos

**PowerShell / bash:**
```bash
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS pastelerias_america CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 5. Migrar y seedear

```powershell
php artisan migrate
php artisan db:seed
```

Esto crea:
- **Super-admin Udigital** — `SUPERADMIN_EMAIL` / `SUPERADMIN_PASSWORD` (de `.env`)
- **Tipos de producto** base (`ProductTypeSeeder`)
- **Tenant demo Pastelería América** (`slug = pasteleria-america`) + su admin — `DEMO_TENANT_ADMIN_EMAIL` / `DEMO_TENANT_ADMIN_PASSWORD`

Es **idempotente**: re-correrlo no duplica datos.

### 6. Compilar assets

```powershell
npm run build
```

### 7. Arrancar dev server

Modo todo-en-uno (backend + queue + logs + Vite con hot reload):

```powershell
composer dev
```

Esto levanta 4 procesos en paralelo con `concurrently`:
- `php artisan serve --no-reload` en `http://127.0.0.1:8000`
- `php artisan queue:listen`
- `php artisan pail` (tail de logs)
- `npm run dev` (Vite, hot reload)

**Mata el grupo con `Ctrl+C`** — `--kill-others` cierra todos al fallar uno.

### Alternativa Windows con limpieza de puertos

Si el puerto 8000 o 5173 quedan ocupados de una sesión previa:
```powershell
npm run dev:full
```
Mata los procesos que estén usando esos puertos y luego levanta backend + Vite (sin queue ni pail).

---

## Acceso

- **Panel admin (Blade)**: `http://127.0.0.1:8000/admin/login`
  - Super-admin: ver `SUPERADMIN_EMAIL` en `.env`
  - Admin tenant demo: ver `DEMO_TENANT_ADMIN_EMAIL` en `.env`
- **API pública (JSON)**: `http://127.0.0.1:8000/api/v1/...`
  - Requiere header `X-Tenant-Slug: pasteleria-america`

---

## Servicios externos (opcionales en local)

Todos pueden quedar vacíos para correr localmente. Llenarlos solo cuando se ocupen.

| Servicio | Variables `.env` | Default seguro local | Cuándo configurar |
|---|---|---|---|
| **Cloudflare R2** (uploads de imágenes) | `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`, `R2_BUCKET`, `R2_ENDPOINT`, `R2_URL` | vacío | Cuando vayas a probar subida de imágenes. Sin esto, los uploads fallarán pero el resto del panel funciona. |
| **Stripe** (pagos) | `STRIPE_*` (en panel admin > Integraciones por tenant) | vacío | Cuando pruebes checkout. Usa claves `sk_test_*` en local. |
| **SMTP sistema** (correos de Udigital: bienvenida, reset) | `MAIL_*` | `MAIL_MAILER=log` → correos van a `storage/logs/laravel.log` | Solo en producción. En dev déjalo en `log`. |
| **SMTP por tenant** (correos transaccionales del tenant) | configurado en admin > Integraciones > SMTP (tabla `tenant_smtp_credentials`) | — | Cuando un tenant real necesite enviar correos. |

---

## Comandos útiles

### Tests
```powershell
composer test
```

### Reset completo de BD (cuidado: borra todo)
```powershell
php artisan migrate:fresh --seed
```

### Crear/importar un tenant nuevo desde JSON
```powershell
php artisan tenant:import storage/exports/mi-tenant.json --admin-email=admin@cliente.com --admin-name="Admin Cliente"
```
Ver `docs/tenant-setup/import-json.md` para el formato del JSON.

### Exportar configuración de un tenant existente
```powershell
php artisan tenant:export pasteleria-america
```

### Seeders adicionales (no se corren por default)
```powershell
# Tenant Hernández (segundo cliente, para pruebas multi-tenant)
php artisan db:seed --class=HernandezHernandezTenantSeeder

# Contenido demo (productos, categorías de ejemplo) para el tenant Pastelería América
php artisan db:seed --class=DemoContentSeeder

# Limpieza del contenido demo de Hernández
php artisan db:seed --class=HernandezDemoContentCleanupSeeder
```

### Limpiar cachés cuando algo se comporta raro
```powershell
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear
```

---

## Troubleshooting

- **`SQLSTATE[HY000] [1045]`**: usuario/password de MySQL mal en `.env`.
- **`SQLSTATE[HY000] [2002]`**: MySQL no está corriendo o `DB_HOST`/`DB_PORT` mal.
- **`Class "Redis" not found`**: este proyecto no usa Redis — verifica que `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`.
- **Vite no carga assets**: asegúrate de que `npm run dev` está corriendo (o haz `npm run build` para usar el bundle).
- **Puerto 8000/5173 ocupado en Windows**: usa `npm run serve:clean` o `npm run dev:clean`.
- **Permisos en `storage/` o `bootstrap/cache/` (Linux/Mac)**:
  ```bash
  chmod -R 775 storage bootstrap/cache
  ```

---

## Documentación adicional

- `docs/mvp1/README.md` — alcance del MVP
- `docs/architecture/backend-core.md` — arquitectura del backend
- `docs/project-structure.md` — estructura de carpetas
- `docs/tenant-setup/import-json.md` — formato del JSON de import de tenants
- `docs/adr/` — Architectural Decision Records
