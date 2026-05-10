@extends('legal._layout')

@section('title', 'Términos de Servicio')

@section('content')

<p>
    Estos Términos de Servicio (los <strong>“Términos”</strong>) regulan el acceso
    y uso de la plataforma <strong>{{ config('legal.brand_name') }}</strong>
    (el <strong>“Servicio”</strong>), operada por
    <strong>{{ config('legal.entity_name') }}</strong>
    ({{ config('legal.entity_type') }}, RFC <code>{{ config('legal.rfc') }}</code>),
    con domicilio en {{ config('legal.address') }}
    (en adelante, <strong>“{{ config('legal.brand_name') }}”</strong> o
    <strong>“nosotros”</strong>).
</p>

<p>
    Al contratar el Servicio, crear una cuenta o acceder al panel administrativo,
    el <strong>Cliente</strong> (la persona física o moral titular del negocio
    que utiliza el Servicio para operar su pastelería) acepta estos Términos en
    su totalidad. Si no está de acuerdo, debe abstenerse de usar el Servicio.
</p>

<h2 id="1-objeto">1. Objeto del Servicio</h2>

<p>
    {{ config('legal.brand_name') }} provee al Cliente, bajo modalidad SaaS
    (<em>Software as a Service</em>), un panel administrativo y una API pública
    para que el Cliente gestione su catálogo de productos, sus categorías,
    promociones, sucursales, galerías, configuración del sitio, recepción de
    pedidos en línea, leads y citas asociadas a su negocio de pastelería.
</p>

<p>
    El Servicio se entrega en arquitectura <strong>multi-tenant</strong>: la
    infraestructura y el software son compartidos entre todos los Clientes,
    pero los datos de cada Cliente están lógicamente aislados mediante un
    identificador propio (<code>tenant_id</code>) y políticas de acceso
    aplicadas a nivel de aplicación.
</p>

<h2 id="2-cuenta">2. Cuenta y credenciales</h2>

<ol>
    <li>
        El alta del Cliente es realizada por {{ config('legal.brand_name') }} a
        partir de la información proporcionada en el proceso de contratación.
    </li>
    <li>
        El Cliente designa al menos un usuario con rol <strong>“propietario”</strong>
        (<em>owner</em>), responsable de la cuenta. El propietario puede crear
        usuarios adicionales con roles de menor privilegio (admin, editor, viewer,
        location_admin) según los permisos del panel.
    </li>
    <li>
        El Cliente es <strong>el único responsable</strong> de la confidencialidad
        de las credenciales de acceso de sus usuarios y de toda actividad realizada
        bajo su cuenta. Debe notificar de inmediato a
        <a href="mailto:{{ config('legal.contact_email') }}">{{ config('legal.contact_email') }}</a>
        ante cualquier acceso no autorizado.
    </li>
</ol>

<h2 id="3-suscripcion">3. Suscripción, precio y vigencia</h2>

<ol>
    <li>
        El Servicio se contrata bajo el modelo de
        <strong>suscripción mensual recurrente</strong>, {{ config('legal.pricing_summary') }}.
        El precio aplicable se acuerda con el Cliente al momento de la contratación.
    </li>
    <li>
        La vigencia es de <strong>mes a mes</strong> y se renueva automáticamente
        al inicio de cada periodo, salvo cancelación previa por cualquiera de las
        partes.
    </li>
    <li>
        Cualquier ajuste de precio se notificará al Cliente con al menos
        <strong>30 días naturales de anticipación</strong> al periodo en que
        tomará efecto. El Cliente puede rechazar el ajuste cancelando antes
        de esa fecha.
    </li>
</ol>

<h2 id="4-pagos-stripe">4. Pagos del Servicio y pagos a través de Stripe</h2>

<h3>4.1 Pago de la suscripción</h3>
<p>
    El Cliente paga la mensualidad del Servicio mediante el método acordado
    (transferencia, tarjeta u otro). Las facturas se emiten conforme a la
    legislación fiscal mexicana aplicable.
</p>

<h3>4.2 Cobros a clientes finales del Cliente (Stripe BYO)</h3>
<p>
    El Servicio integra <strong>Stripe</strong> bajo el modelo
    <em>“Bring Your Own Keys”</em> (BYO): es el Cliente quien aporta sus propias
    credenciales de Stripe (<code>publishable_key</code>, <code>secret_key</code>
    y <code>webhook_secret</code>) y es titular de la cuenta de Stripe a través
    de la cual cobra a sus clientes finales.
</p>

<div class="legal-note">
    <strong>Importante:</strong> Los fondos de los pedidos en línea fluyen
    directamente del comprador final a la cuenta de Stripe del Cliente.
    {{ config('legal.brand_name') }} <strong>nunca recibe, retiene ni administra
    el dinero</strong> de las ventas del Cliente.
</div>

<p>El Cliente reconoce y acepta que:</p>
<ul>
    <li>
        Es <strong>el único responsable</strong> ante Stripe del cumplimiento
        de los términos de servicio de Stripe, KYC, prevención de fraude,
        manejo de <em>chargebacks</em>, reembolsos y cualquier obligación
        regulatoria derivada de aceptar pagos en línea.
    </li>
    <li>
        {{ config('legal.brand_name') }} no es procesador de pagos ni agregador,
        no obtiene comisión por transacción, y no participa en la relación
        comercial entre el Cliente y sus clientes finales.
    </li>
    <li>
        Los reembolsos parciales o totales en Stripe se ejecutan manualmente
        desde el dashboard de Stripe del Cliente. El panel del Servicio
        únicamente registra el cambio de estado de la orden a
        <code>refunded</code> y no dispara reembolsos automáticos.
    </li>
</ul>

<h2 id="5-uso-aceptable">5. Uso aceptable</h2>

<p>El Cliente se obliga a no utilizar el Servicio para:</p>
<ul>
    <li>Cargar contenido ilícito, infractor de derechos de terceros, difamatorio, obsceno o que constituya competencia desleal.</li>
    <li>Comercializar productos o servicios cuya venta esté prohibida o regulada de forma incompatible con el uso del Servicio.</li>
    <li>Vulnerar, sondear o probar la seguridad de la plataforma sin autorización escrita previa.</li>
    <li>Consumir recursos de forma desproporcionada al uso normal de un negocio de pastelería (p. ej., uso del almacenamiento de medios para fines ajenos al catálogo).</li>
    <li>Realizar ingeniería inversa, descompilar o intentar derivar el código fuente del Servicio.</li>
    <li>Revender, sublicenciar o transferir el acceso al Servicio a terceros sin consentimiento escrito de {{ config('legal.brand_name') }}.</li>
</ul>

<p>
    {{ config('legal.brand_name') }} podrá <strong>suspender</strong> el acceso
    de inmediato, sin reembolso, ante un incumplimiento que ponga en riesgo
    la integridad de la plataforma, de otros Clientes o de terceros.
</p>

<h2 id="6-propiedad">6. Propiedad intelectual y de los datos</h2>

<h3>6.1 Datos del Cliente</h3>
<p>
    Todo contenido cargado por el Cliente o sus usuarios al panel
    (catálogo, imágenes, descripciones, datos de clientes finales, etc.,
    los <strong>“Datos del Cliente”</strong>) es y permanecerá siendo
    <strong>propiedad del Cliente</strong>.
</p>
<p>
    El Cliente otorga a {{ config('legal.brand_name') }} una licencia limitada,
    no exclusiva y revocable, exclusivamente para almacenar, procesar y
    transmitir los Datos del Cliente en la medida estrictamente necesaria
    para prestar el Servicio.
</p>

<h3>6.2 Plataforma</h3>
<p>
    El software, el diseño, los textos, los modelos de datos, las APIs y la
    documentación del Servicio son propiedad exclusiva de
    {{ config('legal.brand_name') }}. Estos Términos no transfieren ningún
    derecho de propiedad intelectual sobre la plataforma al Cliente más allá
    del derecho de uso aquí concedido.
</p>

<h3>6.3 Portabilidad / exportación al término</h3>
<p>
    Al cancelar el Servicio, el Cliente podrá solicitar dentro de los siguientes
    <strong>30 días naturales</strong> una exportación de sus Datos del Cliente
    en formatos estándar (JSON, CSV o equivalentes). Pasado ese plazo,
    {{ config('legal.brand_name') }} podrá proceder al borrado definitivo
    conforme a la sección 8.
</p>

<h2 id="7-disponibilidad">7. Disponibilidad del Servicio</h2>

<p>
    {{ config('legal.brand_name') }} hará esfuerzos comercialmente razonables
    (<em>best-effort</em>) por mantener el Servicio disponible de forma continua,
    pero <strong>no garantiza un porcentaje de disponibilidad específico</strong>
    (no existe SLA contractual con penalidades en este plan).
</p>

<p>El Servicio puede no estar disponible por:</p>
<ul>
    <li>Mantenimientos programados, que se anunciarán cuando sea posible.</li>
    <li>Mantenimientos urgentes por seguridad.</li>
    <li>Fallas de proveedores de infraestructura subyacente (hosting, CDN, almacenamiento de medios, pasarela de pagos).</li>
    <li>Eventos de fuerza mayor.</li>
</ul>

<h2 id="8-cancelacion">8. Cancelación y consecuencias</h2>

<ol>
    <li>
        El Cliente puede <strong>cancelar la suscripción en cualquier momento</strong>
        mediante notificación a
        <a href="mailto:{{ config('legal.contact_email') }}">{{ config('legal.contact_email') }}</a>.
        La cancelación surte efectos al término del periodo mensual pagado en curso.
    </li>
    <li>
        <strong>No se otorgan reembolsos</strong> totales ni parciales por días
        no consumidos del periodo en curso al momento de la cancelación.
    </li>
    <li>
        {{ config('legal.brand_name') }} podrá cancelar o suspender el Servicio
        de inmediato en caso de: (i) impago de la mensualidad por más de 15 días
        naturales tras la fecha de vencimiento; (ii) incumplimiento grave de
        estos Términos; (iii) requerimiento de autoridad competente.
    </li>
    <li>
        Tras la cancelación y vencido el plazo de exportación de la sección 6.3,
        los Datos del Cliente se eliminarán de los sistemas activos. Podrán
        permanecer en respaldos cifrados por hasta 90 días adicionales antes
        de su borrado definitivo.
    </li>
</ol>

<h2 id="9-limitacion">9. Limitación de responsabilidad</h2>

<p>
    En la máxima medida permitida por la ley aplicable,
    {{ config('legal.brand_name') }} no será responsable por:
</p>
<ul>
    <li>Lucro cesante, pérdida de oportunidades de negocio, pérdida de reputación o daños indirectos, incidentales, especiales o consecuenciales.</li>
    <li>Pérdida o corrupción de datos derivada de fallas del Cliente, de sus usuarios o de proveedores externos contratados directamente por el Cliente (Stripe, proveedor de SMTP, etc.).</li>
    <li>Disputas entre el Cliente y sus clientes finales (incluyendo entrega, calidad o reembolsos de productos vendidos a través del Servicio).</li>
    <li>Suspensiones del Servicio por causas no imputables a {{ config('legal.brand_name') }}.</li>
</ul>

<p>
    La responsabilidad acumulada total de {{ config('legal.brand_name') }}
    frente al Cliente, por cualquier causa, no excederá el monto efectivamente
    pagado por el Cliente en concepto de mensualidad durante los
    <strong>tres (3) meses inmediatos anteriores</strong> al evento que dio
    origen a la reclamación.
</p>

<h2 id="10-indemnizacion">10. Indemnización por parte del Cliente</h2>

<p>
    El Cliente mantendrá indemne a {{ config('legal.brand_name') }}, sus socios,
    empleados y representantes, frente a cualquier reclamación de terceros
    (incluyendo clientes finales, autoridades fiscales o regulatorias, Stripe
    o proveedores SMTP) que se origine en (i) el contenido cargado por el
    Cliente, (ii) sus operaciones comerciales realizadas a través del Servicio,
    (iii) el incumplimiento de estos Términos o (iv) la violación de derechos
    de terceros por su parte o por sus usuarios.
</p>

<h2 id="11-modificaciones">11. Modificaciones a los Términos</h2>

<p>
    {{ config('legal.brand_name') }} podrá actualizar estos Términos para
    reflejar cambios en el Servicio, en la legislación aplicable o en sus
    operaciones. Cualquier modificación material será notificada al Cliente
    por correo electrónico al <em>owner</em> registrado, con al menos
    <strong>15 días naturales de anticipación</strong> a su entrada en vigor.
</p>
<p>
    El uso continuado del Servicio después de la fecha efectiva implica la
    aceptación de los Términos modificados. Si el Cliente no está de acuerdo,
    su único recurso es cancelar la suscripción antes de esa fecha.
</p>

<h2 id="12-ley">12. Ley aplicable y jurisdicción</h2>

<p>
    Estos Términos se rigen por las leyes vigentes en los Estados Unidos
    Mexicanos. Para cualquier controversia derivada o relacionada con los
    mismos, las partes se someten expresamente a la jurisdicción de los
    tribunales competentes de <strong>{{ config('legal.jurisdiction') }}</strong>,
    renunciando a cualquier otro fuero que pudiera corresponderles.
</p>

<h2 id="13-contacto">13. Contacto</h2>

<p>
    Para cualquier asunto relacionado con estos Términos, el Cliente puede
    escribir a
    <a href="mailto:{{ config('legal.contact_email') }}">{{ config('legal.contact_email') }}</a>.
</p>

@endsection
