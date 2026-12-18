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
        'ALINA_FE_ANALYTICS'         => [
            'yandexMetrika' => 91541361,
        ],
        'ALINA_FE_FOLDER'            => '_specific/vov',
        'ALINA_FE_TITLE'             => 'Осетровский плацдарм',
        'ALINA_FE_NAME'              => 'Осетровский плацдарм',
        'ALINA_FE_NAME_SHORT'        => 'Осетровский плацдарм',
        'ALINA_FE_NAME_DESCRIPTION'  => 'Мемориальный комплекс "Осетровский плацдарм"',
        'ALINA_FE_MENU_TOOL'         => 0,
        'ALINA_FE_MENU_REGISTRATION' => 0,
    ],
];
