<?php

/*
|--------------------------------------------------------------------------
| Strings de emails transaccionales (ES)
|--------------------------------------------------------------------------
|
| El locale se setea en el Mailable via `->locale($order->customer_locale)`
| antes del send, y Laravel resuelve __() en el lang correcto.
|
| Para soporte completo en inglés, los templates Blade
| (resources/views/emails/*) deben migrar sus strings hardcoded a __()
| equivalentes — pendiente sprint follow-up.
|
*/

return [

    'order' => [
        'confirmation' => [
            'subject' => 'Confirmación de pedido :number',
        ],
        'ready' => [
            'subject' => 'Tu pedido :number está listo para recoger',
        ],
    ],

    'lead' => [
        'created_client' => [
            'subject' => 'Recibimos tu solicitud',
        ],
        'created_admin' => [
            'subject' => 'Nuevo lead recibido',
        ],
    ],

    'appointment' => [
        'requested_client' => [
            'subject' => 'Tu cita ha sido recibida',
        ],
        'requested_admin' => [
            'subject' => 'Nueva cita solicitada',
        ],
    ],

];
