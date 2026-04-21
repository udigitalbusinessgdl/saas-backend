# ADR 0004 — Modelo de precios simple con historial

**Estado:** Aceptado
**Fecha:** 2026-04-17
**Autores:** Equipo Udigital

---

## Contexto

Un producto puede tener diferentes precios a lo largo del tiempo. Se necesita mantener historial de cambios para auditoría, pero la UI del sitio público solo muestra el precio actual.

Se evaluaron dos enfoques:
1. **Precio único por producto:** campo `price` en la tabla `products`. Sin historial.
2. **Tabla de precios con vigencias:** rango `valid_from` / `valid_until` por registro, soporte de precios programados.
3. **Tabla de precios con flag `is_current`:** historial plano, un solo registro activo marcado como actual.

---

## Decisión

**Se usa la tabla `product_prices` con flag `is_current`.**

Cada cambio de precio crea un registro nuevo en `product_prices`. El precio vigente es el registro con `is_current = true`. Los registros anteriores quedan como historial permanente (soft delete disponible pero no requerido por flujo normal).

```sql
product_prices
  id
  product_id
  sale_amount      -- precio de venta
  cost_amount      -- costo interno (visible solo para owner/admin)
  currency         -- 'MXN' por default
  is_current       -- BOOLEAN: true solo en el precio vigente
  created_by
  deleted_at       -- soft delete disponible
  created_at
```

---

## Razones

**Historial de auditoría sin complejidad.** El negocio necesita saber "cuánto costaba X producto el mes pasado", principalmente para reportes internos. El historial plano con `is_current` cubre esto sin lógica de rangos de fechas.

**Evitar precios programados en MVP.** Los precios programados (`valid_from` / `valid_until`) requieren:
- Un job/cron que active/desactive precios automáticamente
- UI adicional para seleccionar fechas de vigencia
- Lógica de validación de solapamiento de rangos
- Pruebas adicionales de casos borde (¿qué pasa si dos vigencias se solapan?)

Este nivel de complejidad no está justificado para el MVP de una pastelería que actualiza precios manualmente y con baja frecuencia.

**Operación simple.** El flujo admin es: admin cambia el precio → se crea un registro nuevo con `is_current = true` → el registro anterior queda con `is_current = false`. Sin lógica de scheduler ni jobs de fondo.

**`cost_amount` separado de `sale_amount`.** Se decidió separar el costo interno del precio de venta en la misma tabla de historial, para que el historial de márgenes también quede registrado. El `cost_amount` solo es visible para roles `owner` y `admin`.

---

## Consecuencias

**Positivas:**
- Sin jobs de fondo para gestionar vigencias
- UI admin mínima: un formulario de nuevo precio, sin selección de fechas
- La API pública solo necesita `WHERE is_current = true` para obtener el precio actual
- Costo de migración futuro bajo si se requieren vigencias: agregar columnas `valid_from` / `valid_until` sin romper el `is_current` existente

**Negativas / trade-offs:**
- No es posible programar un cambio de precio futuro (ej. "subir precio el lunes a las 00:00")
- Si un admin olvida actualizar el precio manualmente, el precio viejo seguirá activo
- Los reportes de "precio en una fecha específica" requieren un query sobre `created_at` del historial, no simplemente `WHERE valid_at BETWEEN x AND y`

**Límites de esta decisión:**
Si el negocio requiere precios programados (ej. precio especial de temporada navideña), será necesario agregar columnas de vigencia y un job scheduler. La tabla ya tiene la estructura base para esa extensión.
