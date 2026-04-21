# ADR 0006 — Blade + Tailwind CSS para el admin UI

**Estado:** Aceptado
**Fecha:** 2026-04-17
**Autores:** Equipo Udigital

---

## Contexto

El panel admin necesita un sistema de UI consistente, mantenible y rápido de desarrollar. Las opciones evaluadas fueron:

1. Bootstrap 5 con Blade
2. Tailwind CSS con Blade
3. Un framework de componentes admin pre-construido (Filament, Nova, Orchid)
4. React con Inertia.js

---

## Decisión

**Se usa Blade + Tailwind CSS** directamente, con componentes Blade reutilizables creados a mano para elementos repetidos (campos de formulario, botones de estado, badges, tablas).

No se usa un framework admin de terceros ni Inertia.js.

---

## Razones

**Tailwind es el estándar del proyecto.** El sitio React público usa Tailwind (via shadcn/ui). Usar Tailwind también en el admin mantiene coherencia conceptual en el equipo y elimina la necesidad de conocer un segundo sistema de clases CSS.

**Control total sin magia.** Frameworks admin como Filament o Nova facilitan mucho la configuración inicial, pero imponen convenciones propias sobre modelos, relaciones y permisos. Para un proyecto con lógica de negocio específica (pricing con historial, relaciones polimórficas de media, roles personalizados), esa magia puede convertirse en obstáculo.

**Sin JavaScript complejo en el admin.** Las operaciones admin son principalmente formularios CRUD estándar. No necesitan reactividad de SPA. Blade con peticiones HTTP estándar es suficiente y elimina una capa completa de complejidad.

**Tailwind con Vite es el setup estándar de Laravel.** Laravel 13 incluye Vite configurado por defecto. Agregar Tailwind no requiere configuración adicional significativa.

---

## Lineamientos de UI para el admin

### Componentes Blade reutilizables

Crear componentes anónimos o de clase en `resources/views/components/admin/` para elementos repetidos:

```
resources/views/components/admin/
├── button.blade.php          # Botón primario, secundario, peligro
├── badge-status.blade.php    # Badge de estado (publicado/borrador/archivado)
├── form-input.blade.php      # Input con label y mensaje de error
├── form-select.blade.php     # Select con label y mensaje de error
├── table.blade.php           # Wrapper de tabla con cabecera
├── card.blade.php            # Card contenedor
└── flash-message.blade.php   # Notificaciones de sesión
```

### Paleta y convenciones Tailwind

- **Color primario admin:** usar una paleta consistente (ej. `indigo-*` o definir variable en Tailwind config)
- **Estados de contenido:**
  - Publicado: badge verde (`bg-green-100 text-green-800`)
  - Borrador: badge amarillo (`bg-yellow-100 text-yellow-800`)
  - Archivado: badge gris (`bg-gray-100 text-gray-800`)
- **Acciones destructivas:** botones `bg-red-600 hover:bg-red-700`
- **Tipografía:** usar `font-sans` estándar de Tailwind

### Estructura de vistas

```
resources/views/
├── admin/
│   ├── layouts/
│   │   └── app.blade.php        # Layout principal del admin
│   ├── auth/
│   │   └── login.blade.php
│   ├── dashboard/
│   │   └── index.blade.php
│   ├── categories/
│   │   ├── index.blade.php
│   │   ├── create.blade.php
│   │   └── edit.blade.php
│   ├── products/
│   │   ├── index.blade.php
│   │   ├── create.blade.php
│   │   ├── edit.blade.php
│   │   ├── prices.blade.php
│   │   └── media.blade.php
│   ├── media/
│   │   └── index.blade.php
│   └── promotions/
│       ├── index.blade.php
│       ├── create.blade.php
│       ├── edit.blade.php
│       └── show.blade.php
└── components/admin/            # Componentes reutilizables
```

### Idioma

El admin opera completamente en español. Todos los textos de la UI deben usar el helper `__()` apuntando a `lang/es/admin.php`. Esto facilita una eventual internacionalización sin tocar las vistas Blade.

```php
// Ejemplo en Blade
{{ __('admin.products.title') }}
{{ __('admin.actions.publish') }}
```

---

## Consecuencias

**Positivas:**
- Sin dependencia de framework admin de terceros que pueda quedar sin mantenimiento
- Tailwind permite un admin visualmente limpio sin CSS custom
- Los componentes Blade son simples de leer, modificar y probar
- Sin JS complejo en el admin: menos bugs, menos deuda técnica

**Negativas / trade-offs:**
- Cada componente de UI debe construirse manualmente (más trabajo inicial vs. Filament)
- Sin funcionalidades avanzadas out-of-the-box como filtros de tabla o exportación CSV
- Si el admin crece en complejidad (ej. editor de contenido drag-and-drop), Blade se vuelve limitante

**Pendiente de confirmar:**
- Paleta de colores específica del admin (requiere decisión de diseño)
- Si se usará Alpine.js para interactividad mínima (modales de confirmación, toggles)
