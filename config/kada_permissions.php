<?php

// Permissions are global strings; each shop gets its own copy of these roles.
// '*' means every permission.
return [
    'permissions' => [
        'billing.create', 'billing.discount', 'billing.view_all', 'billing.delete',
        'items.view', 'items.manage', 'prices.edit',
        'stock.view', 'stock.receive', 'stock.adjust',
        'purchases.manage',
        'customers.view', 'customers.manage',
        'reports.sales', 'reports.profit',
        'staff.manage', 'settings.manage',
    ],

    'roles' => [
        'owner' => '*',
        'manager' => [
            'billing.create', 'billing.discount', 'billing.view_all', 'items.view', 'items.manage',
            'stock.view', 'stock.receive', 'stock.adjust', 'purchases.manage',
            'customers.view', 'customers.manage', 'reports.sales',
        ],
        'cashier' => ['billing.create', 'billing.discount', 'items.view', 'stock.view', 'customers.view'],
        'store_staff' => ['items.view', 'stock.view', 'stock.receive'],
    ],

    'labels' => [
        'owner' => 'Owner',
        'manager' => 'Manager',
        'cashier' => 'Cashier',
        'store_staff' => 'Store staff',
    ],

    'descriptions' => [
        'owner' => 'Everything, including profit, prices, deleting bills and staff.',
        'manager' => 'Purchases, stock and sales reports. No profit figures or staff.',
        'cashier' => 'Makes bills and takes payments, with a discount limit.',
        'store_staff' => 'Receives and checks stock. No billing.',
    ],
];
