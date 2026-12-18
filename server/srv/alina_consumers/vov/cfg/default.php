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
        'VITE_APP_ALINA_FOLDER'           => '_specific/vov',
        'VITE_APP_ALINA_TITLE'            => 'Осетровский плацдарм',
        'VITE_APP_ALINA_NAME'             => 'Осетровский плацдарм',
        'VITE_APP_ALINA_NAME_SHORT'       => 'Осетровский плацдарм',
        'VITE_APP_ALINA_NAME_DESCRIPTION' => 'Мемориальный комплекс "Осетровский плацдарм"',
        'VITE_APP_ALINA_MENU_TOOL'        => 0,
        'VITE_APP_ALINA_MENU_REGISTRATION' => 0,
    ],
];
