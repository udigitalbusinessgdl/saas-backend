# Delivery Playbook — Backend/Admin

Objetivo: delivery estable, repetible y de baja fricción para nuevos clientes usando el core actual.

## 1) Alcance del paquete actual

Incluye:
- Admin web + API pública para sitio React
- Catálogo, categorías, pricing simple, media, promociones, sucursales, site settings, galerías

No incluye (fase posterior):
- Commerce (orders/payments)
- Multi-tenant implementado

## 2) Checklist de preparación por cliente

## Infraestructura
- [ ] Dominio/subdominio admin definido
- [ ] MySQL 8 provisionado
- [ ] Bucket R2 y dominio público configurados
- [ ] Secrets de entorno generados

## Configuración
- [ ] `.env` del cliente cargado
- [ ] `FILESYSTEM_DISK=r2`
- [ ] `R2_BUCKET`, `R2_ROOT`, `R2_PUBLIC_PREFIX` validados
- [ ] CORS con dominio frontend del cliente

## Despliegue
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `npm ci && npm run build`
- [ ] `php artisan migrate --force`
- [ ] `php artisan config:cache && route:cache && view:cache`
- [ ] Usuario owner creado y credenciales entregadas

## 3) Checklist QA backend pre-release

- [ ] Login admin funciona
- [ ] CRUD categorías/productos/promociones/sucursales/galerías operativo
- [ ] Pricing actual/historial correcto
- [ ] Subidas media en R2 y URLs públicas resuelven
- [ ] Site settings visibles por API
- [ ] API pública responde endpoints canónicos con shape esperado
- [ ] Smoke test API pública ejecutado

## 4) Hand-off al frontend/cliente

- [ ] Entregar base URL API (`/api/v1`)
- [ ] Entregar `docs/public-api-contract.md`
- [ ] Entregar `docs/openapi.yaml`
- [ ] Entregar `docs/changelog-api.md`
- [ ] Confirmar versión de contrato congelada para release

## 5) Operación post-release

- [ ] Monitorear logs de errores
- [ ] Verificar salud de R2 (lectura pública)
- [ ] Revisar expiración/rotación de credenciales
- [ ] Ejecutar checklist UAT en cambios mayores

## 6) Configurable por cliente (sin cambiar core)

- Dominio/subdominio
- Credenciales DB/R2
- Branding y contenido
- Configuración de contacto/redes
- Datos editoriales por módulo

## 7) Riesgos operativos comunes

- R2 público mal configurado
- CORS incompleto
- `.env` no cacheado correctamente
- Reglas editoriales laxas que publican datos incompletos
