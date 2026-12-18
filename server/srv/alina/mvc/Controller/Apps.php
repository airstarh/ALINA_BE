<?php

namespace alina\mvc\Controller;

use alina\mvc\View\html;
use alina\Watcher;

class Apps
{
    /**
     * Summary of actionIndex
     * @return void
     */
    public function actionVue()
    {
        AlinaEcho(AlinaFeHtml());
    }

    public function actionVue3video()
    {
        AlinaEcho(AlinaFeHtml('vue3video'));
    }
}
