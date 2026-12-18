<?php

return [
    'appNamespace'  => 'zero',
    'title'         => 'ZERO',
    'description'   => 'OREZ',
    'logVisitsToDb' => true,
    'db'            => require_once __DIR__ . DIRECTORY_SEPARATOR . 'db.php',
    'mvc'           => [
        'defaultController'      => 'Main',
        'defaultAction'          => 'index',
        'pageNotFoundController' => 'Main',
        'pageNotFoundAction'     => '404',
        'structure'              => [],
    ],
    'frontend' => [
        'VITE_APP_ALINA_FOLDER'           => '_specific/zero',
        'VITE_APP_ALINA_TITLE'            => 'ZERO',
        'VITE_APP_ALINA_NAME'             => 'ZERO',
        'VITE_APP_ALINA_NAME_SHORT'       => 'Z',
        'VITE_APP_ALINA_NAME_DESCRIPTION' => 'DEV. ZERO.',
        'VITE_APP_ALINA_MENU_TOOL'        => 1,
        'VITE_APP_ALINA_MENU_REGISTRATION' => 1,
    ],
];
