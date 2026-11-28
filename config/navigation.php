<?php

// Sidebar entries. An entry is shown only when its route exists and the user
// holds its permission (null = everyone in the shop). Later modules append here.
return [
    ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'heroicon-o-home', 'permission' => null],
    ['label' => 'Items', 'route' => 'items.index', 'icon' => 'heroicon-o-cube', 'permission' => 'items.view'],
    ['label' => 'Low stock', 'route' => 'stock.low', 'icon' => 'heroicon-o-exclamation-triangle', 'permission' => 'stock.view'],
    ['label' => 'Staff', 'route' => 'staff.index', 'icon' => 'heroicon-o-users', 'permission' => 'staff.manage'],
    ['label' => 'Settings', 'route' => 'settings.edit', 'icon' => 'heroicon-o-cog-6-tooth', 'permission' => 'settings.manage'],
];
