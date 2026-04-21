# ADR 0003 — Cloudflare R2 para almacenamiento de archivos

**Estado:** Aceptado
**Fecha:** 2026-04-17
**Autores:** Equipo Udigital

---

## Contexto

El sistema requiere almacenamiento de archivos de media (imágenes de productos, banners de promociones). Los archivos deben:
- Ser accesibles públicamente via URL para el sitio React
- Ser cargados desde el panel admin Laravel
- Persistir independientemente del servidor donde corra la aplicación

Se evaluó: almacenamiento local en el servidor, Amazon S3, y Cloudflare R2.

---

## Decisión

**Se usa Cloudflare R2** como servicio de almacenamiento de objetos, accedido desde Laravel usando el driver S3 de Flysystem (`league/flysystem-aws-s3-v3`).

---

## Razones

**Costo.** R2 no cobra por egress (descarga de archivos). S3 cobra por GB de salida, lo que se acumula rápidamente cuando las imágenes son cargadas por usuarios del sitio público. Para un negocio pequeño como una pastelería, eliminar el costo de egress es significativo.

**API compatible con S3.** R2 implementa la API S3, por lo que Laravel puede usarlo con el driver existente `league/flysystem-aws-s3-v3` sin código adicional. La única configuración especial es `use_path_style_endpoint = true`.

**Integración con Cloudflare CDN.** Si el dominio ya usa Cloudflare (probable), R2 puede servir archivos directamente desde la CDN de Cloudflare con dominio personalizado, sin configuración extra de CDN.

**Sin almacenamiento local en servidor.** El servidor de Hostinger no debe ser el repositorio de archivos: si el servidor se reasigna o se migra, los archivos no se pierden.

---

## Costo/beneficio concreto

| Factor | Almacenamiento local | Amazon S3 | Cloudflare R2 |
|---|---|---|---|
| Egress | Sin costo extra | $0.09/GB | $0 |
| Storage | Limitado por disco del servidor | $0.023/GB | $0.015/GB |
| API compatible S3 | No | Sí | Sí |
| CDN incluida | No | Opcional (CloudFront) | Sí (con Cloudflare) |
| Persistencia en migración | No | Sí | Sí |

Para el volumen esperado (imágenes de productos de una pastelería), R2 cae fácilmente en el tier gratuito de 10GB de storage y 1M de operaciones mensuales.

---

## Configuración en Laravel

```php
// config/filesystems.php
'r2' => [
    'driver'                  => 's3',
    'key'                     => env('R2_ACCESS_KEY_ID'),
    'secret'                  => env('R2_SECRET_ACCESS_KEY'),
    'region'                  => 'auto',
    'bucket'                  => env('R2_BUCKET'),
    'endpoint'                => env('R2_ENDPOINT'),
    'url'                     => env('R2_URL'),
    'use_path_style_endpoint' => true,
],
```

`use_path_style_endpoint = true` es requerido por R2 (a diferencia de S3 donde es opcional).

---

## Consecuencias

**Positivas:**
- Sin costos de egress para imágenes del sitio público
- Laravel no requiere código especial: `Storage::disk('r2')->put(...)` funciona igual que S3
- Archivos independientes del servidor

**Negativas / trade-offs:**
- Las URLs de archivos son públicas; no hay control de acceso por usuario (aceptable para imágenes de productos)
- En desarrollo local sin R2, se requiere cambiar `FILESYSTEM_DISK=local` y ejecutar `php artisan storage:link`
- Si Cloudflare cambia la política de R2, migrar a S3 es trivial (mismo driver, cambiar variables de entorno)

**Pendiente de confirmar:**
- URL pública del bucket (dominio personalizado o `.r2.dev`): actualizar `R2_URL` en `.env` de producción con el valor definitivo
