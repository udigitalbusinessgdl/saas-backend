# ADR 0002 — MySQL 8 en lugar de PostgreSQL

**Estado:** Aceptado
**Fecha:** 2026-04-17
**Autores:** Equipo Udigital

---

## Contexto

El esquema inicial del proyecto fue diseñado para PostgreSQL. Sin embargo, durante la fase de implementación se decidió migrar a MySQL 8 como motor de base de datos.

---

## Decisión

**Se usa MySQL 8** como motor de base de datos. El esquema completo fue adaptado de PostgreSQL a MySQL, incluyendo tipos de datos, enums y comportamiento de columnas.

---

## Razones

**Compatibilidad con Hostinger.** El entorno de producción objetivo es un servidor Hostinger compartido o VPS. MySQL es el motor estándar disponible y soportado en planes de hosting tradicional. PostgreSQL no siempre está disponible o bien configurado en estos entornos.

**Familiaridad del equipo.** El equipo tiene mayor experiencia operacional con MySQL (gestión de usuarios, backups, tuning básico).

**Laravel soporta ambos igualmente bien.** Eloquent abstrae las diferencias del motor en la mayoría de casos. La migración no requirió cambios en la lógica de negocio.

---

## Impacto técnico de la migración

Los cambios principales al adaptar el esquema de PostgreSQL a MySQL 8:

| Aspecto | PostgreSQL original | MySQL 8 adoptado |
|---|---|---|
| ENUMs | `ENUM('a','b')` nativo | `VARCHAR` con constraint de aplicación |
| JSON | `JSONB` | `JSON` (sin índices GIN) |
| `lang_code` | `VARCHAR(5)` | `VARCHAR(10)` para soportar BCP-47 completo |
| Soft deletes | `deleted_at TIMESTAMP` | Igual, sin cambio |
| Full-text search | `tsvector` / `pg_trgm` | Full-text MySQL (no usado en MVP) |

**ENUM como VARCHAR:** Se tomó la decisión deliberada de no usar `ENUM` de MySQL porque:
- Los ENUMs de MySQL son difíciles de alterar en producción (requieren `ALTER TABLE` que bloquea la tabla)
- Se prefiere validación de valores en la capa de aplicación (Form Requests y Eloquent Casts)
- Migración `0011` convierte columnas de estado a `VARCHAR`

**Sin impacto en Eloquent:** Los modelos y relaciones no requirieron cambios. Laravel maneja las diferencias de driver de forma transparente.

---

## Consecuencias

**Positivas:**
- Despliegue en Hostinger sin configuración adicional del motor
- Operación más simple para el equipo actual

**Negativas / trade-offs:**
- Sin `JSONB` de PostgreSQL: los campos `JSON` en MySQL no permiten índices parciales sobre propiedades internas (impacto mínimo en MVP, los campos JSON son para auditoría)
- Si en el futuro se requieren búsquedas full-text avanzadas, MySQL ofrece menos opciones que PostgreSQL con `pg_trgm`
- Cualquier migración futura de vuelta a PostgreSQL requeriría revisar las columnas `VARCHAR` que emulan ENUMs

**Consideraciones operacionales:**
- Backup: `mysqldump pastelerias_america > backup.sql`
- Charset: toda la BD usa `utf8mb4` obligatoriamente para soportar emojis y caracteres especiales del español
