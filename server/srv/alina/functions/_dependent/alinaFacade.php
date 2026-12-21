<?php

##################################################

use alina\App;
use alina\GlobalRequestStorage;
use alina\Message;
use alina\MessageAdmin;
use alina\mvc\Model\CurrentUser;
use alina\mvc\View\html;
use alina\Router;
use alina\Services\AlinaTranslate;
use alina\Utils\Data;
use alina\Utils\FS;
use alina\Utils\Request;
use alina\Utils\Sys;
use alina\Watcher;

define('ALINA_DT_FORMAT_DB', 'Y-m-d H:i:s');
define('ALINA_DT_FORMAT_DB_D', 'Y-m-d');
define('ALINA_DT_FORMAT_CSV', 'm/d/Y');
define('ALINA_DT_FORMAT_GS', 'M d, Y h:i a O');
define('ALINA_DT_FORMAT_FR', 'ymd');
define('ALINA_DT_FORMAT_CB', 'Ymd');
define('ALINA_DT_FORMAT_ACH', 'ymd');
define('ALINA_DT_FORMAT_ACHT', 'Hi');
define('ALINA_DT_FORMAT_SSC', 'm/d/y');
define('ALINA_DT_FORMAT_LOA', 'F d');
define('ALINA_DT_FORMAT_LOA_LONG', 'F d, Y');
define('ALINA_DT_FORMAT_ISO8601', 'Y-m-d\TH:i:s\Z');
##################################################
define('ALINA_FILE_UPLOAD_KEY', 'userfile');
##################################################
/**
 * @return App
 * @throws Exception
 */

function Alina(): App
{
    return App::get();
}

function AlinaCfg($path)
{
    return Alina()::getConfig($path);
}

function AlinaCfgDefault($path)
{
    return Alina()::getConfigDefault($path);
}

function AlinaCfgResolve($rawConfig)
{
    if ($rawConfig instanceof Closure) {
        return AlinaCfgResolve($rawConfig());
    }

    if (is_object($rawConfig)) {
        return (object) AlinaCfgResolve(get_object_vars($rawConfig));
    }

    if (! is_array($rawConfig)) {
        return $rawConfig;
    }

    $res = [];

    foreach ($rawConfig as $key => $value) {
        $res[$key] = AlinaCfgResolve($value);
    }

    return $res;
}

function AlinaGetNowInDbFormat()
{
    if (defined('ALINA_TIME')) {
        return date(ALINA_DT_FORMAT_DB, ALINA_TIME);
    }
    else {
        return date(ALINA_DT_FORMAT_DB);
    }
}

function AlinaResponseSuccess($success = 1)
{
    static $flagAlreadySet = 0;

    if ($success != 1 && $flagAlreadySet === 0) {
        Message::setDanger('Response is not success');
        $flagAlreadySet = 1;
    }
    GlobalRequestStorage::set('alina_response_success', $success);
}

function AlinaIsResponseSuccess()
{
    return GlobalRequestStorage::get('alina_response_success');
}

##################################################
#region Access

function AlinaAccessIfLoggedIn()
{
    return CurrentUser::obj()->isLoggedIn();
}

function AlinaAccessIfAdminOrNotProd()
{
    return CurrentUser::obj()->isAdmin() || ALINA_MODE !== 'PROD';
}

function AlinaAccessIfAdmin()
{
    return CurrentUser::obj()->isAdmin();
}

function AlinaAccessIfModerator()
{
    return CurrentUser::obj()->hasRole('moderator');
}

function AlinaAccessIfOwner($owner_id)
{
    return CurrentUser::obj()->id() == $owner_id;
}

function AlinaAccessIfAdminOrModeratorOrOwner($owner_id)
{
    return
            AlinaAccessIfOwner($owner_id) || AlinaAccessIfAdmin() || AlinaAccessIfModerator();
}

function AlinaAccessIfAdminOrModerator()
{
    return
            AlinaAccessIfAdmin() || AlinaAccessIfModerator();
}

#####

function AlinaReject($page = null, $code = 403, $message = 'ACCESS DENIED', $messageParams = [], bool $translate = true)
{
    AlinaResponseSuccess(0);
    Message::setDanger($message, $messageParams, $translate);

    if ($page) {
        if (Request::obj()->AJAX) {
            GlobalRequestStorage::set('client_redirect', [
                'url'     => $page,
                'replace' => false,
                'status'  => $code,
            ]);
            Request::obj()->resetToGet();
            Alina()->mvcGo('Root', 'AccessDenied', [200]);
        }
        else {
            Sys::redirect($page, $code);
        }
    }
    else {
        Request::obj()->resetToGet();
        Alina()->mvcGo('Root', 'AccessDenied', [$code]);
    }
}

/**
 * What is correct HTTP status code when redirecting to a login page?
 * https://stackoverflow.com/questions/2839585/what-is-correct-http-status-code-when-redirecting-to-a-login-page
 */
function AlinaRejectIfNotLoggedIn($code = 302)
{
    if (! AlinaAccessIfLoggedIn()) {
        $path = AlinaFePath('login');
        AlinaReject($path, $code);
    }
}

function AlinaRejectIfNotAdmin()
{
    if (! AlinaAccessIfAdmin()) {
        AlinaReject(null, 403, 'DENIED');
    }
}

function AlinaRejectIfNotAdminOrModeratorOrOwner($id)
{
    if (! AlinaAccessIfAdminOrModeratorOrOwner($id)) {
        AlinaReject(null, 403, 'DENIED');
    }
}

function AlinaRejectIfNotAdminOrModerator()
{
    if (! AlinaAccessIfAdminOrModerator()) {
        AlinaReject(null, 403, 'DENIED');
    }
}


function AlinaRejectIfNotAjax()
{
    if (! Request::obj()->AJAX) {
        AlinaReject(null, 403, 'DENIED');
    }
}


function AlinaRedirectIfNotAjax($to = '/#/', $code = 303)
{
    if (! Request::obj()->AJAX) {
        Sys::redirect($to, $code);
    }
}

#endregion Access
##################################################
/**
 * https://stackoverflow.com/questions/3964793/php-case-insensitive-version-of-file-exists
 */

function Alina_file_exists($fileName, $caseSensitive = false)
{
    if (file_exists($fileName)) {
        return $fileName;
    }

    if ($caseSensitive) {
        return false;
    }
    // Handle case insensitive requests
    $directoryName     = dirname($fileName);
    $fileArray         = glob($directoryName . '/*', GLOB_NOSORT);
    $fileNameLowerCase = strtolower($fileName);

    foreach ($fileArray as $file) {
        if (strtolower($file) == $fileNameLowerCase) {
            return $file;
        }
    }

    return false;
}

##################################################

function AlinaGetCurrentDomainUrl()
{
    $protocol   = $_SERVER['REQUEST_SCHEME'] ?? 'CLI';
    $domainName = $_SERVER['HTTP_HOST']      ?? 'CLI';
    $parts      = [
        $protocol,
        '://',
        $domainName,
    ];

    return implode('', $parts);
}

function AlinaDefineTagRelAlternateUrl()
{
    // $domain = AlinaGetCurrentDomainUrl();
    $domain = '';
    $parts  = [
        $domain,
        AlinaCfg('frontend/path'),
        Router::obj()->pathSys,
    ];

    return implode('', $parts);
}

function AlinaDefineTagRelCanonicalUrl()
{
    $domain = AlinaGetCurrentDomainUrl();
    $parts  = [
        $domain,
        '/',
        Router::obj()->pathSys,
    ];

    return implode('', $parts);
}

function AlinaFeHtml(string $app = 'vue'): string
{
    $html = file_get_contents(ALINA_WEB_PATH . "/apps/{$app}/index.html");

    if ($html === false) {
        throw new RuntimeException('Cannot read the Vue application entry file.');
    }

    $title     = AlinaCfgResolve(AlinaCfg('frontend/ALINA_FE_TITLE'));
    $analytics = ALINA_WEB_PATH . '/kiss/searchengiines/000.php';

    return strtr($html, [
        'PHP_REPLACE_ALINA_FE_TITLE'   => htmlspecialchars((string) $title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        '<!--PHP_REPLACE_CSS-->'       => (new html())->css(),
        '<!--PHP_REPLACE_ANALYTICS-->' => is_file($analytics) ? Sys::template($analytics) : '',
    ]);
}

function AlinaFePath($routeName)
{
    $frontend = AlinaCfg('frontend');
    $blocks   = [];
    $blocks[] = $frontend['path'];
    $blocks[] = $frontend[$routeName];

    return FS::buildPathFromBlocks($blocks);
}

##################################################

function ___($str)
{
    try {
        return AlinaTranslate::obj()->t($str);
    }
    catch (Exception $e) {
        return $str;
    }
}

function ___plural(string $str, int $count): string
{
    try {
        return AlinaTranslate::obj()->plural($str, $count);
    }
    catch (Exception $e) {
        return $str;
    }
}

function ___p(string $str, array $params)
{
    try {
        return vsprintf(___($str), $params);
    }
    catch (Exception $e) {
        return $str;
    }
}

##################################################

function AlinaEchoDraft($data)
{
    echo '<pre>';
    echo PHP_EOL;
    echo PHP_EOL;

    try {
        var_export($data, false);
    }
    catch (Throwable $e) {
        print_r($data);
    }
    echo PHP_EOL;
    echo PHP_EOL;
    echo '</pre>';
    echo '<br>';
    echo PHP_EOL;

    AlinaExit($data);
}

function AlinaEcho(string $string)
{
    echo $string;

    AlinaExit($string);
}

function AlinaExit($data = null)
{
    try {
        $answer         = [];
        $flagSuspicious = AlinaIsResponseSuccess() === 1 ? 0 : 1;

        $answer[] = 'User';
        $answer[] = Message::returnAllDbData();
        $answer[] = 'Admin';
        $answer[] = MessageAdmin::returnAllDbData();
        $answer[] = 'Response';
        #
        $dataString = Data::hlpGetBeautifulJsonString($data);

        if (mb_strlen($dataString) >= 500) {
            $dataString = 'Ok';
        }
        $answer[] = $dataString;
        #
        $answerString = implode(PHP_EOL, $answer);

        Watcher::obj()->answer([
            'answer'     => $answerString,
            'suspicious' => $flagSuspicious,
            'controller' => GlobalRequestStorage::get('BaseModelQueries'),
            'action'     => number_format(Sys::getMicroTimeDifferenceFromNow(\ALINA_MICROTIME), 10, '.', ' '),
        ]);
    }
    catch (Throwable $e) {
        error_log($e->getMessage());
    }
    finally {
        exit();
    }
}

##################################################
#region DEBUG

function AlinaDebug($data)
{
    return Sys::fDebug($data, true, null, 'php');
}

function AlinaDebugJson($data)
{
    Sys::fDebug('>>>>>>>>>>', FILE_APPEND, null, 'json');
    Sys::fDebug($data, FILE_APPEND, null, 'json');
}

function AlinaDebugTime($prepend = [], $append = [])
{
    $data = Sys::reportSpentTime($prepend, $append);
    Sys::fDebug($data, FILE_APPEND, null, 'json');
}

function AlinaDebugMemory($prepend = [], $append = [])
{
    $data = Sys::reportMemoryUsed($prepend, $append);
    Sys::fDebug($data, FILE_APPEND, null, 'json');
}

#endregion DEBUG
##################################################
