<?php

return [
    'permissions' => [
        'unlock_edit_lock' => 'admin.unlock_edit_lock',
    ],
    'settings'   => [
        'general'   => [
            'icon' => 'building',
            'order' => 10,
        ],
        'seo'       => [
            'icon' => 'search',
            'order' => 20,
        ],
        'health'    => [
            'icon' => 'shield',
            'order' => 30,
        ],
        'cache'     => [
            'icon' => 'server',
            'order' => 40,
        ],
        'mail'      => [
            'icon' => 'mail',
            'order' => 50,
        ],
        'email_history' => ['icon' => 'mail', 'order' => 55],
        'languages' => [
            'icon' => 'globe',
            'order' => 60,
        ],
    ],
    'layouts'    => [
        'sidebar-default',
        'sidebar-color',
        'sidebar-curved',
        'sidebar-color-curved',
        'sidebar-labels',
        'sidebar-labels-hover',
        'sidebar-float',
        'sideblock-default',
        'sideblock-color',
        'sideblock-curved',
        'sideblock-color-curved',
        'navbar-default',
        'navbar-fade',
        'navbar-colored',
        'navbar-dropdown',
        'navbar-dropdown-colored',
        'navbar-clean',
        'navbar-clean-center',
        'navbar-clean-fade',
    ],
    'appearance' => [
        'layout' => 'sidebar-default',
        'theme'  => 'system',
        'motion' => 'system',
        'locale' => 'en',
    ],
];
