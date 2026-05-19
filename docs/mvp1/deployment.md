# Guía de despliegue — SaaS-Backend en Hostinger Business + GitHub Actions

Pipeline automatizado desde GitHub a Hostinger. Dos entornos, dos branches, dos bases de datos.

## Decisiones tomadas

| Decisión | Valor | Fuente |
|---|---|---|
| Plan de hosting | Hostinger **Business** (shared) | confirmado |
| Repo backend | GitHub **privado** (`saas-backend`) | confirmado |
| Repo frontend | GitHub privado (`pasteler-a-am-rica-digital`), mismo Hostinger | confirmado |
| DBs | **Ambas nuevas** (sin datos a migrar) | confirmado |
| Backend prod | `app.udigitalbusiness.com` (branch `main`) | confirmado |
| Backend staging | subdominio gratuito `xxx.hstgr.io` (branch `development`) | confirmado |
| Frontend prod/staging | **Por definir** — placeholders en este doc | pendiente |
| Build de Vite | **En GitHub Actions**, sube `dist/` por rsync | confirmado |
| Queue driver | `sync` (Business no tiene supervisor persistente) | constraint del plan |

## Layout final

| Entorno         | Branch        | Path en Hostinger                                            | Dominio                          | DB                  |
|-----------------|---------------|--------------------------------------------------------------|----------------------------------|---------------------|
| Backend prod    | `main`        | `~/domains/app.udigitalbusiness.com/public_html`             | `app.udigitalbusiness.com`       | `uXXX_saas_prod`    |
| Backend staging | `development` | `~/domains/<hstgr-subdominio>/public_html`                   | `xxx.hstgr.io`                   | `uXXX_saas_staging` |
| Frontend prod   | `main` (otro repo) | `~/domains/<frontend_prod>/public_html`                 | TBD                              | n/a                 |
| Frontend stg    | `development` (otro repo) | `~/domains/<frontend_stg>/public_html`           | TBD                              | n/a                 |

`uXXX` = tu usuario SSH de Hostinger (lo ves en hPanel → Avanzado → SSH Access).

---

## Etapa 1 — Preparación en el repo local

### 1.1 Branches y protección

```bash
# en saas-backend/
git checkout -b development 2>/dev/null || git checkout development
git push -u origin development
```

En GitHub → **Settings → Branches**:
- `main`: protegida. No push directo, sólo PR merge. Require status checks (cuando tengamos CI de tests).
- `development`: libre.

### 1.2 Variables nuevas que prod necesita

Verificar que `.env.example` documenta todas las claves productivas. Cubrir mínimo:

```
APP_KEY=              # generar con php artisan key:generate
APP_URL=              # https://app.udigitalbusiness.com en prod
DB_*=                 # credenciales MySQL del entorno
R2_*=                 # mismas o separadas por entorno (recomendado: bucket staging aparte)
MAIL_*=               # SMTP del sistema (Udigital) — ADR 0013
SYSTEM_FROM_EMAIL=
LEGAL_*=              # variables de tenant identification — ver tenant-identification.md
QUEUE_CONNECTION=sync # obligatorio en Business
```

> ⚠️ `tenant_payment_credentials` y `tenant_smtp_credentials` están cifradas con `APP_KEY` (ADR 0011). **Prod y staging deben tener `APP_KEY` distintas.** Si en algún momento copias DB de un entorno a otro, las credenciales del tenant no descifrarán.

### 1.3 Pre-flight de producción (bloqueantes)

Antes del primer deploy de prod (no aplica a staging), cerrar lo que el [`README.md`](./README.md) marca:

- [ ] Rotar credenciales R2 si las del `.env.example` versionado son reales.
- [ ] Throttle/rate limit en `AuthController::login`.
- [ ] Rate limit en `/api/v1/*`.
- [ ] Limpiar archivos sin trackear (`cookies.txt`, `login.html`, etc.).

Staging puede salir sin estos si es de uso interno.

---

## Etapa 2 — Setup en Hostinger (manual, una sola vez)

### 2.1 Subdominios

hPanel → **Domains → Subdomains**:

1. Crear `app.udigitalbusiness.com`.
   - DNS: en Cloudflare crear un `A` record apuntando a la IP de Hostinger (la ves en hPanel → Hosting → Plan Details).
   - **Document Root: termina en `/public`.** En el panel de Hostinger, si te deja editarlo directo, ponlo como `domains/app.udigitalbusiness.com/public_html/public`. Si no te deja, ver Opción B abajo.
2. Crear el subdominio gratuito staging (`hPanel → Domains → Subdomains → Free subdomain`). Hostinger te da algo tipo `pasteleria-staging.hstgr.io`. DNS lo crea Hostinger solo.
   - Mismo tema con el Document Root → `/public`.

**Opción B (si el panel no permite editar Document Root)** — agregar `.htaccess` en raíz del proyecto:

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
```

### 2.2 SSH habilitado

hPanel → **Avanzado → SSH Access** → habilitar. Anotar:

- Hostname: típicamente `<server>.hostinger.com` o una IP.
- Puerto: típicamente `65002`.
- Usuario: `uXXXXXXXXX`.

**Generar key dedicada en tu máquina local** (no reutilizar tu key personal):

```bash
ssh-keygen -t ed25519 -C "github-actions@saas-backend" -f ~/.ssh/hostinger_deploy_key
```

Copiar la **pública** (`.pub`) al server: hPanel → SSH → **Manage SSH Keys → Add new** → pegar contenido.

**Generar otra key en el server** para que el server pueda hacer `git pull` desde GitHub:

```bash
ssh -p 65002 uXXX@host.hostinger.com
ssh-keygen -t ed25519 -C "hostinger-server@github" -f ~/.ssh/id_ed25519
cat ~/.ssh/id_ed25519.pub
```

Esa pública la registras en GitHub → repo `saas-backend` → **Settings → Deploy keys → Add deploy key**. **No marcar** "Allow write access".

### 2.3 Bases de datos MySQL

hPanel → **MySQL Databases**:

- Crear `uXXX_saas_prod` + usuario con contraseña fuerte.
- Crear `uXXX_saas_staging` + usuario separado.
- Anotar credenciales para los `.env` correspondientes.

### 2.4 PHP version y extensiones

hPanel → **Avanzado → PHP Configuration**:

- Versión: **PHP 8.3** (o lo que `composer.json` exija).
- Extensiones a habilitar: `bcmath`, `pdo_mysql`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `openssl`, `fileinfo`, `gd` (o `imagick` si se manipulan imágenes en backend).
- Confirmar que `exec` y `proc_open` **no** están en `disable_functions` (Composer y Symfony Process los necesitan).

### 2.5 Bootstrap manual del primer despliegue

Sólo la primera vez. Después GitHub Actions toma el control.

```bash
ssh -p 65002 uXXX@host.hostinger.com

cd ~/domains/app.udigitalbusiness.com
# Hostinger crea un public_html demo — bórralo
rm -rf public_html

# Clonar usando la deploy key del repo
git clone --branch main git@github.com:tu-usuario/saas-backend.git public_html
cd public_html

# Composer
which composer || (curl -sS https://getcomposer.org/installer | php -- --install-dir=$HOME/bin --filename=composer && export PATH=$HOME/bin:$PATH)
COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --optimize-autoloader --no-interaction

# .env
cp .env.example .env
nano .env   # rellenar DB, R2, MAIL, APP_URL, APP_ENV=production, QUEUE_CONNECTION=sync, etc.
php artisan key:generate --force

# Permisos
chmod -R 775 storage bootstrap/cache

# Migrar (DBs vacías → fresh está OK)
php artisan migrate --force
php artisan storage:link

# Caches optimizadas
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Repetir todo para `~/domains/<hstgr-subdominio>/public_html` con `--branch development` y DB de staging.

> **Frontend (Vite) no se compila aquí.** GitHub Actions buildea y sube el `dist/` al frontend separado. El backend Laravel sólo sirve el HTML/JS que ya está en `public/build/` (si Blade lo usa) o sirve API pura si el frontend está separado.

### 2.6 HTTPS

hPanel → **SSL/TLS** → activar **Let's Encrypt** para los 2 subdominios del backend. Auto-renueva. Esperar 5-10 min a que termine el handshake.

### 2.7 Scheduler (Cron)

hPanel → **Avanzado → Cron Jobs**:

```
* * * * * cd ~/domains/app.udigitalbusiness.com/public_html && php artisan schedule:run >> /dev/null 2>&1
```

Análogo para staging.

---

## Etapa 3 — GitHub Actions

### 3.1 Secrets del repo

GitHub → **Settings → Secrets and variables → Actions → New repository secret**. Crear:

| Secret | Valor |
|---|---|
| `SSH_PRIVATE_KEY` | Contenido completo de `~/.ssh/hostinger_deploy_key` (privada, **incluyendo** las líneas `BEGIN/END`) |
| `SSH_HOST` | hostname o IP de Hostinger |
| `SSH_USER` | `uXXXXXXXXX` |
| `SSH_PORT` | `65002` |
| `DEPLOY_PATH_PROD` | `/home/uXXX/domains/app.udigitalbusiness.com/public_html` |
| `DEPLOY_PATH_STAGING` | `/home/uXXX/domains/<hstgr-subdominio>/public_html` |

### 3.2 Script de deploy versionado

Crear `deploy/deploy.sh` en el repo (commiteado, no en `.gitignore`):

```bash
#!/usr/bin/env bash
# Uso: deploy.sh <branch>
# Asume que ya se está en el directorio del proyecto.
set -euo pipefail

BRANCH="${1:?branch requerido}"

echo "→ Maintenance mode ON"
php artisan down --retry=15 --refresh=10 || true

echo "→ Pull branch $BRANCH"
git fetch --all --prune
git reset --hard "origin/$BRANCH"

echo "→ Composer install (prod)"
COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --optimize-autoloader --no-interaction

echo "→ Permisos storage / bootstrap/cache"
chmod -R 775 storage bootstrap/cache

echo "→ Migraciones (forward-only)"
php artisan migrate --force --isolated

echo "→ Cache rebuild"
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "→ Storage link (idempotente)"
php artisan storage:link || true

echo "→ Maintenance mode OFF"
php artisan up

echo "✔ Deploy completado: $BRANCH @ $(git rev-parse --short HEAD)"
```

Hacer ejecutable:

```bash
chmod +x deploy/deploy.sh
git add deploy/deploy.sh
git commit -m "chore(deploy): script de despliegue idempotente"
```

### 3.3 Workflow de producción

`.github/workflows/deploy-prod.yml`:

```yaml
name: Deploy production

on:
  push:
    branches: [main]
  workflow_dispatch:

concurrency:
  group: deploy-prod
  cancel-in-progress: false

jobs:
  deploy:
    runs-on: ubuntu-latest
    environment: production
    steps:
      - name: Checkout
        uses: actions/checkout@v4

      - name: Setup SSH
        uses: webfactory/ssh-agent@v0.9.0
        with:
          ssh-private-key: ${{ secrets.SSH_PRIVATE_KEY }}

      - name: Trust Hostinger host key
        run: |
          mkdir -p ~/.ssh
          ssh-keyscan -p ${{ secrets.SSH_PORT }} -H ${{ secrets.SSH_HOST }} >> ~/.ssh/known_hosts

      - name: Run remote deploy
        run: |
          ssh -p ${{ secrets.SSH_PORT }} ${{ secrets.SSH_USER }}@${{ secrets.SSH_HOST }} \
            "cd ${{ secrets.DEPLOY_PATH_PROD }} && bash deploy/deploy.sh main"
```

### 3.4 Workflow de staging

`.github/workflows/deploy-staging.yml`:

```yaml
name: Deploy staging

on:
  push:
    branches: [development]
  workflow_dispatch:

concurrency:
  group: deploy-staging
  cancel-in-progress: true

jobs:
  deploy:
    runs-on: ubuntu-latest
    environment: staging
    steps:
      - name: Checkout
        uses: actions/checkout@v4

      - name: Setup SSH
        uses: webfactory/ssh-agent@v0.9.0
        with:
          ssh-private-key: ${{ secrets.SSH_PRIVATE_KEY }}

      - name: Trust Hostinger host key
        run: |
          mkdir -p ~/.ssh
          ssh-keyscan -p ${{ secrets.SSH_PORT }} -H ${{ secrets.SSH_HOST }} >> ~/.ssh/known_hosts

      - name: Run remote deploy
        run: |
          ssh -p ${{ secrets.SSH_PORT }} ${{ secrets.SSH_USER }}@${{ secrets.SSH_HOST }} \
            "cd ${{ secrets.DEPLOY_PATH_STAGING }} && bash deploy/deploy.sh development"
```

Notas sobre la config:
- `concurrency: deploy-prod` con `cancel-in-progress: false` evita que dos pushes consecutivos a `main` corran deploy simultáneo (que pelearía por el lock de migrations).
- En staging sí cancelo el anterior — el último push manda.
- `environment: production` permite agregar después gates manuales (approval) o secrets separados por entorno.

---

## Etapa 4 — Pipeline del frontend (cuando se defina el dominio)

El frontend (`pasteler-a-am-rica-digital`) tiene un workflow más simple:

```yaml
# .github/workflows/deploy-frontend-prod.yml  (esquema, ajustar dominios)
name: Deploy frontend production
on:
  push:
    branches: [main]

jobs:
  build-and-deploy:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: actions/setup-node@v4
        with: { node-version: '20', cache: 'npm' }
      - run: npm ci
      - run: npm run build
        env:
          VITE_API_BASE_URL: https://app.udigitalbusiness.com/api/v1
          VITE_TENANT_SLUG: ${{ secrets.VITE_TENANT_SLUG }}
      - uses: webfactory/ssh-agent@v0.9.0
        with:
          ssh-private-key: ${{ secrets.SSH_PRIVATE_KEY }}
      - run: ssh-keyscan -p ${{ secrets.SSH_PORT }} -H ${{ secrets.SSH_HOST }} >> ~/.ssh/known_hosts
      - name: Rsync dist
        run: |
          rsync -avz --delete -e "ssh -p ${{ secrets.SSH_PORT }}" \
            dist/ ${{ secrets.SSH_USER }}@${{ secrets.SSH_HOST }}:${{ secrets.DEPLOY_PATH_FRONTEND_PROD }}/
```

**Pendiente al completar**: domain prod, domain staging, `VITE_TENANT_SLUG` real, document root del subdominio (debe servir SPA con fallback a `index.html` — un `.htaccess` con `RewriteRule . index.html [L]` para rutas client-side).

---

## Trampas comunes con Laravel + Hostinger Business

1. **Document root sin `/public`**: trampa #1. Si te quedaste con la Opción B (`.htaccess` raíz), comprueba que no expone archivos sensibles (`.env`, `storage/`, `vendor/`) — el `.htaccess` raíz debe negar acceso a esos paths o redirigir todo a `public/`.
2. **Permisos perdidos**: `storage/` y `bootstrap/cache/` necesitan 775 escribibles por el user PHP. El `deploy.sh` los reaplica en cada deploy.
3. **`APP_KEY` distinta por entorno**: ADR 0011. Las credenciales del tenant están cifradas — no copies DBs entre entornos sin re-cifrar.
4. **Queues**: `QUEUE_CONNECTION=sync` en Business. Cuando llegues a ~10 tenants o necesites jobs async (Horizon), migración a VPS. No es una decisión pendiente — es el upgrade path.
5. **Composer y memoria**: `COMPOSER_MEMORY_LIMIT=-1` por si el plan limita RAM al user.
6. **R2 buckets**: recomendado un bucket distinto para staging — evita mezclar uploads de pruebas con prod. Si decides usar el mismo, al menos prefija los keys (`staging/...` vs `prod/...`).
7. **Cloudflare proxy delante de Hostinger**: si pones Cloudflare como proxy (icono nube naranja) en `app.udigitalbusiness.com`, configura SSL mode a **Full (strict)** o tendrás loops de redirect. Si solo es DNS, no afecta.
8. **Webhooks de Stripe**: la URL del webhook por tenant debe ir contra `app.udigitalbusiness.com/...` — al cliente que esté probando en staging, dale la URL de staging. ADR 0010.

---

## Decisiones pendientes / TODO

- [ ] Confirmar dominios del frontend (prod y staging) → editar Etapa 4 y crear los workflows.
- [ ] Decidir si Cloudflare estará en modo DNS-only o proxy delante de Hostinger.
- [ ] Cerrar los 4 ítems de "Pre-flight de producción" (Etapa 1.3) antes del primer push a `main`.
- [ ] Crear un bucket R2 separado para staging (opcional pero recomendado).
- [ ] Documentar el procedimiento de rollback (en Business no hay deploys atómicos con releases versionadas; lo más simple es `git revert` + push, que dispara el workflow normal).
- [ ] Cuando se agregue CI de tests, marcar `main` como protegida con `required status checks`.

---

## Referencias internas

- [`0007-multi-tenant-strategy.md`](./0007-multi-tenant-strategy.md) — modelo de aislamiento por `tenant_id`.
- [`0011-tenant-credentials-storage.md`](./0011-tenant-credentials-storage.md) — por qué `APP_KEY` debe ser distinta por entorno.
- [`0013-system-smtp.md`](./0013-system-smtp.md) — variables `MAIL_*` y `SYSTEM_FROM_EMAIL`.
- [`tenant-identification.md`](./tenant-identification.md) — variables `LEGAL_*` y headers en API pública.
- [`deferred-decisions.md`](./deferred-decisions.md) — backlog de hardening pre-producción.
