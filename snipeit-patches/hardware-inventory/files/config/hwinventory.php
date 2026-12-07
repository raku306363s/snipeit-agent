<?php
// Hardware Inventory tab (custom WiSilica patch, see snipeit-agent repo: snipeit-patches/hardware-inventory)
return [
    // Comma-separated category names whose assets appear in the Hardware Inventory tab.
    'categories' => env('HWINV_CATEGORIES', 'Hardware Inventory'),
    // Snipe-IT permission group whose members (plus admins/superusers) can open the tab.
    'group' => env('HWINV_GROUP', 'Hardware Inventory'),
    // Sidebar / page label.
    'label' => env('HWINV_LABEL', 'Hardware Inventory'),
];
