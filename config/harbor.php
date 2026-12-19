<?php

return [
    'plans' => [
        'starter' => [
            'name' => 'Starter',
            'price_cents' => 2900,
            'seats' => 3,
            'clients' => 5,
            'projects' => 8,
            'stripe_price' => env('STRIPE_PRICE_STARTER'),
        ],
        'studio' => [
            'name' => 'Studio',
            'price_cents' => 7900,
            'seats' => 10,
            'clients' => 25,
            'projects' => 40,
            'stripe_price' => env('STRIPE_PRICE_STUDIO'),
        ],
        'agency' => [
            'name' => 'Agency',
            'price_cents' => 14900,
            'seats' => 30,
            'clients' => 100,
            'projects' => 150,
            'stripe_price' => env('STRIPE_PRICE_AGENCY'),
        ],
    ],
];
