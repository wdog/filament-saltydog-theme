<?php

return [
    // ! default
    'default' => env('FILAMENT_PALETTE_DEFAULT', 'material_ocean'),
    // ! palette — Material Design inspired
    'palette' => [
        // Deep blue primary, cool accents — classic Material "Indigo" feel
        'material_ocean' => [
            'primary'   => 'indigo',
            'secondary' => 'sky',
            'info'      => 'cyan',
            'success'   => 'emerald',
            'warning'   => 'amber',
            'danger'    => 'red',
            'gray'      => 'slate',
        ],

        // Warm teal/green — Material "Teal" dashboard feel
        'material_forest' => [
            'primary'   => 'teal',
            'secondary' => 'emerald',
            'info'      => 'sky',
            'success'   => 'green',
            'warning'   => 'yellow',
            'danger'    => 'rose',
            'gray'      => 'gray',
        ],

        // Deep purple with pink accents — Material "Deep Purple" feel
        'material_royal' => [
            'primary'   => 'violet',
            'secondary' => 'fuchsia',
            'info'      => 'blue',
            'success'   => 'emerald',
            'warning'   => 'orange',
            'danger'    => 'red',
            'gray'      => 'zinc',
        ],

        // Warm orange/red — Material "Deep Orange" feel
        'material_sunset' => [
            'primary'   => 'orange',
            'secondary' => 'amber',
            'info'      => 'sky',
            'success'   => 'lime',
            'warning'   => 'yellow',
            'danger'    => 'rose',
            'gray'      => 'stone',
        ],

        // Pink/rose primary — Material "Pink" feel
        'material_blossom' => [
            'primary'   => 'pink',
            'secondary' => 'rose',
            'info'      => 'indigo',
            'success'   => 'teal',
            'warning'   => 'amber',
            'danger'    => 'red',
            'gray'      => 'neutral',
        ],
    ],

];
