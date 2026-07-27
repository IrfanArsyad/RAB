<?php

declare(strict_types=1);

/*
 * Dibaca `php artisan module:sync`.
 *
 * `master-data` adalah container (url & route_name null) — izin hanya berlaku
 * pada daun, container muncul otomatis kalau ada daun yang lolos `read`.
 * Induk harus dideklarasikan sebelum anaknya karena sync mencari induk
 * berdasarkan nama.
 */
return [
    'modules' => [
        [
            'name' => 'master-data',
            'group' => 'main',
            'label' => 'Master Data',
            'icon' => 'database',
            'order' => 3,
        ],
        [
            'name' => 'master-customer',
            'parent' => 'master-data',
            'label' => 'Pelanggan',
            'icon' => 'contact',
            'url' => '/master/customers',
            'route_name' => 'master.customers.index',
            'order' => 1,
        ],
        [
            'name' => 'master-supplier',
            'parent' => 'master-data',
            'label' => 'Pemasok & Subkon',
            'icon' => 'truck',
            'url' => '/master/suppliers',
            'route_name' => 'master.suppliers.index',
            'order' => 2,
        ],
        [
            'name' => 'master-item-category',
            'parent' => 'master-data',
            'label' => 'Kategori Item',
            'icon' => 'folder-tree',
            'url' => '/master/item-categories',
            'route_name' => 'master.item-categories.index',
            'order' => 3,
        ],
        [
            'name' => 'master-item',
            'parent' => 'master-data',
            'label' => 'Item & Material',
            'icon' => 'package',
            'url' => '/master/items',
            'route_name' => 'master.items.index',
            'order' => 4,
        ],
        [
            'name' => 'master-unit',
            'parent' => 'master-data',
            'label' => 'Satuan',
            'icon' => 'ruler',
            'url' => '/master/units',
            'route_name' => 'master.units.index',
            'order' => 5,
        ],
    ],
];
