<?php

use alina\mvc\View\html;

return [
    'appNamespace'  => 'alina',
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
        'sitemap.xml'   => 'sitemap',
        'manifest.json' => 'Manifest',
        'история/:p1'   => 'tale/upsert/:p1',
    ],
    'debug' => [
        'toPage' => true,
        'toDb'   => true,
        'toFile' => true,
    ],
    'watcher' => [
        'maxPer1sec'             => 20,
        'maxPer10secs'           => (10 / 5 * 20),
        'maxPer1min'             => (60 / 2 * 20),
        'maxPer10mins'           => (60 * 60 / 2 * 20),
        'maxBanPointsPer1minute' => 10,
        'maxBanPointsPer1hour'   => 250,
        'classDataFiltration'    => '',
        'fileUpload'             => [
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
                'privileged' => -1,
            ],
        ],
    ],
    'mailer' => require_once(__DIR__ . DIRECTORY_SEPARATOR . 'mailer.php'),
    'html'   => [
        'css' => [
            //Bootstrap Framework.
            '/kiss/their.bootstrap/bootstrap.min.css',
            '/kiss/their.bootstrap-icons/bootstrap-icons.css',

            // Ckeditor
            //@see https://ckeditor.com/docs/ckeditor5/latest/builds/guides/integration/content-styles.html#sharing-content-styles-between-frontend-and-backend
            '/kiss/their.ck/index.css',

            // Alina
            '/kiss/alina.css/index.css',
            '/kiss/alina.css.specific/index.css',

        ],
        'js' => [
            //Bootstrap JS
            '/kiss/their.bootstrap/bootstrap.bundle.min.js',

            // Alina.
            '/kiss/alina.js/alina-js-collector.php',
        ],
        'meta' => [],
    ],
    // AlinaConfigurator publishes this entire section, including resolved closures.
    'frontend' => [
        'path'                              => '/#',
        'login'                             => '/auth/login',
        'logout'                            => '/auth/logout',
        'register'                          => '/auth/register',
        'profile'                           => '/auth/profile',
        'resetPasswordRequest'              => '/auth/reset_password_request',
        'resetPasswordWithCode'             => '/auth/reset_password_with_code',
        'changePassword'                    => '/auth/change_password',
        'feed'                              => '/tale/feed',
        'taleUpsert'                        => '/tale/upsert',
        'taleNew'                           => '/tale/new',
        'ALINA_FE_FOLDER'                   => '_specific/default',
        'ALINA_FE_TITLE'                    => 'ALINA_FE_TITLE',
        'ALINA_FE_NAME'                     => 'ALINA_FE_NAME',
        'ALINA_FE_NAME_SHORT'               => 'ALINA_FE_NAME_SHORT',
        'ALINA_FE_NAME_DESCRIPTION'         => 'ALINA_FE_NAME_DESCRIPTION DESCRIPTION',
        'ALINA_FE_FOOTER'                   => static fn () => (new html())->piece('/_system/html/_commonFooter.php'),
        'ALINA_FE_VIDEO_SOCKET'             => '',
        'ALINA_FE_TURN_URL'                 => getenv('ALINA_FE_TURN_URL') ?: '',
        'ALINA_FE_TURN_USERNAME'            => getenv('ALINA_FE_TURN_USERNAME') ?: '',
        'ALINA_FE_TURN_CREDENTIAL'          => getenv('ALINA_FE_TURN_CREDENTIAL') ?: '',
        'ALINA_FE_YANDEX_MAP'               => '',
        'ALINA_FE_YANDEX_METRIKA'           => '',
        'ALINA_FE_GOOGLE_ANALYTICS'         => '',
        'ALINA_FE_MENU_TOOL'                => 1,
        'ALINA_FE_MENU_REGISTRATION'        => 1,
        'ALINA_FE_AMOUNT_TALE_PER_PAGE'     => 10,
        'ALINA_FE_AMOUNT_COMMENT_PER_LEVEL' => 10,
        'ALINA_FE_AMOUNT_FILE_PER_TALE'     => -1,
        'ALINA_FE_AMOUNT_MESSAGE_PER_CHAT'  => 1000,
    ],
];
