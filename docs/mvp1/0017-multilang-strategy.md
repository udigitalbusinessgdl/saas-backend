# ADR 0017 — Estrategia multi-idioma (i18n)

**Estado:** Aceptado
**Fecha:** 2026-05-09
**Autores:** Equipo Udigital

---

## Contexto

El SaaS necesita soportar contenido en múltiples idiomas (mínimo `es` y `en`,
extensible). Un tenant en zona turística pidió la funcionalidad y a la fecha
hay schema preparado pero no operativo:

- Las 10 entidades de contenido tienen tabla `*_translations` con FK al padre,
  `lang_code` y unique compuesto `(entity_id, lang_code)`. Ver migrations
  `2026_04_17_*_create_*_table.php` y los modelos `*Translation`.
- Los modelos exponen `translations()` (HasMany) y `esTranslation()` (HasOne
  con `where('lang_code', 'es')`). Ese segundo accessor está hardcoded en 8
  controllers admin y en algunos services (`ProductService::store/update`
  inserta `lang_code => 'es'` literal).
- `app.locale` y `app.fallback_locale` están en `'es'`.
- No hay middleware ni helper que resuelva el locale del request, ni columna
  por tenant que limite los locales soportados.

El alcance es: hacer realmente operativos los locales múltiples sobre la
infraestructura existente, sin reescribir el modelo de datos ni romper la
API pública con clientes existentes.

---

## Decisión

### 1. Slug global único, no slug por idioma

`slug` permanece en la tabla padre con unique `(tenant_id, slug)`. Las URLs
públicas (admin, API) son las mismas en cualquier idioma.

**Razón:** mover el slug a `*_translations` con unique
`(tenant_id, lang_code, slug)` mejoraría SEO bilingüe pero requiere migration
no trivial, reescribir el routing público (`/api/v1/products/{slug}`), ajustar
todos los tests, y obligar al frontend React a manejar dos sets de slugs.
El SEO bilingüe diferenciado solo paga si el tenant invierte en SEO formal en
ambos idiomas — caso que no aplica al uso "turistas que ya conocen el
negocio". Si en el futuro un tenant lo necesita, la migración se hace a
demanda.

### 2. Publicación parcial con fallback al idioma primario

Una entidad puede publicarse aunque tenga sólo la traducción del
`default_locale` del tenant. Los demás locales se sirven con fallback al
primario y se marcan visualmente en el admin como "falta traducción EN".

**Razón:** bloquear publicación hasta tener N traducciones llenas castiga la
operación normal del tenant (la mayoría del contenido existe primero en
español; el inglés se traduce después). El fallback es invisible para el
end-user (recibe contenido legible) y trazable en el admin para que el editor
pueda priorizar.

### 3. Locale del cliente final: explícito en el payload

El frontend público pasa `customer_locale` al crear `orders`, `leads` y
`appointments`. Se persiste en columnas dedicadas
(`orders.customer_locale`, `leads.customer_locale`,
`appointments.customer_locale`). El email transaccional se envía en ese
locale. Si la columna es `null` (cliente legacy), se usa
`tenant.default_locale`.

**Razón alternativas descartadas:**
- `Accept-Language` del navegador: poco confiable; CDN/proxy tiran el header.
- Idioma primario del tenant siempre: rompe el caso de uso del visitante en
  inglés.

### 4. UI del admin queda en español; sólo el contenido editorial es bilingüe

El chrome del admin (menús, botones, validaciones, mensajes flash) se
mantiene en español. Lo que se traduce es el contenido editado por el tenant
(productos, posts, etc.). Tampoco se internacionalizan los catálogos del
super-admin a nivel UI — el super-admin es exclusivamente de Udigital.

**Razón:** los dueños/staff de las pastelerías mexicanas leen español. El
trabajo de internacionalizar todos los Blade strings y JS strings
(~2-3 días) no compra valor para el caso real. Si en el futuro hay un
operador anglo, se trata como sprint aparte.

### 5. Opt-in por tenant (`tenants.supported_locales`)

Cada tenant declara qué locales ofrece (default `["es"]`). La UI del admin
sólo muestra tabs por locale para los tenants que tengan más de uno
configurado. El resolver de la API pública sólo acepta locales del set del
tenant; si pide otro, cae al `default_locale`.

**Razón:** tenants mono-idioma no ven la complejidad UI. Tenants bilingües
la ven sólo donde aplica.

### 6. `lang_code` ya es `VARCHAR(10)` (BCP-47) — sin trabajo adicional

Verificación al implementar: las 10 tablas `*_translations` ya nacieron con
`string('lang_code', 10)`. La migración `2026_04_17_000012_alter_lang_code_to_varchar.php`
amplió `product`, `product_category` y `promotion` (que originalmente eran
`char(2)`) a `VARCHAR(10)`. Las otras 7 (`blog_post`, `video`, `gallery`,
`testimonial`, `location`, `page_block`, `collaborator`) siempre fueron así.

Resultado: BCP-47 (`es-MX`, `en-US`, `en-GB`) soportado sin migration nueva.

---

## Componentes nuevos en código

### `config/locales.php`
Single source of truth de los locales soportados a nivel sistema:

```php
return [
    'supported' => [
        'es' => ['label' => 'Español', 'native' => 'Español'],
        'en' => ['label' => 'Inglés',  'native' => 'English'],
    ],
    'default' => env('APP_LOCALE', 'es'),
];
```

### `App\Support\Locale`
Helper estático con `supported()`, `isSupported($code)`, `default()`,
`labelFor($code)`. Centraliza el conocimiento.

### `App\Models\Concerns\HasTranslations` (trait)
Provee:
- `translation(?string $locale = null)` — devuelve la traducción del locale
  pedido o cae al `tenant.default_locale` o al `app.fallback_locale`.
- `translatedAttribute($attr, ?string $locale = null)` — atajo para leer un
  atributo de la traducción resuelta.
- `hasTranslation(string $locale)` — útil para indicadores de completitud.
- `missingLocales()` — para indicar en admin qué traducciones faltan.

Reemplaza el patrón actual `$model->esTranslation` (que se preserva por
compatibilidad pero se desaconseja en código nuevo).

### Componente Blade `<x-admin.translatable-tabs>`
Renderiza tabs por locale soportado por el tenant. Cada tab contiene los
inputs de la traducción (nombre, descripción, etc.). Los tabs se ocultan si
el tenant tiene un solo locale (UI legacy mono-idioma).

### `App\Services\Translation\TranslationUpserter`
Servicio genérico que recibe un modelo padre, los datos validados (con la
estructura `name => ['es' => 'Pastel', 'en' => 'Cake']`) y los locales del
tenant, e itera haciendo `updateOrCreate` por `(parent_id, lang_code)`. Evita
repetir el patrón en 10 services.

### Middleware `App\Http\Middleware\ResolveLocale`
Aplicado a `/api/v1/*`:
1. Lee `?lang=` o header `Accept-Language`.
2. Si el locale pedido está en `tenant.supported_locales`, lo activa.
3. Si no, usa `tenant.default_locale`.
4. `app()->setLocale($locale)`.

Las API Resources usan `$model->translation()` (sin arg) que respeta
`app()->getLocale()`.

---

## Schema changes

```sql
-- Tenants: opt-in y primario
ALTER TABLE tenants
  ADD COLUMN supported_locales JSON NULL,
  ADD COLUMN default_locale CHAR(5) NOT NULL DEFAULT 'es';

-- Customer locale (para email transaccional)
ALTER TABLE orders       ADD COLUMN customer_locale CHAR(5) NULL;
ALTER TABLE leads        ADD COLUMN customer_locale CHAR(5) NULL;
ALTER TABLE appointments ADD COLUMN customer_locale CHAR(5) NULL;

-- BCP-47 en todas las tablas de traducciones: ya está en VARCHAR(10)
-- desde la creación de cada tabla. Sin trabajo adicional.
```

`videos` y `page_blocks` tienen schema de translations pero **no tienen
admin ni modelo Eloquent implementados**. Quedan listos para cuando se
construya su admin.

Backfill: `UPDATE tenants SET supported_locales = '["es"]' WHERE supported_locales IS NULL`.

---

## Trade-offs aceptados

**El frontend público debe pasar `?lang=`.** Si no lo pasa, recibe el
`default_locale` del tenant. El frontend de Pastelería América no necesita
cambios — sigue recibiendo español. El frontend de un tenant bilingüe debe
implementar selector y enviar el param.

**Slug colisiones entre idiomas.** Como el slug es global por
`(tenant_id, slug)`, dos productos con el mismo nombre traducido caerían en
slug colisión y el `uniqueSlug()` agregaría sufijo `-2`, `-3`. Aceptable
mientras el tenant gestione manualmente los slugs.

**Tests duplicados parcialmente.** Los tests existentes asumen `es`. Algunos
tests críticos (publicación, listados públicos, emails) se extienden con
escenarios EN para validar fallback. No se duplica todo el suite — sólo las
rutas que tocan traducción.

**El admin no internacionaliza sus mensajes flash.** "Producto creado"
seguirá siendo siempre en español en el admin. Si un tenant pide editores
anglo, se hace en sprint aparte.

---

## Plan de migración (entornos sin datos productivos)

Como no hay datos productivos al 2026-05-09, las migraciones se aplican
directamente con `migrate` (no se requiere downtime ni backfill complejo).
Los tests se ajustan en el mismo PR.

Si el sistema ya tuviera datos en producción, el plan sería:
1. Aplicar migrations aditivas (todas son aditivas excepto el `MODIFY` que
   amplía sin perder datos).
2. Backfill de `supported_locales = ["es"]`, `default_locale = "es"` en
   tenants existentes.
3. Deploy del código.

---

## Estado de la implementación al 2026-05-10

**Fase 0 (foundation):** completa.
- `config/locales.php`, `App\Support\Locale`, `App\Models\Concerns\HasTranslations`.

**Fase 1 (data model):** completa.
- Migrations: `tenants.supported_locales` (JSON, default `["es"]`),
  `tenants.default_locale` (CHAR(5), default `'es'`), `customer_locale`
  en `orders`, `leads`, `appointments`. `lang_code` ya estaba en VARCHAR(10).

**Fase 2A (componente + servicio):** completa.
- `<x-admin.translatable-tabs>`, `App\Services\Translation\TranslationUpserter`,
  `App\Services\Translation\TranslationRules`,
  `App\Http\Requests\Concerns\NormalizesTranslationPayload`.

**Fase 2B (admin tenant):** completa.
- Backend (FormRequests, Services, modelos): los 8 entes (`Product`,
  `ProductCategory`, `BlogPost`, `Promotion`, `Collaborator`, `Gallery`,
  `Location`, `Testimonial`) usan `TranslationRules` + `TranslationUpserter`,
  con compat legacy via `NormalizesTranslationPayload` (tests/seeders/factories
  que mandan `name` directo siguen funcionando — el trait los envuelve en
  `translations[primary][name]`).
- UI con tabs ES/EN: aplicado a los 8 entes — directo en blades
  (`categories`, `galleries`, `locations`, `promotions`) y vía `_form` partial
  (`blog-posts`, `collaborators`, `testimonials`, `products`).
- Controllers admin eager-load `translations` para que tabs y chip vean
  todos los locales.

**Fase 3 (API pública):** completa.
- `App\Http\Middleware\ResolveLocale` aplicado a `/api/v1/*`
  (alias `resolve.locale`). Resuelve `?lang=` o `Accept-Language`,
  valida contra `tenant.supported_locales`, hace fallback al primario,
  setea `app()->setLocale()` y agrega header `Content-Language`.
- Los 8 controllers públicos (`Product`, `Category`, `Promotion`,
  `BlogPost`, `Gallery`, `Location`, `Testimonial`, `Collaborator`) +
  `OrderController` migrados a `$model->translation()` con fallback.
  Devuelven `meta.locale` en la respuesta para que el frontend sepa qué
  locale recibió.

**Fase 4 (emails):** parcial.
- `lang/es/emails.php` y `lang/en/emails.php` con strings de subjects
  (orders, leads, appointments).
- `OrderConfirmationMail` y `OrderReadyForPickupMail` usan `__()` para el
  subject. `OrderService` les pasa `->locale($order->customer_locale)` antes
  de enviar. Helper `emailLocale()` con fallback.
- **Pendiente:** los templates Blade (`resources/views/emails/order/*.blade.php`)
  siguen con strings hardcoded en español. Para que el cuerpo del email
  también respete el locale, migrar strings a `__('emails.order.confirmation.*')`
  con keys nuevas en los lang files. Drop-in por template.
- **Pendiente:** los demás Mailables (CRM: `LeadCreatedClientMail`,
  `LeadCreatedAdminMail`, `AppointmentRequestedClientMail`,
  `AppointmentRequestedAdminMail`; admin: `PasswordResetMail`,
  `TenantWelcomeMail`) repiten el patrón. Drop-in: subject con `__()`,
  setear `->locale($model->customer_locale ?? $tenant->default_locale)` en
  el dispatch.

**Fase 5 (tests):** completa. Los 7 tests legacy migrados a
`translations.{primary}.{field}`. Cobertura nueva agregada:
`HasTranslationsTraitTest` (5), `ResolveLocaleMiddlewareTest` (4),
`TenantLocalesTest` (5). Suite final: 396 pass, 16 fail (todas
preexistentes — verificado con `git stash`).

**Fase super-admin (gestión de locales):** completa.
- `StoreTenantRequest` y `UpdateTenantRequest` aceptan `supported_locales[]`
  (multiselect) y `default_locale` (radio). Validación cruzada en
  `withValidator()`: el primario debe estar en supported_locales.
- Componente `<x-super-admin.locales-selector>` (checkbox + radio side-by-side)
  integrado en el form compartido `<x-super-admin.tenant-form>`.
- Política soft-delete: quitar locale de `supported_locales` no borra las
  filas `*_translations` correspondientes. La API y el admin dejan de
  servirlas; reactivar el locale las recupera intactas.
- `TenantController::store/update` persiste los nuevos campos.
- Indicador visual `<x-admin.translation-chip>` en los 8 listings admin
  (chip "i18n ✓" o "Falta EN" cuando el tenant es bilingüe).

## Catálogos super-admin (lead_types, appointment_types, product_types)

Diferidos. Razón: son globales (sin tenant_id), tienen JSON
`attributes_schema` con strings anidados (`label`, `options[].label`, `help`)
que requieren un esquema de traducción no trivial, y la UI super-admin se
mantiene en español por la decisión §4.

**Workaround para tenants bilingües:** el super-admin crea dos catálogos
(`quote-es`, `quote-en`) con los mismos atributos, y el tenant asigna el
adecuado según el frontend público que va a apuntar al SaaS. Funcional para
el caso real, sin código adicional.

**Cuándo sí implementarlo:** cuando un tenant pida tener UN catálogo con UI
bilingüe en su admin (no es el caso al 2026-05-10).

## Sprints futuros (fuera del alcance de este ADR)

- Slug por idioma (cuando un tenant haga SEO bilingüe serio).
- UI del admin internacionalizada.
- Catálogos super-admin con tabla de traducciones (ver sección anterior).
- Traducción automática asistida (DeepL / GPT) con flag manual de revisión.
- Detección automática de idioma del visitante en el frontend (responsabilidad
  del repo `pasteler-a-am-rica-digital`).
- `videos` y `page_blocks` admin (cuando se implementen).

---

## Referencias

- `docs/mvp1/0007-multi-tenant-strategy.md` — define `tenant_id` global scope.
- `docs/mvp1/0014-product-types.md` — schema `attributes` con metadata por tipo.
- Migrations `2026_04_17_*_create_*_table.php` — schema base de translations.
- `app/Models/{Product,BlogPost,...}.php` — relación `translations()` actual.
