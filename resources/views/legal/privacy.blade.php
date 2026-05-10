@extends('legal._layout')

@section('title', 'Aviso de Privacidad')

@section('content')

<p>
    El presente Aviso de Privacidad se emite en cumplimiento de lo dispuesto en
    la <strong>Ley Federal de Protección de Datos Personales en Posesión de los
    Particulares</strong> (LFPDPPP), su Reglamento y los Lineamientos del Aviso
    de Privacidad publicados por el Instituto Nacional de Transparencia, Acceso
    a la Información y Protección de Datos Personales (INAI).
</p>

<h2 id="1-responsable">1. Identidad del responsable</h2>

<p>
    <strong>{{ config('legal.entity_name') }}</strong>
    ({{ config('legal.entity_type') }}, RFC <code>{{ config('legal.rfc') }}</code>),
    con domicilio en {{ config('legal.address') }}
    (en adelante, <strong>“{{ config('legal.brand_name') }}”</strong>), es
    responsable del tratamiento de los datos personales descritos en el
    apartado 3 de este Aviso, en los términos y para las finalidades
    establecidos en el apartado 4.
</p>

<h2 id="2-roles">2. Roles del tratamiento de datos</h2>

<p>
    {{ config('legal.brand_name') }} actúa bajo dos roles distintos según el
    tipo de dato y el titular de los mismos:
</p>

<h3>2.1 Como responsable</h3>
<p>
    Respecto a los datos personales del personal del Cliente (los usuarios del
    panel administrativo del Servicio: nombre, correo electrónico, contraseña,
    rol asignado, registros de acceso y actividad).
</p>

<h3>2.2 Como encargado</h3>
<p>
    Respecto a los datos personales que el Cliente recaba de sus propios
    clientes finales (compradores, asistentes a citas, leads) y carga o
    procesa a través del Servicio. En estos casos, el <strong>Cliente</strong>
    (la pastelería) es el responsable frente a sus clientes finales y
    {{ config('legal.brand_name') }} actúa por cuenta del Cliente, conforme
    al artículo 50 del Reglamento de la LFPDPPP.
</p>

<div class="legal-note">
    <strong>Nota:</strong> Como cliente final de una pastelería que utiliza
    {{ config('legal.brand_name') }}, debes consultar el Aviso de Privacidad
    de la pastelería con la que estás interactuando para conocer las finalidades
    específicas con las que se tratan tus datos. {{ config('legal.brand_name') }}
    no decide sobre dichas finalidades.
</div>

<h2 id="3-datos">3. Datos personales recabados</h2>

<h3>3.1 Datos del usuario administrador del Cliente</h3>
<ul>
    <li>Nombre completo.</li>
    <li>Correo electrónico de acceso.</li>
    <li>Contraseña (almacenada en formato <em>hash</em>, nunca en texto plano).</li>
    <li>Rol asignado dentro del Cliente (<em>owner</em>, <em>admin</em>, <em>editor</em>, <em>viewer</em>, <em>location_admin</em>).</li>
    <li>Datos técnicos de acceso: dirección IP, fecha y hora del último inicio de sesión, navegador y sistema operativo.</li>
    <li>Datos de facturación necesarios para emitir el comprobante fiscal de la suscripción al Servicio.</li>
</ul>

<h3>3.2 Datos del cliente final que el Cliente procesa a través del Servicio</h3>
<p>
    El Cliente puede cargar o el Servicio puede capturar — siempre por instrucción
    del Cliente y bajo su responsabilidad — los siguientes datos relativos a sus
    propios clientes finales:
</p>
<ul>
    <li>Nombre del comprador o lead.</li>
    <li>Correo electrónico.</li>
    <li>Teléfono.</li>
    <li>Información del pedido o cita (productos, fechas, sucursal, código de recogida).</li>
    <li>Atributos personalizados configurados por el Cliente (por ejemplo, fecha del evento, alergias declaradas, notas de personalización).</li>
</ul>

<p>
    {{ config('legal.brand_name') }} <strong>no recaba ni almacena datos
    de tarjetas de crédito o débito</strong>. Los pagos en línea se procesan
    íntegramente a través de Stripe mediante <em>Stripe Elements</em>, una
    integración del lado del cliente que envía la información de la tarjeta
    directamente a Stripe sin pasar por nuestros servidores. El Servicio opera
    en el nivel <strong>PCI-DSS SAQ-A</strong>.
</p>

<h3>3.3 Datos sensibles</h3>
<p>
    {{ config('legal.brand_name') }} <strong>no solicita datos personales
    sensibles</strong> en los términos del artículo 3, fracción VI de la
    LFPDPPP. El Cliente se obliga a no cargar dichos datos al Servicio a través
    de campos de texto libre o atributos personalizados.
</p>

<h2 id="4-finalidades">4. Finalidades del tratamiento</h2>

<h3>4.1 Finalidades primarias</h3>
<ul>
    <li>Proveer el Servicio al Cliente y permitirle administrar su negocio (catálogo, pedidos, citas, leads).</li>
    <li>Autenticar a los usuarios del Cliente en el panel administrativo y aplicar el control de acceso por roles.</li>
    <li>Procesar la suscripción mensual y emitir facturación.</li>
    <li>Garantizar la seguridad del Servicio: detectar y prevenir accesos no autorizados, fraude, abuso de recursos y actividades que comprometan la integridad de la plataforma o de los demás Clientes.</li>
    <li>Notificar al Cliente sobre incidentes de seguridad, mantenimientos, cambios contractuales y avisos operativos del Servicio.</li>
    <li>Atender solicitudes de soporte técnico.</li>
    <li>Cumplir obligaciones fiscales, contables y regulatorias aplicables.</li>
</ul>

<h3>4.2 Finalidades secundarias</h3>
<p>
    {{ config('legal.brand_name') }} <strong>no realiza tratamientos con
    finalidades secundarias</strong> tales como mercadotecnia, prospección
    comercial dirigida a los clientes finales del Cliente, ni elaboración de
    perfiles. En consecuencia, no es necesario manifestar negativa al respecto
    en este momento.
</p>

<h2 id="5-transferencias">5. Transferencias y proveedores</h2>

<p>
    Para prestar el Servicio, {{ config('legal.brand_name') }} se apoya en los
    siguientes encargados/proveedores subcontratados, algunos de los cuales
    procesan datos en territorios fuera de México:
</p>

<ul>
    <li>
        <strong>Proveedor de hosting</strong>: alojamiento de la aplicación
        y la base de datos relacional MySQL.
    </li>
    <li>
        <strong>Cloudflare R2</strong>: almacenamiento de archivos multimedia
        cargados al Servicio (imágenes de productos, logos, galerías).
        Infraestructura distribuida globalmente.
    </li>
    <li>
        <strong>Stripe Payments Inc.</strong>: procesamiento de pagos en línea
        de los clientes finales del Cliente. Stripe trata los datos de tarjeta
        directamente bajo su propia responsabilidad. Infraestructura en
        Estados Unidos.
    </li>
    <li>
        <strong>Proveedor SMTP del Cliente</strong>: envío de correos
        transaccionales (confirmaciones de pedido, recuperación de contraseña).
        Las credenciales SMTP las aporta el propio Cliente y los correos se
        envían desde su dominio.
    </li>
</ul>

<p>
    Estas transferencias se realizan exclusivamente para la prestación del
    Servicio y se encuentran amparadas en los supuestos del artículo 37,
    fracciones V y VI de la LFPDPPP (relación jurídica entre el responsable
    y el titular, y prestación del Servicio por cuenta del responsable),
    por lo que <strong>no requieren consentimiento expreso adicional</strong>.
</p>

<p>
    {{ config('legal.brand_name') }} no comercializa, vende, renta ni cede
    los datos personales a terceros con fines distintos a los aquí descritos.
</p>

<h2 id="6-seguridad">6. Medidas de seguridad</h2>

<p>
    {{ config('legal.brand_name') }} implementa medidas administrativas,
    técnicas y físicas razonables para proteger los datos personales contra
    daño, pérdida, alteración, destrucción o uso, acceso o tratamiento no
    autorizado, en los términos del artículo 19 de la LFPDPPP.
</p>

<p>Entre las medidas técnicas destacan:</p>
<ul>
    <li>Cifrado en tránsito mediante <strong>HTTPS / TLS</strong> obligatorio en todas las conexiones.</li>
    <li>Cifrado en reposo de credenciales sensibles (claves de Stripe y SMTP) a nivel de columna mediante <strong>AES-256-GCM</strong>.</li>
    <li>Almacenamiento de contraseñas mediante funciones <em>hash</em> resistentes (<code>bcrypt</code>).</li>
    <li>Aislamiento lógico de datos por <code>tenant_id</code>, control de acceso basado en roles (RBAC) y validación de pertenencia a tenant en cada solicitud.</li>
    <li>Validación de webhooks de Stripe mediante firma criptográfica del payload (<code>webhook_secret</code> por tenant).</li>
    <li>Registro de actividad sensible (auditoría) y monitoreo del Servicio.</li>
    <li>Respaldos periódicos de la base de datos.</li>
</ul>

<h2 id="7-arco">7. Derechos ARCO y revocación del consentimiento</h2>

<p>
    El titular de los datos personales tiene derecho a <strong>Acceder</strong>
    a sus datos, <strong>Rectificarlos</strong> cuando sean inexactos,
    <strong>Cancelarlos</strong> cuando considere que no se requieren para
    alguna de las finalidades señaladas, <strong>Oponerse</strong> a usos
    específicos, así como a <strong>revocar el consentimiento</strong>
    otorgado para su tratamiento.
</p>

<p>Para ejercer estos derechos:</p>

<ol>
    <li>
        <strong>Si eres usuario del panel del Cliente</strong>, envía tu
        solicitud por escrito al correo
        <a href="mailto:{{ config('legal.privacy_email') }}">{{ config('legal.privacy_email') }}</a>
        indicando: (i) nombre y medio para recibir respuesta;
        (ii) documento que acredite tu identidad; (iii) descripción clara
        de los datos respecto de los que se ejerce el derecho; (iv) cualquier
        elemento que facilite la localización de tus datos.
    </li>
    <li>
        <strong>Si eres cliente final de una pastelería</strong> que usa
        {{ config('legal.brand_name') }}, debes dirigir tu solicitud
        directamente a la pastelería (responsable de tus datos), conforme
        a su propio Aviso de Privacidad. Si nos contactas a nosotros,
        canalizaremos la solicitud a la pastelería correspondiente, sin
        perjuicio de tu derecho a acudir al INAI.
    </li>
</ol>

<p>
    {{ config('legal.brand_name') }} dará respuesta en los plazos previstos
    por la LFPDPPP (20 días hábiles, prorrogables conforme a ley).
</p>

<h2 id="8-conservacion">8. Conservación y supresión</h2>

<p>
    Los datos del Cliente se conservan mientras la suscripción al Servicio
    esté vigente. Tras la cancelación, los datos se mantienen disponibles para
    exportación durante <strong>30 días naturales</strong> y posteriormente
    se eliminan de los sistemas activos. Las copias de respaldo cifradas
    pueden conservar los datos hasta por <strong>90 días adicionales</strong>
    antes de su borrado definitivo.
</p>
<p>
    Los registros que deban conservarse por imperativo fiscal, contable o
    regulatorio se mantendrán por el plazo legal aplicable, debidamente
    aislados y con acceso restringido.
</p>

<h2 id="9-cookies">9. Uso de cookies</h2>

<p>
    El Servicio utiliza cookies estrictamente necesarias para el funcionamiento
    del panel administrativo (sesión y protección contra CSRF). Para más
    detalle, consulta nuestra
    <a href="{{ route('legal.cookies') }}">Política de Cookies</a>.
</p>

<h2 id="10-cambios">10. Cambios al Aviso de Privacidad</h2>

<p>
    {{ config('legal.brand_name') }} podrá modificar este Aviso de Privacidad
    para adaptarlo a novedades legislativas, jurisprudenciales, políticas
    internas, nuevos requerimientos para la prestación del Servicio o
    cambios en su modelo de negocio.
</p>
<p>
    Cualquier modificación se publicará en
    <a href="{{ url('/legal/privacidad') }}">{{ url('/legal/privacidad') }}</a>
    e implicará la actualización del número de versión y de la fecha de
    vigencia mostrados al inicio de este documento. Las modificaciones
    materiales se notificarán adicionalmente por correo electrónico al
    usuario propietario de cada Cliente.
</p>

<h2 id="11-autoridad">11. Autoridad reguladora</h2>

<p>
    El titular de los datos personales puede acudir al <strong>Instituto
    Nacional de Transparencia, Acceso a la Información y Protección de
    Datos Personales (INAI)</strong> en caso de considerar que su derecho
    a la protección de datos personales ha sido vulnerado:
    <a href="https://home.inai.org.mx" target="_blank" rel="noopener">home.inai.org.mx</a>.
</p>

<h2 id="12-contacto">12. Contacto en materia de privacidad</h2>

<p>
    Para cualquier duda, comentario o solicitud relacionada con este Aviso
    de Privacidad o el ejercicio de derechos ARCO, escríbenos a
    <a href="mailto:{{ config('legal.privacy_email') }}">{{ config('legal.privacy_email') }}</a>.
</p>

@endsection
