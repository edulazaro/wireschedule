<?php

return [

    // Zona horaria del organizador. La disponibilidad de abajo se interpreta
    // en esta zona; al visitante se le muestra en la suya y se guarda en UTC.
    'timezone' => 'Europe/Madrid',

    // Tabla donde se guardan las reservas.
    'table' => 'wireschedule_bookings',

    // Proveedor de calendario para leer/escribir huecos.
    //   'local'  -> disponibilidad por config + reservas de esta BD (MVP).
    //   'google' -> Google Calendar API (fase 2, aún no incluido).
    'calendar' => 'local',

    // Campos opcionales que se piden en el formulario.
    'ask' => [
        'phone' => true,
        'notes' => true,
    ],

    // A quién avisar de cada nueva reserva (email del organizador). null = no avisa.
    'notify' => [
        'to' => null,
    ],

    // Tipos de reunión. La clave se usa en <x-wireschedule event="demo" />.
    'events' => [

        'demo' => [
            'label' => 'Demo de Crowd Legal',
            'duration' => 30,     // minutos por reunión
            'buffer' => 0,        // minutos de descanso entre reuniones
            'days_ahead' => 21,   // hasta cuántos días se puede reservar
            'min_notice' => 120,  // antelación mínima en minutos

            // Disponibilidad semanal (1 = lunes ... 7 = domingo).
            // Cada día, una lista de rangos [desde, hasta] en formato HH:MM.
            'availability' => [
                1 => [['10:00', '14:00'], ['16:00', '18:00']],
                2 => [['10:00', '14:00'], ['16:00', '18:00']],
                3 => [['10:00', '14:00'], ['16:00', '18:00']],
                4 => [['10:00', '14:00'], ['16:00', '18:00']],
                5 => [['10:00', '14:00']],
            ],
        ],

    ],
];
