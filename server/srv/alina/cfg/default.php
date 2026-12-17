<?php

return [
    'appNamespace'  => 'alina',
    'title'         => 'Alina: another PHP framework. Powered by BorgTechService.',
    'fileUploadDir' => ALINA_WEB_PATH . DIRECTORY_SEPARATOR . 'uploads',
    'logVisitsToDb' => true,
    'db'            => require_once(__DIR__ . DIRECTORY_SEPARATOR . 'db.php'),
    'dbRetry'       => [
        'timeoutSeconds'  => 150,
        'intervalSeconds' => 10,
    ],
    'mvc' => [
        'defaultController'       => 'Root',
        'defaultAction'           => 'Index',
        'pageNotFoundController'  => 'Root',
        'pageNotFoundAction'      => '404',
        'pageExceptionController' => 'Root',
        'pageExceptionAction'     => 'Exception',
        // Relative Class Namespace Path.
        'structure' => [
            'controller' => 'mvc\Controller',
            'Model'      => 'mvc\Model',
            'View'       => 'mvc\View',
            'template'   => 'mvc\template',
        ],
    ],
    // Routes, Aliases.
    'forceSysPathToAlias' => true,
    'vocAliasUrl'         => [
        'sitemap.xml'                 => 'sitemap',
        'действие/:p2/контроллер/:p1' => 'cont/act/:p1/:p2', // /действие/ВТОРОЙ_ПАРАМЕТР/контроллер/ПЕРВЫЙ_ПАРАМЕТР
        'Рест_Запрос'                 => 'alinaRestAccept/index',
    ],
    'debug' => [
        'toPage' => true,
        'toDb'   => true,
        'toFile' => true,
    ],
    'watcher' => [
        'maxPer1sec'          => 20,
        'maxPer10secs'        => (10 / 5 * 20),
        'maxPer1min'          => (60 / 2 * 20),
        'maxPer10mins'        => (60 * 60 / 2 * 20),
        'classDataFiltration' => '',
        'fileUpload'          => [
            'max' => [
                'registered' => 100,
                'admin'      => -1,
                'moderator'  => -1,
                'privileged' => -1,
            ],
        ],
        'newTale' => [
            'max' => [
                'registered' => 3,
                'admin'      => -1,
                'moderator'  => -1,
                'privileged' => 10,
            ],
        ],
    ],
    'mailer' => require_once(__DIR__ . DIRECTORY_SEPARATOR . 'mailer.php'),
    'html'   => [
        'css' => [
            // Jquery; Jquery UI
            '/kiss/their.bootstrap/jquery-ui.css',

            //Bootstrap Framework.
            '/kiss/their.bootstrap/bootstrap.css',

            // Ckeditor
            //@see https://ckeditor.com/docs/ckeditor5/latest/builds/guides/integration/content-styles.html#sharing-content-styles-between-frontend-and-backend
            '/kiss/their.ck/index.css',

            // Alina
            '/kiss/alina.css/index.css',
            '/kiss/alina.css.specific/index.css',

        ],
        'js' => [
            // Jquery; Jquery UI
            '/kiss/their.bootstrap/jquery.js',
            '/kiss/their.bootstrap/jquery-ui.js',

            //Bootstrap JS
            '/kiss/their.bootstrap/popper.js',
            '/kiss/their.bootstrap/bootstrap.js',

            // Alina.
            '/kiss/alina.js/alina-js-collector.php',
        ],
        'meta' => [],
    ],
    'frontend' => [
        'path'                              => '/#',
        'login'                             => '/auth/login',
        'register'                          => '/auth/register',
        'profile'                           => '/auth/profile',
        'resetPasswordRequest'              => '/auth/reset_password_request',
        'resetPasswordWithCode'             => '/auth/reset_password_with_code',
        'changePassword'                    => '/auth/change_password',
        'feed'                              => '/tale/feed',
        'taleUpsert'                        => '/tale/upsert',
        'taleNew'                           => '/tale/new',
        'VITE_APP_ALINA_FOLDER'             => '_specific/default',
        'VITE_APP_ALINA_DEV_BACKEND_ORIGIN' => '',
        'VITE_APP_ALINA_DOMAIN'             => 'https://zero.home:50443',
        'VITE_APP_ALINA_DOMAIN_CDN'         => 'https://zero.home:50443',
        'VITE_APP_ALINA_TITLE'              => 'DEVELOPMENT TITLE',
        'VITE_APP_ALINA_NAME'               => 'DEVELOPMENT NAME',
        'VITE_APP_ALINA_NAME_SHORT'         => 'DEV',
        'VITE_APP_ALINA_NAME_DESCRIPTION'   => 'DEVELOPMENT DESCRIPTION',
        'VITE_APP_ALINA_FOOTER'             => static fn () => (new alina\mvc\View\html())->piece('/_system/html/_commonFooter.php'),
        'VITE_APP_ALINA_DIST'               => '../ALINA_FE/_GITOUT/_DEVONLY/dist', //ToDo: Redundant
        'VITE_APP_ALINA_API_KEY_YANDEX'     => '716acc81-eeeb-4db9-a3d6-eb1d1c5f7b55',
        'VITE_APP_ALINA_API_KEY_GOOGLE'     => '',
        'VITE_APP_ALINA_API_KEY_MS'         => '',
        'VITE_APP_ALINA_API_KEY_VK'         => '',
        'VITE_APP_ALINA_API_KEY_MAILRU'     => '',
        'VITE_APP_ALINA_API_KEY_TELEGA'     => '',
        'VITE_APP_ALINA_API_KEY_VATSAPP'    => '',
        'VITE_APP_ALINA_API_KEY_SKYPE'      => '',
        'VITE_APP_ALINA_API_KEY_ICQ'        => '',
        'VITE_APP_ALINA_API_KEY_UDF1'       => '',
        'VITE_APP_ALINA_API_KEY_UDF2'       => '',
        'VITE_APP_ALINA_API_KEY_UDF3'       => '',
        'VITE_APP_ALINA_API_KEY_UDF4'       => '',
        'VITE_APP_ALINA_API_KEY_UDF5'       => '',
        'VITE_APP_ALINA_MENU_TOOL'          => 1,
        'VITE_APP_ALINA_MENU_REGISTRATION'  => 1,
    ],
];
