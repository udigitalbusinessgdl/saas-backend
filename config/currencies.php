<?php

/**
 * Currencies soportadas en el sistema.
 *
 * Decisión MVP: MXN, USD, EUR. Para agregar más, ampliar este array y
 * actualizar los selectors. La columna `tenants.default_currency` y
 * `product_prices.currency_code` no tienen constraint de BD — la validación
 * vive en application layer (FormRequests).
 */
return [
    'supported' => ['MXN', 'USD', 'EUR'],
    'default'   => 'MXN',
];
