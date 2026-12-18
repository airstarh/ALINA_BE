<?php

return [
    'appNamespace'  => 'vov',
    'title'         => 'Осетровский плацдарм',
    'description'   => 'Мемориальный комплекс "Осетровский плацдарм"  Острогожского историко-художественного музея им. И.Н. Крамского',
    'logVisitsToDb' => true,
    'db'            => require_once(__DIR__ . DIRECTORY_SEPARATOR . 'db.php'),
    'mvc'           => [
        'defaultController'      => 'Main',
        'defaultAction'          => 'index',
        'pageNotFoundController' => 'Main',
        'pageNotFoundAction'     => '404',
        'structure'              => [],
    ],
    'frontend' => [
        'ALINA_FE_FOLDER'            => '_specific/vov',
        'ALINA_FE_TITLE'             => 'Осетровский плацдарм',
        'ALINA_FE_NAME'              => 'Осетровский плацдарм',
        'ALINA_FE_NAME_SHORT'        => 'Осетровский плацдарм',
        'ALINA_FE_NAME_DESCRIPTION'  => 'Мемориальный комплекс "Осетровский плацдарм"',
        'ALINA_FE_VIDEO_SOCKET'      => 'https://ospl1942.ru',
        'ALINA_FE_YANDEX_MAP'        => '716acc81-eeeb-4db9-a3d6-eb1d1c5f7b55',
        'ALINA_FE_YANDEX_METRIKA'    => 91541361,
        'ALINA_FE_GOOGLE_ANALYTICS'  => '',
        'ALINA_FE_MENU_TOOL'         => 0,
        'ALINA_FE_MENU_REGISTRATION' => 0,
    ],
];
