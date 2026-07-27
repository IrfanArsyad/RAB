<?php

declare(strict_types=1);

/*
 * Definisi menu yang dibaca `php artisan module:sync`.
 * Grup `main` sudah ada dari CoreMenuSeeder, jadi cukup dirujuk namanya.
 */
return [
    'modules' => [
        [
            'name' => 'invoice',
            'group' => 'main',
            'label' => 'Invoice',
            'icon' => 'receipt-text',
            'url' => '/invoices',
            'route_name' => 'invoices.index',
            'order' => 2,
        ],
    ],
];
