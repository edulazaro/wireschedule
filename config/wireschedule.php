<?php

return [

    // Organiser timezone. The availability below is interpreted in this zone;
    // the visitor sees it in theirs and everything is stored in UTC.
    'timezone' => 'Europe/Madrid',

    // Table where bookings are stored.
    'table' => 'wireschedule_bookings',

    // Availability source. 'local' uses this config plus the bookings table.
    'calendar' => 'local',

    // Optional fields asked in the form.
    'ask' => [
        'phone' => true,
        'notes' => true,
    ],

    // Organiser email notified on each new booking. null = no notification.
    'notify' => [
        'to' => null,
    ],

    // Meeting types. The key is used in <x-wireschedule event="demo" />.
    'events' => [

        'demo' => [
            'label' => 'Demo',
            'duration' => 30,     // minutes per meeting
            'buffer' => 0,        // minutes of rest between meetings
            'days_ahead' => 21,   // how far ahead bookings are allowed
            'min_notice' => 120,  // minimum notice in minutes

            // Optional: the slots that start before 'slots_before' can only be
            // booked until 'until' of the day before, so a morning is settled by
            // the previous afternoon. The rest keep min_notice. Null to turn it off.
            // 'day_before' => ['slots_before' => '14:00', 'until' => '14:00'],
            'day_before' => null,

            // Weekly availability (1 = Monday ... 7 = Sunday).
            // Each day, a list of [from, to] ranges in HH:MM format.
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
