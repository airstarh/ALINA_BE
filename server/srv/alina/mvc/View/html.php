<?php

namespace alina\mvc\View;

use alina\GlobalRequestStorage;
use alina\Message;
use alina\MessageAdmin;
use alina\mvc\View\json as jsonView;
use alina\Utils\Request;
use alina\Utils\Sys;
use ErrorException;
use Exception;

class html
{
    #region Init
    public static $htmLayout             = '_system/html/htmlLayout.php';
    public static $htmLayoutWide         = '_system/html/htmlLayoutWide.php';
    public static $htmLayoutMiddled      = '_system/html/htmlLayoutMiddled.php';
    public static $htmLayoutCleanBody    = '_system/html/htmlLayoutCleanBody.php';
    public static $htmLayoutErrorCatcher = '_system/html/htmlLayoutErrorCatcher.php';
    public static $htmlLayoutVirgin      = '_system/html/htmlLayoutVirgin.php';
    #####
    public static $htmlMenu   = '/_system/html/menu.php';
    public static $htmlFooter = '/_system/html/_commonFooter.php';
    #####
    public $mvcTemplateRoot                         = null;
    public $mvcTemplateRootDefault                  = 'mvc/template';
    public $currentControllerDir                    = 'Root';
    public $currentActionFileName                   = 'actionIndex';
    public $ext                                     = 'php';
    public $pathToCurrentControllerActionLayoutFile = null;
    public $pathToGlobalHtmlPageWrapper             = '_system/html/htmlLayout.php';
    public $messageLayout                           = '_system/html/message.php';
    public $content                                 = '';

    public function __construct()
    {
        $this->mvcTemplateRoot        = AlinaCfg('mvc/structure/template');
        $this->mvcTemplateRootDefault = AlinaCfgDefault('mvc/structure/template');
        $this->defineCurrentControllerDir();
        $this->defineCurrentActionFile();
    }

    #endregion Init
    #region Blocks Generation
    public function defineCurrentControllerDir()
    {
        $this->currentControllerDir = \alina\Utils\Resolver::shortClassName(Alina()->currentController);
    }

    public function defineCurrentActionFile()
    {
        $this->currentActionFileName = Alina()->currentAction;
    }

    public function page($data = null, $htmlLayout = false)
    {
        /**
         * Global patch for REST API (ajax) requests.
         */
        if (Sys::isAjax() || Request::obj()->METHOD === 'CLI' || Request::obj()->DOMAIN === 'CLI') {
            return (new jsonView())->standardRestApiResponse($data);
        }

        if ($htmlLayout) {
            $this->pathToGlobalHtmlPageWrapper = $htmlLayout;
        }
        $this->content = $this->piece($this->definePathToCurrentControllerActionLayoutFile(), $data);

        if (false === $this->content) {
            if ($data === null) {
                $this->content = '';
            }
            else {
                $this->content = [
                    '<div class="ck-content">',
                    '<pre>',
                    var_export($data, 1),
                    '</pre>',
                    '</div>',
                ];
                $this->content = implode('', $this->content);
            }
        }
        $htmlString = $this->piece($this->pathToGlobalHtmlPageWrapper, $this);

        return $htmlString;
    }

    public function piece($mvcRelativePathLayout, $data = null, $return = true)
    {
        $templateRealPath = $this->resolvePathToTemplate($mvcRelativePathLayout);

        if (false === $templateRealPath) {
            return false;
        }
        $htmlString = Sys::template($templateRealPath, $data);

        if ($return) {
            return $htmlString;
        }
        else {
            echo $htmlString;
        }

        return true;
    }

    public function resolvePathToTemplate($mvcRelativePathLayout)
    {
        try {
            $templateFile = \alina\Utils\FS::buildPathFromBlocks($this->mvcTemplateRoot, $mvcRelativePathLayout);
            $templateFile = Alina()->resolvePath($templateFile);

            return $templateFile;
        }
        catch (ErrorException $e) {
            try {
                $templateFile = \alina\Utils\FS::buildPathFromBlocks($this->mvcTemplateRootDefault, $mvcRelativePathLayout);
                $templateFile = Alina()->resolvePath($templateFile);

                return $templateFile;
            }
            catch (Exception $e) {
                return false;
            }
        }
    }

    public function definePathToCurrentControllerActionLayoutFile()
    {
        $p = \alina\Utils\FS::buildPathFromBlocks(
            $this->currentControllerDir,
            $this->currentActionFileName . ".{$this->ext}"
        );
        $this->pathToCurrentControllerActionLayoutFile = $p;

        return $p;
    }

    #endregion Blocks Generation
    ##################################################
    #region HTML page specials (css, js, etc.)
    public function pageTitle()
    {
        $res = GlobalRequestStorage::get('pageTitle');

        if ($res) {
            return strip_tags($res);
        }

        return AlinaCfg('frontend/ALINA_FE_TITLE');
    }

    public function pageDescription()
    {
        $res = GlobalRequestStorage::get('pageDescription');

        if ($res) {
            return $res;
        }

        return AlinaCfg('frontend/ALINA_FE_NAME_DESCRIPTION');
    }

    public function tagRelAlternateUrl()
    {
        $res = GlobalRequestStorage::get('tagRelAlternateUrl');

        return $res;
    }

    public function tagRelCanonicalUrl()
    {
        $res = GlobalRequestStorage::get('tagRelCanonicalUrl');

        return $res;
    }

    public function css()
    {
        $urls = AlinaCfg('html/css');

        if (! empty($urls && \alina\Utils\Data::isIterable($urls))) {
            $result = '';

            foreach ($urls as $i => $url) {
                $result .= $this->piece('_system/html/tag/link.php', $url);
                $result .= PHP_EOL;
            }

            return $result;
        }

        return '';
    }

    public function js()
    {
        $urls = AlinaCfg('html/js');

        if (! empty($urls && \alina\Utils\Data::isIterable($urls))) {
            $result = '';

            foreach ($urls as $i => $url) {
                $result .= $this->piece('_system/html/tag/script.php', $url);
            }

            return $result;
        }

        return '';
    }

    public function messages()
    {
        $str = '';
        $str .= Message::returnAllHtmlString();

        if (AlinaAccessIfAdmin()) {
            $str .= MessageAdmin::returnAllHtmlString();
        }

        return $str;
    }

    public function content()
    {
        return $this->content;
    }

    #endregion HTML page specials (css, js, etc.)
    ##################################################
    #region Elements
    public static function elForm($p = [])
    {
        return (new static())->piece('_system/html/_form/form.php', (object)$p);
    }

    public static function elBootstrapBadge(array $p = [])
    {
        return (new static())->piece('_system/html/tag/bootstrapBadge.php', (object)$p);
    }

    public static function elFormSelectOneSimple(array $p = [])
    {
        return (new static())->piece('_system/html/_form/selectOneSimple.php', (object)$p);
    }

    public static function elFormSelect(array $p = [])
    {
        return (new static())->piece('_system/html/_form/select.php', (object)$p);
    }

    public static function elFormInputText(array $p = [])
    {
        return (new static())->piece('_system/html/_form/inputText.php', (object)$p);
    }

    public static function elFormStandardButtons(array $p = [])
    {
        return (new static())->piece('_system/html/_form/standardFormButtons.php', (object)$p);
    }
    #endregion Elements
}
