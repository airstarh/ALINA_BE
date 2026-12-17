<?php

namespace alina\mvc\Controller;

use alina\mvc\View\html as html;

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

        $vd = (object) AlinaCfgResolve(AlinaCfg('frontend'));
        #####
        AlinaEcho((new html())->piece('/AlinaConfigurator/js/js.php', $vd));
    }
}
