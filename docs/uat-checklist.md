# UAT Checklist — Pastelería América Admin

Pre-UAT verificación manual antes de entregar acceso al cliente. Cubrir con cada rol relevante.

---

## 0. Ambiente

- [ ] `.env` de producción configurado (`APP_ENV=production`, `APP_DEBUG=false`)
- [ ] `APP_KEY` generado y no vacío
- [ ] R2 credentials activas (`R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`, `R2_ENDPOINT`, `R2_URL`)
- [ ] `FRONTEND_URL` apunta al dominio React correcto
- [ ] `php artisan migrate --force` ejecutado sin errores
- [ ] `php artisan config:cache` y `route:cache` ejecutados
- [ ] Ruta `/up` responde 200 OK

---

## 1. Autenticación

- [ ] Login con credenciales correctas redirige a `/admin/dashboard`
- [ ] Login con credenciales incorrectas muestra mensaje de error
- [ ] Logout limpia sesión y redirige a `/admin/login`
- [ ] Acceder a ruta protegida sin sesión redirige a `/admin/login`

---

## 2. Dashboard

- [ ] Contadores de categorías, productos, promociones y archivos muestran valores reales
- [ ] Barra de progreso "Estado del catálogo" refleja publicados / borradores correctamente
- [ ] Acciones rápidas visibles según rol (viewer no ve botones de creación)
- [ ] Links de los stat cards navegan a la sección correcta

---

## 3. Categorías

### Owner / Admin / Editor
- [ ] Crear categoría con nombre, descripción, slug, orden → aparece en listado como borrador
- [ ] Editar categoría → cambios persistidos
- [ ] Publicar categoría → estado cambia a "Publicado"
- [ ] Archivar categoría → estado cambia a "Archivado"
- [ ] Eliminar categoría → aparece en listado con badge "Eliminado"
- [ ] Restaurar categoría → vuelve a borrador

### Viewer
- [ ] Puede ver listado y detalle
- [ ] No ve botones de crear / editar / publicar / eliminar

---

## 4. Productos

### Owner / Admin / Editor
- [ ] Crear producto con nombre, categoría, SKU, precio inicial → precio aparece en pestaña Precios
- [ ] Editar producto → nombre, descripción, ingredientes actualizados
- [ ] Cambiar precio en pestaña Precios → historial muestra nuevo registro con `is_current = 1`
- [ ] Publicar producto → visible en API pública
- [ ] Archivar producto → no aparece en API pública
- [ ] Eliminar producto → aparece con badge "Eliminado"
- [ ] Restaurar producto → vuelve a borrador

### Owner / Admin únicamente
- [ ] Editor NO puede cambiar precio (recibe mensaje de error de autorización)

### Viewer
- [ ] Solo lectura, sin acciones de escritura

---

## 5. Promociones

- [ ] Crear promoción con título, fechas, imagen vinculada → aparece en listado
- [ ] Editar promoción → cambios persistidos
- [ ] Publicar / Archivar promoción → estado actualizado en dashboard
- [ ] Eliminar → aparece con badge "Eliminado"
- [ ] Restaurar → vuelve a borrador
- [ ] Contador de "activas ahora" en dashboard refleja promociones publicadas dentro de rango de fechas

---

## 6. Media

- [ ] Subir imagen JPG / PNG / WebP ≤ 10 MB → aparece en librería
- [ ] Subir archivo inválido (ej. `.exe`) → error de validación, no se guarda registro
- [ ] Ver detalle de asset → muestra dimensiones, peso, texto alternativo, productos vinculados
- [ ] Editar texto alternativo → persiste
- [ ] Eliminar asset NO usado en productos → aparece con badge "Eliminado"
- [ ] Eliminar asset vinculado a producto → muestra error, asset no se elimina
- [ ] Restaurar asset eliminado → vuelve a librería activa
- [ ] URL pública del asset resuelve correctamente (R2 CDN)

---

## 7. API Pública

Probar con `curl` o Postman desde dominio externo (o con `Origin` header):

- [ ] `GET /api/v1/categories` → devuelve solo categorías publicadas con `id`, `slug`, `name`
- [ ] `GET /api/v1/products` → devuelve solo productos publicados + `featured_image` + `images[]` + `meta`
- [ ] `GET /api/v1/products/{slug}` → devuelve producto individual con precio, categoría, traducciones
- [ ] `GET /api/v1/promotions` → devuelve promociones activas (publicadas, dentro de rango)
- [ ] `GET /api/v1/locations` → devuelve sucursales publicadas con geodatos/contacto
- [ ] `GET /api/v1/site-settings` → devuelve contacto/redes/`visibility_flags` con estructura estable
- [ ] `GET /api/v1/galleries` → devuelve galerías publicadas con `items[]` ordenados
- [ ] `GET /api/v1/galleries/{slug}` → devuelve galería publicada o `404` si no existe/no publicada
- [ ] Respuesta incluye header `Access-Control-Allow-Origin` con el dominio configurado en `FRONTEND_URL`
- [ ] Endpoint con categoría/producto sin publicar → no aparece en respuesta
- [ ] Producto eliminado (soft delete) → no aparece en respuesta

---

## 8. Auditoría

- [ ] Publicar un producto → `audit_logs` contiene registro `action=published` con `user_id` correcto
- [ ] Archivar una categoría → registro `action=archived` presente
- [ ] Eliminar una promoción → registro `action=deleted` presente
- [ ] Restaurar un producto → registro `action=restored` presente
- [ ] Vista de detalle de promoción muestra log de auditoría (últimas 10 entradas)

---

## 9. RBAC — Verificación por rol

| Acción                        | Owner | Admin | Editor | Viewer |
|-------------------------------|-------|-------|--------|--------|
| Ver cualquier sección         | ✓     | ✓     | ✓      | ✓      |
| Crear categoría/producto      | ✓     | ✓     | ✓      | ✗      |
| Editar categoría/producto     | ✓     | ✓     | ✓      | ✗      |
| Publicar / Archivar           | ✓     | ✓     | ✓      | ✗      |
| Cambiar precio                | ✓     | ✓     | ✗      | ✗      |
| Eliminar / Restaurar          | ✓     | ✓     | ✗      | ✗      |
| Subir media                   | ✓     | ✓     | ✓      | ✗      |

- [ ] Probar cada "✗" con el rol correspondiente → debe mostrar flash de error, no crashear

---

## 10. Manejo de errores

- [ ] Acción no autorizada → flash de error claro, no página 500
- [ ] Error de subida a R2 (simular con credenciales incorrectas) → flash de error, no registro huérfano en DB
- [ ] Ruta no existente → 404 correcta (no stack trace en producción)

---

## Aprobación

| Ítem                  | Responsable | Estado |
|-----------------------|-------------|--------|
| Autenticación         |             |        |
| CRUD categorías       |             |        |
| CRUD productos        |             |        |
| CRUD promociones      |             |        |
| Media                 |             |        |
| API pública           |             |        |
| RBAC                  |             |        |
| Auditoría             |             |        |
