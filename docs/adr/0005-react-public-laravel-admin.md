# ADR 0005 — React para sitio público, Laravel para admin y API

**Estado:** Aceptado
**Fecha:** 2026-04-17
**Autores:** Equipo Udigital

---

## Contexto

El proyecto tiene dos audiencias completamente distintas:

- **Visitantes del sitio público:** clientes de la pastelería que navegan el catálogo, ven promociones y buscan información de contacto. Expectativa: sitio rápido, visual, con buena experiencia móvil.
- **Staff admin:** empleados que gestionan productos, precios, media y promociones desde un panel interno. Expectativa: formularios CRUD funcionales, confiables, en español.

Se evaluó construir todo con un solo framework (solo Laravel+Blade, o solo React con backend API) versus separar el sitio público del admin.

---

## Decisión

**El sitio público es una SPA React 18 independiente** (`pasteler-a-am-rica-digital/`). Consume la API pública JSON de Laravel en `/api/v1/*`.

**El panel admin es Blade** servido directamente por Laravel (ver ADR 0001 y ADR 0006). No comparte código de frontend con el sitio React.

**La API pública** vive en el mismo proceso Laravel que el admin, bajo el prefijo `/api/v1/`.

---

## Razones

**El sitio público necesita experiencia diferente al admin.** La SPA React permite:
- Transiciones de página sin recargas completas
- Animaciones y componentes interactivos (carrusel de promociones, galería)
- Control total del bundle de CSS y JavaScript por parte del equipo de diseño
- Potencial para SSR/SSG en el futuro si se requiere SEO

Blade es excelente para formularios admin pero no es la herramienta óptima para construir una experiencia de sitio público moderna.

**La API pública es simple y estable.** Los endpoints `/api/v1/*` solo exponen datos publicados. No hay autenticación, no hay mutaciones desde el sitio público. Esta simplicidad facilita que React consuma la API directamente sin complejidad adicional.

**Separación de equipos posible.** El equipo de diseño/frontend puede trabajar en la SPA React de forma independiente al equipo backend. El contrato es la API pública JSON.

**El admin no necesita reactividad de SPA.** Los formularios CRUD del admin funcionan perfectamente con Blade + posts HTTP estándar. La complejidad de un admin React no se justifica para las operaciones actuales.

---

## Trade-offs de esta separación

| Aspecto | Consecuencia |
|---|---|
| Dos repositorios/directorios | El frontend React y el backend Laravel evolucionan independientemente |
| Sin SSR en React | Si el SEO del sitio público se vuelve crítico, habría que migrar a Next.js u SSR |
| CORS | La API pública debe tener `CORS` configurado para el dominio del sitio React |
| Deploy independiente | El sitio React se despliega como archivos estáticos; el backend en subdominio admin |
| Sin compartir autenticación | Los visitantes del sitio público no tienen sesión ni cuenta. Si en el futuro se requiere login de clientes, habría que agregar autenticación API (Sanctum) |

---

## Consecuencias

**Positivas:**
- Sitio público con experiencia visual moderna sin comprometer la solidez del admin Blade
- Backend libre de preocuparse por la UI pública; solo expone datos limpios via JSON
- El sitio React puede desplegarse en Cloudflare Pages, Vercel o cualquier CDN estática

**Negativas / trade-offs:**
- Dos proyectos que mantener; si un desarrollador trabaja en ambos necesita contexto de los dos stacks
- La API pública no está versionada actualmente más allá del prefijo `v1`; cambios breaking requieren coordinación entre los dos proyectos

**Pendiente de confirmar:**
- Dominio final del sitio React público (¿`pasteleriaamerica.mx` o `www.pasteleriaamerica.mx`?)
- Configuración de CORS en Laravel para ese dominio
- Si el sitio React necesita SEO fuerte a corto plazo, evaluar migración a Next.js
