# Editorial Publishing Rules

Objetivo: definir reglas mínimas de publicación para evitar contenido incompleto en web pública.

Estados editoriales base:
- `draft`
- `published`
- `archived`

Soft delete:
- entidades operativas principales usan soft delete; contenido eliminado no debe salir en API pública.

## Reglas por módulo

## Categories
- `IMPLEMENTED`:
  - flujo de estados y publicación
- `PARTIAL`:
  - endurecer regla de traducción mínima ES antes de publicar

Regla objetivo de cierre:
- No publicar categoría si `name` ES está vacío.

## Products
- `IMPLEMENTED`:
  - publicación por estado
  - precio y media asociados
- `PARTIAL`:
  - endurecer validación de publicación (ej. nombre ES + precio actual válido)

Regla objetivo de cierre:
- Publicación bloqueada si falta nombre ES o precio actual.

## Promotions
- `IMPLEMENTED`:
  - publicación, vigencia y prioridad
- `PARTIAL`:
  - checklist editorial opcional (banner/CTA) según políticas de negocio

Regla objetivo de cierre:
- Para `published`, validar consistencia mínima de copy + ventana (si aplica) + media.

## Locations
- `IMPLEMENTED`:
  - CRUD y publicación
- `PARTIAL`:
  - exigir campos críticos para publicar

Regla objetivo de cierre:
- Publicación bloqueada si faltan datos base de contacto/ubicación según política definida.

## Galleries
- `IMPLEMENTED`:
  - publicación de galerías con items
- `PARTIAL`:
  - política editorial mínima de galería (ej. al menos 1 item para publicar)

Regla objetivo de cierre:
- No publicar galería vacía (si producto lo define como obligatorio).

## Site settings
- `IMPLEMENTED`:
  - payload estable público
- `PARTIAL`:
  - UI de admin para flags editoriales completos

Regla objetivo de cierre:
- Toda visibilidad de canales debe ser editable desde admin.

## Política transversal de publicación

Recomendación operativa de cierre:
1. Validar prerequisitos por módulo al hacer `publish`.
2. Responder error de negocio claro cuando no cumpla.
3. Mantener reglas documentadas y testeadas.
4. No romper contratos API (usar nullables/arrays vacíos cuando aplique).
