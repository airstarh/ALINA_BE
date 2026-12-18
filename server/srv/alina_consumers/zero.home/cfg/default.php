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
        'ALINA_FE_FOLDER'            => '_specific/zero',
        'ALINA_FE_TITLE'             => 'ZERO',
        'ALINA_FE_NAME'              => 'ZERO',
        'ALINA_FE_NAME_SHORT'        => 'Z',
        'ALINA_FE_NAME_DESCRIPTION'  => 'DEV. ZERO.',
        'ALINA_FE_MENU_TOOL'         => 1,
        'ALINA_FE_MENU_REGISTRATION' => 1,
    ],
];
