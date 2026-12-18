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
        'ALINA_FE_VIDEO_SOCKET'      => 'https://azo.zadobro.crazedns.ru',
        'ALINA_FE_YANDEX_MAP'        => '716acc81-eeeb-4db9-a3d6-eb1d1c5f7b55',
        'ALINA_FE_YANDEX_METRIKA'    => '',
        'ALINA_FE_GOOGLE_ANALYTICS'  => '',
        'ALINA_FE_MENU_TOOL'         => 1,
        'ALINA_FE_MENU_REGISTRATION' => 1,
    ],
];
