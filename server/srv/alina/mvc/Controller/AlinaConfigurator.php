<?php

namespace alina\mvc\Controller;

use alina\mvc\View\html as html;
use alina\Services\AlinaTranslate;
use alina\Utils\Request;
use stdClass;

class AlinaConfigurator
{
    public function __construct()
    {
    }

    /**
     * @route /AlinaConfigurator/index
     * @route /AlinaConfigurator/index/test/path/parameters
     */
    public function actionIndex(...$arg)
    {
        header('Content-Type: application/javascript; charset=utf-8');
        $vd          = new stdClass();
        $vd->varName = 'window.ALINA_CONFIGURATOR';
        $vd->config  = (object) AlinaCfgResolve(AlinaCfg('frontend'));
        AlinaEcho((new html())->piece('/AlinaConfigurator/js/js.php', $vd));
    }

    public function actionCss()
    {
        AlinaEcho((new html())->css());
    }

    public function actionDict()
    {
        header('Content-Type: application/javascript; charset=utf-8');

        $vd          = new stdClass();
        $vd->varName = 'window.ALINA_DICT';
        $vd->config  = AlinaTranslate::obj()->getFrontendDict();
        AlinaEcho((new html())->piece('/AlinaConfigurator/js/js.php', $vd));
    }

    public function actionPhrase()
    {
        if (! Request::obj()->isPost($post)) {
            http_response_code(405);
            AlinaEcho('');
            return;
        }

        $phrase = $post->from ?? null;
        if (! is_string($phrase) || trim($phrase) === '' || mb_strlen($phrase) > 444) {
            http_response_code(400);
            AlinaEcho('');
            return;
        }

        $translator = AlinaTranslate::obj();
        $translator->t($phrase);
        if (! isset($translator->getDict()[$phrase])) {
            http_response_code(500);
        }
        AlinaEcho('');
    }
}
