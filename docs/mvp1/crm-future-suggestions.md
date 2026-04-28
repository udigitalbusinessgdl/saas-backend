# CRM — sugerencias para sprints posteriores

Backlog ordenado por valor / esfuerzo. Cada item lleva su disparador
(cuándo deja de ser sugerencia y entra al sprint).

---

## 1. Aceptar / rechazar citas con notificación al cliente

**Qué.** Estados extendidos en `appointments`: `pending → confirmed →
completed` y `pending → rejected`. Cuando admin confirma, dispara
`AppointmentConfirmedClientMail`. Cuando rechaza, dispara
`AppointmentRejectedClientMail` con `decision_note` obligatoria.

**Por qué.** El MVP solo permite marcar `completed/cancelled` después del
hecho. Sin "confirmed" el cliente no sabe si su cita está aceptada hasta
que el admin lo llame por fuera. Eso es ruido para el cliente y para el
admin.

**Disparador.** Primer tenant que pida explícitamente confirmar/rechazar
desde el sistema, o cuando el volumen de citas supere lo que el admin
puede contactar manualmente en el día.

**Implementación esperada.**
- Migración: extender `AppointmentStatus` enum (`Confirmed`, `Rejected`).
- 2 mailables nuevos.
- UI admin: botones "Confirmar" / "Rechazar" en `appointments/show.blade.php`
  con form expandible para `decision_note`.
- Tests para validar transiciones nuevas.

---

## 2. Integración con Google Calendar

**Qué.** Cuando admin confirma una cita, se crea evento en su calendar
(via Google Calendar API). El cliente recibe invitación ICS adjunta.
Cancelar la cita borra el evento.

**Por qué.** Sin esto, el admin tiene que duplicar manualmente las citas
confirmadas en su calendar personal. Doble trabajo y fuente de errores.

**Disparador.** Después de #1 (necesita estados confirmados). O cuando un
tenant pida la integración explícitamente.

**Implementación esperada.**
- OAuth flow del admin tenant para vincular su Google Calendar.
- Tabla `tenant_calendar_credentials` (similar a `tenant_smtp_credentials`).
- Service `CalendarSyncService::sync(Appointment)`.
- Hook en transición a `confirmed` que crea evento.
- Hook en transición a `cancelled`/`rejected` que borra evento.
- Fase 3: soporte iCal genérico para tenants sin Google.

---

## 3. Validación de slots / disponibilidad real

**Qué.** Tabla `tenant_calendar_availability` con slots disponibles
(día, hora_inicio, hora_fin, capacidad). El form público de citas valida
que `requested_at` caiga dentro de un slot disponible y no esté lleno.

**Por qué.** El MVP acepta cualquier fecha futura. El cliente puede pedir
una cita el domingo a las 3am y el admin la rechaza por defecto. Mala UX.

**Disparador.** Junto con #2 (calendar). O antes si surge tráfico real
de citas en horarios no laborales.

---

## 4. Asignación de leads/citas a vendedores

**Qué.** FK `assigned_to` en `leads` y `appointments`. Selector en el
admin. Filtro en listado por owner. Vista "mis leads" para vendedores.

**Por qué.** Si el tenant tiene varios vendedores (común en inmobiliarias),
sin asignación se duplica trabajo o se cae al piso.

**Disparador.** Cuando un tenant tenga >1 user con role `editor` o
necesidad explícita de pipeline distribuido.

**Implementación esperada.**
- Migración: agregar columna a ambas tablas.
- UI: dropdown de asignación en show.
- Permission: cualquier admin puede asignar; el assigned ve el lead aunque
  no sea admin (extender policies).
- Dashboard: card "leads asignados a mí" para roles distintos a admin/owner.

---

## 5. Pipeline kanban de leads

**Qué.** Vista alternativa al listado tabular: columnas por estado con
drag-and-drop entre ellas. Cada tarjeta muestra cliente + producto + fecha.

**Por qué.** Visualización mucho más natural para el flujo de ventas.
Los CRMs comerciales (Pipedrive, HubSpot) tienen kanban como vista default.

**Disparador.** Después de #4 (asignación). El kanban sin owner es solo
visualmente bonito; con owner se vuelve operativo.

---

## 6. Lead scoring simple

**Qué.** Heurística que asigna un score 0-100 a cada lead nuevo según:
- Producto (precio alto → score alto).
- Velocidad de respuesta histórica del tenant (si ya tiene won con
  perfiles similares).
- Mensaje incluido (sí/no).
- Teléfono con formato válido del país.

**Por qué.** En tenants con +50 leads/semana, ordenar por score ayuda al
vendedor a contactar primero a los que más probablemente cierren.

**Disparador.** Tenant con flujo alto que se queja de "no doy abasto".

**Implementación esperada.**
- Columna `score` en `leads` (0-100, computed).
- Service `LeadScoringService::compute(Lead)` callable en `created` event.
- Filtro/orden por score en index.

---

## 7. CAPTCHA (Cloudflare Turnstile)

**Qué.** Reemplazar el honeypot por Turnstile (gratis, sin tracking) en
los formularios públicos. El frontend renderiza el widget; el backend
valida el token con la API de Cloudflare antes de aceptar el lead/cita.

**Por qué.** Honeypot detecta bots tontos. Bots sofisticados (scrapy +
Playwright) lo evaden. Si el spam crece, Turnstile es la siguiente línea
de defensa sin agregar fricción para humanos.

**Disparador.** Cuando un tenant reporte >10 leads spam/día tras filtrar
honeypot. O proactivamente antes del primer cliente con tráfico orgánico
fuerte.

**Implementación esperada.**
- Variable env `TURNSTILE_SITE_KEY` / `TURNSTILE_SECRET_KEY`.
- Middleware `verify-turnstile` aplicado a los endpoints públicos.
- Frontend: widget en los forms.

---

## 8. Webhooks outbound

**Qué.** Cuando se crea un lead o cita, disparar un POST a una URL
configurable por el tenant. Permite integraciones tipo Zapier/Make sin
que el tenant tenga que pedirnos que escribamos su integración específica.

**Por qué.** Hace al sistema extensible sin código nuestro. Tenants
avanzados pueden enviar leads a su CRM externo, sheets, lo que sea.

**Disparador.** Primer tenant que pida "manda los leads a mi Pipedrive".

**Implementación esperada.**
- Tabla `tenant_webhooks(tenant_id, event, url, secret, enabled)`.
- Listener de `LeadCreated` / `AppointmentCreated` events.
- Job en cola con retry + signing HMAC del payload.
- UI admin > Integraciones > Webhooks.

---

## 9. Recordatorios automáticos de citas

**Qué.** 24h antes de una cita confirmada, mail al cliente recordándola.
Opcionalmente SMS si configura proveedor.

**Por qué.** Reduce no-shows. Estándar en cualquier sistema de citas.

**Disparador.** Después de #1 (confirmar/rechazar). Sin "confirmed" no
hay sobre qué disparar recordatorios.

**Implementación esperada.**
- Scheduled job que corre cada hora buscando citas confirmed con
  `requested_at` entre 23h y 25h.
- `AppointmentReminderClientMail`.

---

## 10. Cancelación por el cliente con link único

**Qué.** En el correo de confirmación al cliente, incluir link
"Cancelar mi cita" con token único. Click → cancela sin requerir login.

**Por qué.** El cliente no tiene cuenta en el sistema. La única forma
actual de cancelar es escribir/llamar al tenant. Self-service reduce
fricción.

**Disparador.** Después de #1.

---

## 11. Métricas de conversión

**Qué.** Dashboard del super-admin con métricas:
- Tasa de conversión `lead → won` por producto y por tenant.
- Tiempo medio entre `new` y `contacted`.
- Tiempo medio entre `contacted` y `won`.
- Heatmap de mejores horarios de captura.

**Por qué.** Para Udigital (super-admin) decidir qué tipos de tenant
tienen mejor unit economics. Para vender el SaaS necesitas saber esto.

**Disparador.** Después de tener 3+ tenants en producción con volumen
suficiente para que las métricas no sean ruido.

---

## 12. Campo `notifications_email` en tenants

**Qué.** Columna nueva `tenants.notifications_email`. Si está set, se usa
como destino de avisos administrativos. Si está null, se usa
`tenant_smtp_credentials.from_address` como fallback (el comportamiento
actual).

**Por qué.** Hoy la notificación al admin va al mismo buzón configurado
como `from_address` del SMTP. Funciona pero acopla "remitente" con
"destinatario". Algunos tenants querrán separarlos (ej: enviar desde
`pedidos@` pero recibir avisos en `gerente@`).

**Disparador.** Primer tenant que reporte el inconveniente.

**Implementación esperada.**
- Migración + campo en form de tenant (super-admin).
- Helper `Tenant::notificationsInbox()` con la cascada
  `notifications_email ?? smtp.from_address`.
- Refactor de `CrmNotifier::adminInbox()` para usar el helper.

---

## 13. Edición manual de leads/citas desde admin

**Qué.** Poder corregir un email mal escrito, un teléfono mal capturado,
sin tener que crear un nuevo registro.

**Por qué.** Decisión MVP: solo lectura para evitar manipular datos del
cliente. Si en producción el admin lo pide con frecuencia, se agrega.

**Disparador.** Quejas operativas reales — no especular.

---

## 14. Notas internas / historial de contactos

**Qué.** Tabla `lead_notes(lead_id, user_id, body, created_at)`. UI tipo
timeline en el detalle del lead. Permite registrar "llamé el martes,
quedó de pensar", "no contestó", etc.

**Por qué.** Sin esto, el seguimiento se pierde si el vendedor renuncia
o si otro vendedor toma el lead.

**Disparador.** Después de #4 (asignación). Sin owner, las notas son
caos.

---

## Cosas explícitamente FUERA de scope para CRM

- App nativa para vendedores (web responsive es suficiente).
- Integraciones con WhatsApp / SMS (canal de comunicación, no CRM).
- IA generativa para sugerir respuestas (overkill).
- Sincronización bidireccional con CRMs externos (HubSpot, Salesforce).
  Webhooks outbound (#8) cubre el caso 80%.
