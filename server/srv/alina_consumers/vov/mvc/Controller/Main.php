<?php

namespace vov\mvc\Controller;

use alina\mvc\View\html;
use alina\Watcher;

class Main
{
    public function actionIndex()
    {
        AlinaEcho(AlinaFeHtml());
    }

    public function action404()
    {
        AlinaResponseSuccess(0);
        http_response_code(404);
        Watcher::obj()->mVisitAddBanPoints(1);
        AlinaEcho((new html())->page((object) [
            'pageNotFound' => ___('Page not found'),
        ]));
    }
}
