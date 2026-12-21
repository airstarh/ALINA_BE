<?php

namespace alina\mvc\Controller;

use alina\mvc\View\html as html;
use alina\Services\AlinaTranslate;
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
        $vd->config  = (object) AlinaTranslate::obj()->getDict();
        AlinaEcho((new html())->piece('/AlinaConfigurator/js/js.php', $vd));
    }
}
