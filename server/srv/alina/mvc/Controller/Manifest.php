<?php

namespace alina\mvc\Controller;

use alina\mvc\Model\tale as taleAlias;
use alina\mvc\View\html as htmlAlias;
use alina\Utils\Request;
use Illuminate\Database\Query\Builder as BuilderAlias;

class Manifest
{
    public function __construct()
    {
        //AlinaRejectIfNotAdmin();
    }

    /**
     * @route /Manifest/index
     * @route /Manifest/index/test/path/parameters
     * @route /manifest.json
     */
    public function actionIndex(...$arg)
    {
        header('Content-Type: application/manifest+json');
        $vd = $this->actionData();
        AlinaEcho((new htmlAlias())->piece('/Manifest/actionIndex.php', $vd));
    }

    protected function actionData()
    {
        return [
            'name'       => AlinaCfg('frontend/ALINA_FE_TITLE'),
            'short_name' => AlinaCfg('frontend/ALINA_FE_NAME_DESCRIPTION'),
            'display'    => "standalone",
            'icons'      => [
                'src'     => "/favicon.svg",
                'sizes'   => "any",
                'type'    => "image/svg-xml",
                'purpose' => "any",
            ],
            'scope'            => "/",
            'start_url'        => "/",
            'theme_color'      => "#000000",
            'background_color' => "#000000",
        ];
    }
}
