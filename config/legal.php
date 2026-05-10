<?php

/*
|--------------------------------------------------------------------------
| Datos legales del SaaS
|--------------------------------------------------------------------------
|
| Single source of truth para datos legales mostrados en /legal/* (Términos,
| Aviso de Privacidad, Cookies). Reemplazar los valores marcados {{TODO}}
| con los datos reales de la entidad operadora del SaaS antes de publicar.
|
| Cada valor puede sobrescribirse vía .env sin tocar este archivo. Útil para
| separar entornos (staging vs prod) o si el operador cambia.
|
*/

return [

    // ── Marca del SaaS ─────────────────────────────────────────────────────
    'brand_name' => env('LEGAL_BRAND_NAME', 'Udigital'),

    // URL canónica donde se sirve el SaaS (sin slash final).
    // Usada en los documentos para referenciar el servicio.
    'app_url' => env('LEGAL_APP_URL', env('APP_URL', 'https://udigital.example')),

    // ── Identidad de la entidad operadora ──────────────────────────────────
    // Razón social (Persona Moral) o nombre completo (Persona Física con
    // Actividad Empresarial / PFAE).
    'entity_name' => env('LEGAL_ENTITY_NAME', '{{TODO_RAZON_SOCIAL}}'),

    // 'Persona Moral' | 'Persona Física con Actividad Empresarial'
    'entity_type' => env('LEGAL_ENTITY_TYPE', '{{TODO_TIPO_DE_ENTIDAD}}'),

    // RFC (México). Persona Moral: 12 caracteres. PFAE: 13 caracteres.
    'rfc' => env('LEGAL_RFC', '{{TODO_RFC}}'),

    // Domicilio fiscal completo (calle, número, colonia, municipio,
    // estado, código postal, país).
    'address' => env('LEGAL_ADDRESS', '{{TODO_DOMICILIO_FISCAL}}'),

    // ── Contacto ───────────────────────────────────────────────────────────
    'contact_email' => env('LEGAL_CONTACT_EMAIL', '{{TODO_EMAIL_CONTACTO}}'),

    // Email para asuntos de protección de datos (ARCO). Puede ser el mismo
    // que `contact_email` si no hay un equipo de privacidad dedicado.
    'privacy_email' => env('LEGAL_PRIVACY_EMAIL', env('LEGAL_CONTACT_EMAIL', '{{TODO_EMAIL_PRIVACIDAD}}')),

    // ── Jurisdicción ───────────────────────────────────────────────────────
    // Plaza para resolución de controversias. Ej: 'Ciudad de México, México'.
    'jurisdiction' => env('LEGAL_JURISDICTION', 'Ciudad de México, México'),

    // ── Suscripción / pricing (para los Términos) ──────────────────────────
    // Rango mostrado en los términos. Si tu pricing cambia, actualiza acá
    // (no hardcodear en la vista).
    'pricing_summary' => env(
        'LEGAL_PRICING_SUMMARY',
        'desde $500 MXN mensuales por tenant, según plan contratado'
    ),

    // ── Versión y vigencia del documento ───────────────────────────────────
    // Subir version cuando haya cambios materiales (ej. nuevas finalidades
    // de tratamiento, cambios de precio, nueva transferencia de datos).
    // Notificar a tenants activos antes de la fecha efectiva.
    'version'        => env('LEGAL_VERSION', '1.0'),
    'effective_date' => env('LEGAL_EFFECTIVE_DATE', '2026-05-09'),

];
