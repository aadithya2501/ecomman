<?php

// Business-type presets. Applied when a shop is created; the shop can change
// its own settings afterwards. Units and categories are seeded by the
// catalogue module (Plan 2).
return [
    'stationery' => [
        'label' => 'Stationery store',
        'features' => [],
        'units' => ['pcs', 'box', 'pack', 'ream', 'dozen'],
        'categories' => ['Pens', 'Notebooks', 'Paper', 'Art supplies', 'Office supplies'],
    ],
    'plumbing' => [
        'label' => 'Plumbing & sanitary',
        'features' => ['trade_price'],
        'units' => ['pcs', 'm', 'ft', 'box', 'set', 'kg'],
        'categories' => ['Pipes', 'Fittings', 'Valves', 'Taps & faucets', 'Sanitaryware', 'Tanks'],
    ],
    'electrical' => [
        'label' => 'Electrical store',
        'features' => ['trade_price'],
        'units' => ['pcs', 'm', 'coil', 'box', 'set'],
        'categories' => ['Wires & cables', 'Switches & sockets', 'Lighting', 'MCBs & DBs', 'Fans'],
    ],
    'electronics' => [
        'label' => 'Electronics store',
        'features' => ['serial_numbers', 'warranty'],
        'units' => ['pcs', 'set', 'box'],
        'categories' => ['Mobiles & accessories', 'Audio', 'Appliances', 'Computer accessories', 'Cables & chargers'],
    ],
    'general' => [
        'label' => 'General retail',
        'features' => [],
        'units' => ['pcs', 'box', 'kg', 'm', 'pack'],
        'categories' => ['General'],
    ],
];
