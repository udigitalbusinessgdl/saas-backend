@extends('legal._layout')

@section('title', 'Política de Cookies')

@section('content')

<p>
    Esta Política describe el uso de cookies y tecnologías similares en el
    panel administrativo de <strong>{{ config('legal.brand_name') }}</strong>,
    operado por <strong>{{ config('legal.entity_name') }}</strong>.
</p>

<h2 id="1-que-son">1. ¿Qué son las cookies?</h2>

<p>
    Las cookies son pequeños archivos de texto que un sitio web almacena en
    tu navegador para reconocerte entre solicitudes. Son una pieza estándar
    de la web y permiten, entre otras cosas, mantener la sesión iniciada y
    proteger los formularios contra ataques.
</p>

<h2 id="2-uso">2. Cookies que utilizamos</h2>

<p>
    El panel de {{ config('legal.brand_name') }} utiliza
    <strong>únicamente cookies estrictamente necesarias</strong> para el
    funcionamiento del Servicio. Estas cookies no requieren tu consentimiento
    previo conforme al criterio aplicable, ya que sin ellas el Servicio no
    podría operar.
</p>

<p>No utilizamos cookies de:</p>
<ul>
    <li>Publicidad o <em>retargeting</em>.</li>
    <li>Analítica de terceros (Google Analytics, Meta Pixel u otros).</li>
    <li>Perfilado de comportamiento.</li>
    <li>Redes sociales.</li>
</ul>

<h3>2.1 Detalle de cookies activas</h3>

<div style="overflow-x: auto;">
<table style="width:100%; border-collapse: collapse; margin: 1rem 0; font-size: 0.9em;">
    <thead style="background: rgb(248 250 252); text-align: left;">
        <tr>
            <th style="padding: 0.6rem 0.8rem; border-bottom: 1px solid rgb(226 232 240);">Nombre</th>
            <th style="padding: 0.6rem 0.8rem; border-bottom: 1px solid rgb(226 232 240);">Propósito</th>
            <th style="padding: 0.6rem 0.8rem; border-bottom: 1px solid rgb(226 232 240);">Tipo</th>
            <th style="padding: 0.6rem 0.8rem; border-bottom: 1px solid rgb(226 232 240);">Duración</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td style="padding: 0.6rem 0.8rem; border-bottom: 1px solid rgb(241 245 249);"><code>{{ str(config('app.name'))->slug('_') }}_session</code></td>
            <td style="padding: 0.6rem 0.8rem; border-bottom: 1px solid rgb(241 245 249);">
                Identifica tu sesión iniciada en el panel administrativo.
                Sin ella, deberías volver a iniciar sesión en cada solicitud.
            </td>
            <td style="padding: 0.6rem 0.8rem; border-bottom: 1px solid rgb(241 245 249);">Sesión / propia</td>
            <td style="padding: 0.6rem 0.8rem; border-bottom: 1px solid rgb(241 245 249);">2 horas (configurable)</td>
        </tr>
        <tr>
            <td style="padding: 0.6rem 0.8rem; border-bottom: 1px solid rgb(241 245 249);"><code>XSRF-TOKEN</code></td>
            <td style="padding: 0.6rem 0.8rem; border-bottom: 1px solid rgb(241 245 249);">
                Token anti falsificación de solicitudes
                (<em>Cross-Site Request Forgery</em>). Garantiza que las
                acciones provienen del propio panel y no de un sitio
                malicioso.
            </td>
            <td style="padding: 0.6rem 0.8rem; border-bottom: 1px solid rgb(241 245 249);">Seguridad / propia</td>
            <td style="padding: 0.6rem 0.8rem; border-bottom: 1px solid rgb(241 245 249);">2 horas</td>
        </tr>
        <tr>
            <td style="padding: 0.6rem 0.8rem; border-bottom: 1px solid rgb(241 245 249);"><code>remember_web_*</code></td>
            <td style="padding: 0.6rem 0.8rem; border-bottom: 1px solid rgb(241 245 249);">
                Solo se establece si marcas la casilla <em>“Recordarme”</em>
                al iniciar sesión. Permite mantener tu sesión activa entre
                visitas sin volver a teclear credenciales.
            </td>
            <td style="padding: 0.6rem 0.8rem; border-bottom: 1px solid rgb(241 245 249);">Funcional / propia</td>
            <td style="padding: 0.6rem 0.8rem; border-bottom: 1px solid rgb(241 245 249);">Hasta 5 años o hasta cerrar sesión</td>
        </tr>
    </tbody>
</table>
</div>

<h3>2.2 Almacenamiento local del navegador</h3>
<p>
    El panel puede usar <code>localStorage</code> del navegador para recordar
    preferencias de interfaz no sensibles, como el estado expandido o
    colapsado de la barra lateral. Esta información se queda en tu
    dispositivo y no se transmite a nuestros servidores.
</p>

<h2 id="3-terceros">3. Cookies de terceros</h2>

<p>
    El panel administrativo de {{ config('legal.brand_name') }}
    <strong>no carga scripts de terceros</strong> que establezcan cookies en
    tu navegador.
</p>
<p>
    Las pasarelas de pago utilizadas por los clientes finales del Cliente
    (por ejemplo, Stripe Elements en el sitio público de la pastelería)
    pueden establecer sus propias cookies sobre el dominio de la pastelería,
    sujetas a su propia política. Esto ocurre en el sitio público del
    Cliente, no en este panel administrativo.
</p>

<h2 id="4-control">4. Cómo controlar las cookies</h2>

<p>
    Puedes eliminar o bloquear las cookies desde la configuración de tu
    navegador. Sin embargo, dado que las cookies utilizadas son estrictamente
    necesarias para el funcionamiento del panel, <strong>bloquearlas
    impedirá iniciar sesión y operar el Servicio</strong>.
</p>

<p>Enlaces de ayuda por navegador:</p>
<ul>
    <li><a href="https://support.google.com/chrome/answer/95647" target="_blank" rel="noopener">Google Chrome</a></li>
    <li><a href="https://support.mozilla.org/es/kb/Borrar%20cookies" target="_blank" rel="noopener">Mozilla Firefox</a></li>
    <li><a href="https://support.apple.com/es-mx/guide/safari/sfri11471/mac" target="_blank" rel="noopener">Apple Safari</a></li>
    <li><a href="https://support.microsoft.com/es-es/microsoft-edge" target="_blank" rel="noopener">Microsoft Edge</a></li>
</ul>

<h2 id="5-cambios">5. Cambios a esta Política</h2>

<p>
    Si en el futuro {{ config('legal.brand_name') }} incorpora cookies con
    propósitos distintos a los aquí descritos (por ejemplo, analítica),
    actualizará esta Política, subirá el número de versión y, cuando
    proceda, solicitará tu consentimiento mediante un mecanismo claro
    antes de instalarlas.
</p>

<h2 id="6-contacto">6. Contacto</h2>

<p>
    Para preguntas sobre esta Política de Cookies escríbenos a
    <a href="mailto:{{ config('legal.privacy_email') }}">{{ config('legal.privacy_email') }}</a>.
</p>

@endsection
