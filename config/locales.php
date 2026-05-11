<?php

/*
|--------------------------------------------------------------------------
| Locales soportados a nivel sistema
|--------------------------------------------------------------------------
|
| Single source of truth para los idiomas que el SaaS puede ofrecer.
|
| - `supported`: catálogo. Cada tenant declara un subconjunto en
|   `tenants.supported_locales` (default ["es"]).
| - `default`: locale del sistema cuando no hay tenant resuelto (ej. en
|   procesos CLI o emails de la plataforma fuera de contexto de tenant).
|
| Para agregar un idioma: añadir entrada acá + opcionalmente seedear
| `lang/{code}/*.php` para los strings del backend. Ningún cambio de schema
| requerido (lang_code es varchar(5), BCP-47).
|
*/

return [

    'supported' => [
        'es' => ['label' => 'Español', 'native' => 'Español'],
        'en' => ['label' => 'Inglés',  'native' => 'English'],
    ],

    'default' => env('APP_LOCALE', 'es'),

];
