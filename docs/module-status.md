# Module Status Matrix (Backend/Admin)

Leyenda de estado: `IMPLEMENTED` | `PARTIAL` | `PLANNED` | `FUTURE PHASE`

| Módulo | Estado | Alcance actual | Gap fino / pendiente | Dependencia Frontend |
|---|---|---|---|---|
| Foundations | IMPLEMENTED | Monolito Laravel, MySQL 8, R2, rutas web/api separadas | Hardening operativo continuo | Alta |
| Auth + RBAC | IMPLEMENTED | Roles owner/admin/editor/viewer, policies por módulo | Gestión avanzada de usuarios/roles como producto interno | Media |
| Categorías | PARTIAL | CRUD admin + API `/categories` + estados/soft delete | Endurecer reglas de publicación con traducción mínima | Alta |
| Productos | IMPLEMENTED | CRUD, slug, relación categoría, create con precio e imágenes, API list/detail | Ajustes de UX editorial fina en administración de imágenes | Alta |
| Pricing simple | IMPLEMENTED | Precio actual + historial + un solo current | Mayor cobertura edge cases | Alta |
| Media + R2 | PARTIAL | Librería, upload, asociación producto, soft delete, URLs públicas | UX explícita de imagen principal/orden si negocio la exige | Alta |
| Promociones | IMPLEMENTED | CRUD, prioridad, vigencia, relación producto, API activa ordenada | Cobertura editorial/QA incremental | Alta |
| Locations | PARTIAL | CRUD + geodatos/contacto + API `/locations` | Reglas estrictas de publicación con campos críticos | Alta |
| Site Settings | PARTIAL | Contacto/redes + API estable con `visibility_flags` | UI completa para editar todos los flags | Alta |
| Galleries | PARTIAL | CRUD galerías/items + API `/galleries` y `/galleries/{slug}` | No existe endpoint plano `/gallery` (decisión explícita) | Media |
| Public API Contract | PARTIAL | OpenAPI + docs + endpoints operativos | Congelar contrato final BE/FE para delivery estable | Alta |
| Testing backend | PARTIAL | Tests API pública pasando | Tests de contrato/editorial adicionales | Baja |
| Delivery docs | PARTIAL | Deployment/testing/README | Consolidar playbook operativo multi-cliente | Baja |

## Resumen ejecutivo

- Core operativo actual: **usable para delivery** de Web Platform v1.
- Estado global: **PARTIAL-CLOSE**.
- Bloques de cierre inmediato: endurecimiento editorial + congelación de contrato API + checklist release/onboarding por cliente.
