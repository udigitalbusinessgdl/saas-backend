# ADR 0008 — Módulo "Portal"

**Estado:** Aceptado
**Fecha:** 2026-04-26
**Autores:** Equipo Udigital

---

## Contexto

Antes de este sprint, la administración del contenido del sitio público estaba dispersa:
"Configuración" (site settings) y "Galería" estaban como items top-level del sidebar.
El esquema de DB ya contemplaba `blog_posts`, `testimonials` y `page_blocks` (creadas en
sprint 1) pero sin admin ni API.

Los founders pidieron tres módulos nuevos para el sitio público: blog, testimonios y
colaboradores. Si se agregaban como entradas top-level más, el sidebar quedaba con 12+
items planos, sin jerarquía visual. Además, la "Configuración" actual también es
"contenido del portal" (CTAs, hero, contactos).

## Decisión

Agrupar bajo un nuevo concepto **"Portal"** todo lo que afecta al sitio público
editable, dejando como items top-level únicamente el catálogo (Categorías, Productos,
Promociones, Media, Sucursales) y operaciones (Dashboard, Usuarios).

El grupo Portal queda como `<details>` colapsable en el sidebar, default **abierto** si la
ruta activa pertenece a uno de sus hijos. Submódulos:

1. **Configuración general** (renombrado desde "Configuración" — `site_settings`)
2. **Galería** (movida desde top-level, sin cambios funcionales)
3. **Blogs** (`blog_posts` + `blog_post_translations`, ya existían en schema)
4. **Testimonios** (`testimonials` + `testimonial_translations`, ya existían)
5. **Colaboradores** (tabla nueva — migración `2026_04_25_000001_create_collaborators_table`)

## Alcance del sprint

- Migration nueva: `collaborators` + `collaborator_translations`.
- Modelos, policies (vía `AuthorizesViaTenantUser`), services, FormRequests,
  controllers admin y vistas (index/create/edit) para los 3 módulos nuevos.
- Endpoints públicos `/api/v1/blog-posts`, `/api/v1/testimonials`,
  `/api/v1/collaborators` siguiendo patrón de `/galleries`.
- Picker de imagen reusable: `resources/views/admin/partials/_media-picker.blade.php`
  (radios con thumbnails, max 60 imágenes activas — sin paginación por ahora).
- Sidebar reorganizado con grupo Portal colapsable.
- Tests: 31 nuevos (CRUD admin x3, isolation cross-tenant x3, contrato API público x3).

## Decisiones explícitas

- **Sin drag & drop para reordenar.** `sort_order` numérico en formulario. Si los
  catálogos crecen y se vuelve incómodo, considerarlo en sprint posterior.
- **SEO opcional en blogs.** `meta_title` y `meta_description` van dentro de un
  `<details>` "Avanzado / SEO" al final del form. Se abre automático si hay valores
  o si hubo errores de validación en esos campos.
- **`customer_title` y `rating` opcionales en testimonios.** No bloquean publicar.
  Por defecto `rating=5`.
- **Schema de colaboradores intencionalmente simple.** No se incluyen `years_with_company`
  ni separación entre `title` y `role_label`. Si un cliente lo pide, se agrega luego.
- **Redes sociales como JSON.** Whitelist en validación: `facebook`, `instagram`,
  `linkedin`, `twitter`. URLs vacías se filtran en `CollaboratorService::cleanSocial`
  para no guardar `{"facebook": ""}`.
- **`page_blocks` queda fuera del Portal por ahora.** El schema existe pero su admin
  vendría como un constructor de páginas en sprint posterior (fase 2 CMS).
- **MediaConstraints (cap 150 por tenant) aplica a media subida desde cualquier módulo.**
  Las nuevas vistas usan `_media-picker` que solo lista imágenes ya existentes en la
  librería, así que no tocan el cap directamente.

## Cosas que NO entran

- Versionado de posts / borradores autoguardados.
- Programar publicación a futuro (`published_at` se setea a `now()` al publicar; no
  hay scheduler).
- Workflow de aprobación editor → admin.
- Comentarios en posts.
- Tags/categorías de blog.
- Multi-idioma admin (todo en español, schema lo permite).

Cualquiera de estos entra a `deferred-decisions.md` si se vuelven relevantes.

## Rutas

| Admin                                    | API público                              |
|------------------------------------------|------------------------------------------|
| `admin.blog-posts.{index,create,edit}`   | `GET /api/v1/blog-posts` (paginado)      |
| `admin.blog-posts.{publish,archive,restore}` | `GET /api/v1/blog-posts/{slug}`      |
| `admin.testimonials.{index,create,edit}` | `GET /api/v1/testimonials`               |
| `admin.testimonials.{publish,archive,restore}` |                                    |
| `admin.collaborators.{index,create,edit}`| `GET /api/v1/collaborators`              |
| `admin.collaborators.{publish,archive,restore}` | `GET /api/v1/collaborators/{slug}` |

API pública mantiene el contrato existente: solo registros `published`, no soft-deleted,
ordenados por `sort_order` (testimonials/collaborators) o `published_at desc` (blog).

## Permisos

Mismas capabilities que el resto:
- `owner`, `admin`, `editor` → crear y editar.
- `owner`, `admin` → eliminar y restaurar.
- `owner`, `admin` → publicar y archivar.

Implementadas vía `BlogPostPolicy`, `TestimonialPolicy`, `CollaboratorPolicy` (todas
usan `AuthorizesViaTenantUser`).
