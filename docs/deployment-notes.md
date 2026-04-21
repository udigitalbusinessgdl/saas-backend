# Notas de despliegue — Pastelería América Backend

Guía de despliegue del backend Laravel en el subdominio `admin.pasteleriaamerica.mx` (Hostinger).

---

## Arquitectura de despliegue

```
admin.pasteleriaamerica.mx          ← Panel admin Blade + API pública
  └─ /admin/*                       ← Panel admin (sesión Laravel)
  └─ /api/v1/*                      ← API pública JSON

pasteleriaamerica.mx (o www.)       ← Sitio React estático (Cloudflare Pages o similar)
  └─ consume: admin.pasteleriaamerica.mx/api/v1/

[Cloudflare R2]                     ← Storage de media (bucket separado)
```

---

## Entorno objetivo

- **Hosting:** Hostinger VPS o plan Business (con soporte PHP 8.3 y MySQL 8)
- **Subdominio:** `admin.pasteleriaamerica.mx`
- **Document root:** apuntar al directorio `public/` del proyecto Laravel
- **PHP:** 8.3+ con extensiones `pdo_mysql`, `fileinfo`, `mbstring`, `xml`, `curl`, `gd`

**Pendiente de confirmar:** Plan específico de Hostinger y si se puede configurar PHP 8.3 directamente o requiere hPanel.

---

## Variables de entorno críticas en producción

```dotenv
APP_ENV=production
APP_DEBUG=false                         # CRÍTICO: nunca true en producción
APP_KEY=                                # Generar con artisan key:generate
APP_URL=https://admin.pasteleriaamerica.mx

APP_LOCALE=es
APP_TIMEZONE=America/Mexico_City

# MySQL
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pastelerias_america
DB_USERNAME=pastelerias
DB_PASSWORD=<contraseña_segura>

# Cloudflare R2
FILESYSTEM_DISK=r2
R2_ACCESS_KEY_ID=<produccion_key>
R2_SECRET_ACCESS_KEY=<produccion_secret>
R2_BUCKET=backend-saas
R2_ENDPOINT=https://<ACCOUNT_ID>.r2.cloudflarestorage.com
R2_URL=https://<DOMINIO_PUBLICO_R2>
R2_ROOT=clients/pasteleria-america
R2_PUBLIC_PREFIX=backend-saas/clients/pasteleria-america

# Session: usar database o file en producción
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_DOMAIN=admin.pasteleriaamerica.mx

# Cache y colas
CACHE_STORE=database
QUEUE_CONNECTION=database

# Log
LOG_CHANNEL=stack
LOG_LEVEL=error                         # Solo errores en producción
```

**Variables que NO deben cambiar entre ambientes:**
- `APP_LOCALE=es` — el admin siempre en español
- `APP_TIMEZONE=America/Mexico_City` — timestamps correctos para el negocio

---

## Consideraciones de Cloudflare R2

- El bucket de producción debe ser **diferente** al de desarrollo (`backend-saas-prod` vs `backend-saas-dev`)
- El API Token de R2 de producción debe ser de solo lectura para el público y lectura/escritura para el backend
- `R2_URL` debe apuntar al dominio público configurado en el bucket (no al endpoint de la API de R2)
- Las imágenes subidas desde el admin quedan en R2; si el bucket no está público, las URLs no funcionarán en el sitio React
- Para servir imágenes vía CDN de Cloudflare, configurar un Custom Domain en el bucket R2

---

## Proceso de primer despliegue

```bash
# 1. Subir código al servidor (vía git, SFTP o panel Hostinger)
cd /ruta/al/proyecto/

# 2. Instalar dependencias PHP (sin dev)
composer install --no-dev --optimize-autoloader

# 3. Instalar y compilar assets JS/CSS Tailwind
npm ci
npm run build

# 4. Configurar entorno
cp .env.example .env
# Editar .env con valores de producción

# 5. Generar clave de aplicación
php artisan key:generate

# 6. Ejecutar migraciones
php artisan migrate --force

# 7. Crear usuario owner inicial
php artisan tinker
>>> App\Models\User::create([
...     'name' => 'Administrador',
...     'email' => 'admin@pasteleriaamerica.mx',
...     'password' => bcrypt('CONTRASEÑA_SEGURA'),
...     'role' => 'owner',
... ]);

# 8. Optimizar Laravel para producción
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 9. Verificar permisos de directorios
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

---

## Proceso de deploy de actualizaciones

```bash
# 1. Activar modo mantenimiento (evita errores durante el deploy)
php artisan down --render="503" --retry=60

# 2. Actualizar código (git pull o SFTP)
git pull origin main

# 3. Actualizar dependencias PHP si cambiaron
composer install --no-dev --optimize-autoloader

# 4. Recompilar assets si cambiaron CSS/JS
npm ci && npm run build

# 5. Ejecutar nuevas migraciones
php artisan migrate --force

# 6. Limpiar y regenerar caches
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 7. Reactivar la aplicación
php artisan up
```

**Regla:** nunca ejecutar `migrate:fresh` en producción. Solo `migrate --force`.

---

## Configuración del servidor web

### Nginx (recomendado en VPS)

```nginx
server {
    listen 443 ssl;
    server_name admin.pasteleriaamerica.mx;

    root /var/www/pastelerias-america/backend/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### Apache (.htaccess)

El `public/.htaccess` de Laravel ya incluye la configuración necesaria. Solo asegurarse de que `AllowOverride All` esté habilitado para el directorio.

---

## Migraciones en producción

```bash
# Ver estado de migraciones sin ejecutar
php artisan migrate:status

# Ejecutar migraciones pendientes
php artisan migrate --force

# NUNCA en producción:
# php artisan migrate:fresh   ← destruye todos los datos
# php artisan migrate:rollback ← potencialmente destructivo
```

---

## Configuración de caché y optimización

```bash
# Cachear configuración (reduce lecturas de archivos .env)
php artisan config:cache

# Cachear rutas (reduce overhead de routing)
php artisan route:cache

# Cachear vistas Blade compiladas
php artisan view:cache

# Cachear events/listeners
php artisan event:cache

# Si algo falla o hay cambios de configuración, limpiar todo:
php artisan optimize:clear
```

**Importante:** después de ejecutar `config:cache`, los cambios en `.env` no se aplican hasta `config:cache` nuevamente o `config:clear`.

---

## Riesgos típicos de deployment

| Riesgo | Síntoma | Solución |
|---|---|---|
| `APP_DEBUG=true` en producción | Stacktraces visibles a usuarios | Verificar en `.env` antes de deploy |
| Permisos de `storage/` incorrectos | Error 500 al subir archivos | `chmod -R 775 storage && chown -R www-data storage` |
| Falta de `php artisan config:cache` post-deploy | App lee `.env` en cada request (lento) | Ejecutar siempre post-deploy |
| Migración destructiva por accidente | Pérdida de datos | Revisar siempre el contenido de nuevas migraciones antes de `--force` |
| R2 bucket privado | Imágenes no cargan en sitio React | Verificar que el bucket sea público o tenga dominio personalizado |
| Session domain incorrecto | Login del admin no persiste | `SESSION_DOMAIN=admin.pasteleriaamerica.mx` en `.env` |
| `queue:work` no activo | Jobs en cola no se procesan | Configurar supervisor o cron con `queue:work` |
| Assets Tailwind sin compilar | Admin sin estilos | Ejecutar `npm run build` antes de deploy |

---

## Queue worker en producción

Si se usan jobs de fondo (ej. procesamiento de imágenes), configurar el worker. Con Hostinger VPS:

```bash
# Crontab para queue:work continuo vía supervisor, o cron básico:
* * * * * cd /ruta/proyecto && php artisan schedule:run >> /dev/null 2>&1

# Para queue worker persistente, usar supervisor:
# /etc/supervisor/conf.d/pastelerias-queue.conf
[program:pastelerias-queue]
command=php /ruta/proyecto/artisan queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
```

En MVP, si no hay jobs activos, el `QUEUE_CONNECTION=database` es suficiente para manejar colas eventuales.

---

## CORS para la API pública

El sitio React público accede a `/api/v1/*` desde un dominio diferente. Configurar en `config/cors.php`:

```php
'paths' => ['api/*'],
'allowed_origins' => ['https://pasteleriaamerica.mx', 'https://www.pasteleriaamerica.mx'],
'allowed_methods' => ['GET'],
'allowed_headers' => ['*'],
```

**Pendiente de confirmar:** dominio definitivo del sitio React para completar la configuración de CORS.
