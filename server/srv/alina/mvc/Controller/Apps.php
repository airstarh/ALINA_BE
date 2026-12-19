<?php

namespace alina\mvc\Controller;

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
