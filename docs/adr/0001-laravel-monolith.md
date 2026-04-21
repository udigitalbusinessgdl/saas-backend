# ADR 0001 — Laravel monolito para backend y admin

**Estado:** Aceptado
**Fecha:** 2026-04-17
**Autores:** Equipo Udigital

---

## Contexto

Pastelería América necesita un sistema de gestión de contenido para administrar productos, precios, promociones y medios. El sistema tiene dos consumidores: el panel de administración interno (solo staff) y el sitio público React que consume una API JSON.

Se evaluó si conviene separar el panel admin en una aplicación independiente del backend API, o si ambas responsabilidades deben vivir en el mismo proceso Laravel.

---

## Decisión

**Se implementa un monolito Laravel 13** que sirve simultáneamente:

1. El panel de administración web vía Blade + Tailwind CSS (rutas `/admin/*`, sesión Laravel)
2. La API pública JSON (rutas `/api/v1/*`, sin autenticación)

No existe un proceso separado para el admin. Todo corre en el mismo entorno Laravel.

---

## Razones

### A favor del monolito en este caso:

**Escala del proyecto.** Es un sistema de gestión para una sola pastelería. El volumen de datos y tráfico no justifica la complejidad operacional de múltiples servicios.

**Equipo pequeño.** Un equipo reducido no puede gestionar eficientemente dos repositorios, dos pipelines de deploy, dos entornos de variables de ambiente y dos ciclos de QA independientes.

**Compartir lógica de dominio sin duplicación.** Los modelos Eloquent, validaciones, políticas de acceso y reglas de negocio son exactamente los mismos para el admin web y para la API. En una arquitectura separada habría que duplicar o extraer a una librería compartida.

**Sesión Laravel como autenticación admin.** El panel admin usa autenticación por sesión HTTP estándar de Laravel. Esto es seguro, simple de implementar y no requiere JWT ni tokens separados.

**Despliegue unificado.** Una sola aplicación Laravel significa una sola migración, un solo `artisan config:cache`, un solo proceso de deploy. En Hostinger (entorno objetivo) esto simplifica considerablemente la operación.

### Por qué no separar backend de admin:

Separar el admin en su propio frontend (ej. React admin) agregaría:
- Un segundo proceso de build y deploy
- Autenticación via API (JWT o Sanctum tokens) con su gestión de expiración y refresh
- Capa extra de serialización/deserialización para cada formulario admin
- Dos repositorios o un monorepo más complejo

El valor adicional no existe: el admin no necesita reactividad avanzada. Los formularios CRUD estándar son perfectamente manejables con Blade + Tailwind + mínimo JavaScript.

---

## Consecuencias

**Positivas:**
- Un solo repositorio y pipeline de CI/CD
- Blade permite renderizado server-side con lógica PHP directa (sin capa API intermedia para admin)
- Los modelos y servicios se comparten sin abstracción adicional
- Onboarding más simple: un solo framework, un solo entorno

**Negativas / trade-offs:**
- Si en el futuro se requiere un admin React (ej. para experiencia altamente interactiva), sería necesario exponer una API admin autenticada por tokens
- El frontend React público no puede reutilizar componentes del admin Blade

**Límites de esta decisión:**
Esta arquitectura es correcta para el MVP y fase de crecimiento inicial. Si el equipo crece significativamente o el admin requiere funcionalidades interactivas complejas (ej. editor drag-and-drop), re-evaluar la separación del frontend admin.
