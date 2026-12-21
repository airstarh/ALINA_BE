<?php

namespace alina\Utils;

use alina\AppExceptionValidation;
use alina\Message;
use Closure;
use DOMXpath;
use ErrorException;
use Exception;
use IvoPetkov\HTML5DOMDocument;
use stdClass;
use Throwable;

class Data
{
    /**
     * Checks if a $subject could be passed to foreach.
     * @param mixed $subject
     * @return bool
     */
    public static function isIterable($subject)
    {
        return (is_array($subject) || is_object($subject));
    }

    public static function toArray($v)
    {
        if (is_array($v)) {
            return $v;
        }

        if (static::isIterable($v)) {
            $array = json_decode(json_encode($v), true);
        }
        else {
            $array = [$v];
        }

        return $array;
    }

    /**
     * @param $v
     * @return object
     * @throws Exception
     */
    public static function toObject($v): object
    {
        if (is_object($v)) {
            return $v;
        }

        if (is_array($v)) {
            $obj = new stdClass();

            foreach ($v as $key => $value) {
                $obj->{$key} = $value;
            }

            return $obj;
        }

        if (is_string($v)) {
            $decoded = null;

            if (Data::isStringValidJson($v, $decoded)) {
                return Data::toObject($decoded);
            }
        }

        $obj                        = new stdClass();
        $obj->artificialScalarValue = $v;

        return $obj;
    }

    //@link https://stackoverflow.com/a/6041773/3142281
    public static function isStringValidJson($string, &$objDecoded = null)
    {
        try {
            $objDecoded = json_decode((string) $string, false, 512);

            return (json_last_error() === JSON_ERROR_NONE);
        }
        catch (Throwable $e) {
            return false;
        }
    }

    public static function isJsonEncodedObject($v, &$objDecoded = null)
    {
        return is_string($v)
               && (
                   Str::ifContains($v, '{')
                   || Str::ifContains($v, '[')
               )
               && static::isStringValidJson($v, $objDecoded)
        ;
    }

    ##################################################
    #region Search and replace
    public static function itrSearchReplace(&$itr, $strFrom, $strTo, &$tCount = 0, $flagRenameKeysAlso = false)
    {
        /*
         * $itr is iterable value
         * */
        if (static::isIterable($itr)) {
            foreach ($itr as $k => &$v) {
                $iCount = 0;

                #####
                //ToDo: think on it or never use flagRenameKeysAlso :-)
                if ($flagRenameKeysAlso) {
                    $k = str_replace($strFrom, $strTo, $k, $iCount);
                    $tCount += $iCount;
                }

                #####
                /**
                 * If Array or Object
                 */
                if (static::isIterable($v)) {
                    $v = static::itrSearchReplace($v, $strFrom, $strTo, $tCount, $flagRenameKeysAlso);
                } /*
                  * If JSON string
                  * */ elseif (static::isJsonEncodedObject($v)) {
                    Message::setInfo('JFYI: JSON string is inside JSON ');
                    $res = static::jsonSearchReplace($v, $strFrom, $strTo);
                    $v   = $res->strRes;
                    $tCount += $res->tCount;
                }
                /**
                 * If Serialized string
                 */ elseif (false !== static::megaUnserialize($v, $itr2)) {
                    Message::setInfo('JFYI: Serialized data is inside JSON');
                    $vMid = static::itrSearchReplace($itr2, $strFrom, $strTo, $tCount, $flagRenameKeysAlso);
                    $v    = serialize($vMid);
                }
                /**
                 * If a string
                 */ #
                else {
                    if (
                        $v === $strFrom
                    ) {
                        $v = $strTo;
                        ++$tCount;
                    }
                    else {
                        if (is_string($v) && is_string($strFrom)) {
                            $v = static::itrSearchReplace($v, $strFrom, $strTo, $tCount, $flagRenameKeysAlso);
                        }
                    }
                }
            }
        } /*
          * $itr is primitive
          * */ else {
            $iCount           = 0;
            $itrType          = gettype($itr);
            $itrChanged       = str_replace($strFrom, $strTo, $itr, $iCount);
            $itrChangedCasted = static::cast($itrChanged, $itrType);

            if ((string) $itrChanged == (string) $itrChangedCasted) {
                $itr = $itrChangedCasted;
            }
            else {
                $itr = $itrChanged;
            }
            $tCount += $iCount;
        }

        return $itr;
    }

    public static function itrCastToHealth(&$itr)
    {
        /*
        * $itr is iterable value
      * */
        if (static::isIterable($itr)) {
            foreach ($itr as $k => &$v) {
                #####
                /**
                 * If $v Array or Object
                 */
                if (static::isIterable($v)) {
                    $v = static::itrCastToHealth($v);
                }
                /*
                 * If $v JSON string
                 * */
                // elseif (is_string($v) && static::isStringValidJson($v)) {
                //     Message::setInfo('JFYI: JSON string is inside JSON ');
                //     $res    = static::jsonSearchReplace($v, $strFrom, $strTo);
                //     $v      = $res->strRes;
                // }
                /**
                 * If $v Serialized string
                 */
                // elseif (FALSE !== static::megaUnserialize($v, $itr2)) {
                //     Message::setInfo('JFYI: Serialized data is inside JSON');
                //     $vMid = static::itrCastToHealth($itr2);
                //     $v    = serialize($vMid);
                // }
                /**
                 * If $v a string or primitive
                 */ #
                else {
                    $v = static::itrCastToHealth($v);
                }
            } // END foreach
        } // END if
        #####
        /*
         * $itr is primitive
         * */ #
        else {
            if ($itr === '0' || $itr === 0) {
                return 0;
            }

            if ($itr === null) {
                return null;
            }

            if ($itr === '') {
                return null;
            }

            if ($itr === 'ALINA_EMPTY_STRING') {
                return '';
            }

            if ($itr === 'null' || $itr === 'NULL') {
                return null;
            }

            if ($itr === 'true' || $itr === 'TRUE') {
                return true;
            }

            if ($itr === 'false' || $itr === 'FALSE') {
                return false;
            }

            if (
                Str::startsWith($itr, '"')
                && Str::endsWith($itr, '"')
            ) {
                return trim($itr, '"');
            }

            try {
                if (is_numeric($itr) && 1 * $itr == $itr) {
                    return 1 * $itr;
                }
            }
            catch (Exception $e) {
                return $itr;
            }
        }

        return $itr;
    }

    public static function cast($val, $type)
    {
        switch ($type) {
            case 'object':
                return (object) $val;

                break;
            case 'array':
                return (array) $val;

                break;
            case 'string':
                return (string) $val;

                break;
            case 'float':
            case 'double':
            case 'real':
                return (float) $val;

                break;
            case 'bool':
            case 'boolean':
                return (bool) $val;

                break;
            case 'int':
            case 'integer':
                return (int) $val;

                break;
        }
        ;

        return null;
    }

    public static function serializedDataSearchReplace($strSource, $strFrom = '', $strTo = '', &$tCount = 0, $flagRenameKeysAlso = false)
    {
        #region Defaults
        $data = (object) [
            'strSource'       => $strSource,
            'mixedSource'     => '',
            'strRes'          => '',
            'mixedRes'        => [],
            'mixedResControl' => [],
            'strResControl'   => '',
            'strFrom'         => $strFrom,
            'strTo'           => $strTo,
            'tCount'          => 0,
        ];
        #endregion Defaults
        $mixedSource     = static::megaUnserialize($strSource);
        $mixedSourceCopy = static::megaUnserialize($strSource);

        if (false == $mixedSourceCopy) {
            Message::setDanger('Cannot unserialize data :-(');

            return $data;
        }
        $mixedRes = static::itrSearchReplace($mixedSourceCopy, $strFrom, $strTo, $tCount, $flagRenameKeysAlso);
        $strRes   = serialize($mixedRes);

        if (Str::ifContains($strRes, '__PHP_Incomplete_Class')) {
            Message::setDanger('Serialized result is incomplete!');
        }
        /*
         * Double-check if data is transformed correctly.
         */
        //$mixedResControl = unserialize($strRes);
        //$strResControl   = serialize($mixedResControl);
        $mixedResControl = [];
        $strResControl   = [];
        $data            = (object) [
            'strSource'       => $strSource,
            'mixedSource'     => $mixedSource,
            'strRes'          => $strRes,
            'mixedRes'        => $mixedRes,
            'mixedResControl' => $mixedResControl,
            'strResControl'   => $strResControl,
            'strFrom'         => $strFrom,
            'strTo'           => $strTo,
            'tCount'          => $tCount,
        ];

        return $data;
    }

    #endregion Search and replace
    ##################################################
    /**
     * Transforms input data to 'ASC' or 'DESC' string.
     * @param string|int|bool $dir
     * @return string 'ASC' or 'DESC'
     */
    public static function getSqlDirection($dir)
    {
        if (is_string($dir)) {
            $dir = trim(strtoupper($dir));

            if ($dir === 'ASC' || $dir === 'DESC') {
                return $dir;
            }
        }
        $dir = filter_var($dir, FILTER_VALIDATE_BOOLEAN)
            ? 'ASC'
            : 'DESC';

        return $dir;
    }

    public static function utf8ize($d)
    {
        if (is_array($d) || is_object($d)) {
            foreach ($d as &$v) {
                $v = static::utf8ize($v);
            }
        }
        else {
            $enc   = mb_detect_encoding($d);
            $value = iconv($enc, 'UTF-8', $d);

            return $value;
        }

        return $d;
    }

    //ToDo: Less heavy. Validate input.
    public static function mergeObjects(...$objects)
    {
        $res = new stdClass();

        foreach ($objects as $o) {
            $res = (object) array_merge((array) $res, (array) $o);
        }

        return $res;
    }

    /**
     * Designed to completely remove WordPress problem
     * https://stackoverflow.com/questions/3148712/regex-code-to-fix-corrupt-serialized-php-data/55074706#55074706
     * @param string $str
     * @param null | string $resultOfUnserialization
     * @return bool|array
     */
    public static function megaUnserialize($str, &$resultOfUnserialization = null)
    {
        //ToDo: see later: https://stackoverflow.com/a/38708463/3142281
        #region Simple Security
        if (
            empty($str)
            || ! is_string($str)
            || ! preg_match('/^[aOs]:/', $str)
        ) {
            return false;
        }
        $str = stripslashes($str);

        #endregion Simple Security
        ####################################################################################################
        try {
            ####################################################################################################
            #region SOLUTION 0
            // PHP default :-)
            $repSolNum               = 0;
            $strFixed                = $str;
            $resultOfUnserialization = @unserialize($strFixed);

            if (false !== $resultOfUnserialization) {
                return $resultOfUnserialization;
            }
            #endregion SOLUTION 0
            ####################################################################################################
            #region SOLUTION 1
            // @link https://stackoverflow.com/a/5581004/3142281
            $repSolNum = 1;
            $strFixed  = preg_replace_callback(
                '/s:([0-9]+):\"(.*?)\";/',
                static function ($matches) {
                    return "s:" . strlen($matches[2]) . ':"' . $matches[2] . '";';
                },
                $str
            );
            $resultOfUnserialization = @unserialize($strFixed);

            if (false !== $resultOfUnserialization) {
                return $resultOfUnserialization;
            }
            #endregion SOLUTION 1
            ####################################################################################################
            #region SOLUTION 2
            // @link https://stackoverflow.com/a/24995701/3142281
            $repSolNum = 2;
            $strFixed  = preg_replace_callback(
                '/s:([0-9]+):\"(.*?)\";/',
                static function ($match) {
                    return "s:" . strlen($match[2]) . ':"' . $match[2] . '";';
                },
                $str
            );
            $resultOfUnserialization = @unserialize($strFixed);

            if (false !== $resultOfUnserialization) {
                return $resultOfUnserialization;
            }
            #endregion SOLUTION 2
            ####################################################################################################
            #region SOLUTION 3
            // @link https://stackoverflow.com/a/34224433/3142281
            $repSolNum = 3;
            // securities
            $strFixed = preg_replace("%\n%", "", $str);
            // doublequote exploding
            $data     = preg_replace('%";%', "µµµ", $strFixed);
            $tab      = explode("µµµ", $data);
            $new_data = '';

            foreach ($tab as $line) {
                $new_data .= preg_replace_callback(
                    '%\bs:(\d+):"(.*)%',
                    static function ($matches) {
                        $string       = $matches[2];
                        $right_length = strlen($string); // yes, strlen even for UTF-8 characters, PHP wants the mem size, not the char count

                        return 's:' . $right_length . ':"' . $string . '";';
                    },
                    $line
                );
            }
            $strFixed                = $new_data;
            $resultOfUnserialization = @unserialize($strFixed);

            if (false !== $resultOfUnserialization) {
                return $resultOfUnserialization;
            }
            #endregion SOLUTION 3
            ####################################################################################################
            #region SOLUTION 4
            // @link https://stackoverflow.com/a/36454402/3142281
            $repSolNum = 4;
            $strFixed  = preg_replace_callback(
                '/s:([0-9]+):"(.*?)";/',
                static function ($match) {
                    return "s:" . strlen($match[2]) . ":\"" . $match[2] . "\";";
                },
                $str
            );
            $resultOfUnserialization = @unserialize($strFixed);

            if (false !== $resultOfUnserialization) {
                return $resultOfUnserialization;
            }
            #endregion SOLUTION 4
            ####################################################################################################
            #region SOLUTION 5
            // @link https://stackoverflow.com/a/38890855/3142281
            $repSolNum = 5;
            $strFixed  = preg_replace_callback('/s\:(\d+)\:\"(.*?)\";/s', static function ($matches) {
                return 's:' . strlen($matches[2]) . ':"' . $matches[2] . '";';
            }, $str);
            $resultOfUnserialization = @unserialize($strFixed);

            if (false !== $resultOfUnserialization) {
                return $resultOfUnserialization;
            }
            #endregion SOLUTION 5
            ####################################################################################################
            #region SOLUTION 6
            // @link https://stackoverflow.com/a/38891026/3142281
            $repSolNum = 6;
            $strFixed  = preg_replace_callback(
                '/s\:(\d+)\:\"(.*?)\";/s',
                static function ($matches) {
                    return 's:' . strlen($matches[2]) . ':"' . $matches[2] . '";';
                },
                $str
            );
            ;
            $resultOfUnserialization = @unserialize($strFixed);

            if (false !== $resultOfUnserialization) {
                return $resultOfUnserialization;
            }
            #endregion SOLUTION 6
            ####################################################################################################
        }
        catch (ErrorException $e) {
            Message::setDanger($e->getMessage(), translate: false);

            return false;
        }

        return false;
    }

    public static function hlpGetBeautifulJsonString($s)
    {
        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

        if (is_resource($s)) {
            $s = 'resource(' . get_resource_type($s) . ')';

            return json_encode($s, $flags);
        }

        if (static::isStringValidJson($s, $decoded)) {
            return json_encode($decoded, $flags);
        }

        try {
            return json_encode($s, $flags);
        }
        catch (Throwable $e) {
            error_log('Alina cannot convert to JSON.');

            return '';
        }
    }

    public static function deleteEmptyProps($d)
    {
        $r = array_filter((array) $d);

        return is_array($d) ? (array) $r : (object) $r;
    }

    public static function getFirstNonEmpty(array $array, $default = null)
    {
        return array_values(array_filter($array))[0] ?? $default;
    }

    public static function isValidMd5($md5)
    {
        return strlen($md5) == 32 && ctype_xdigit($md5);
    }

    #####
    public static function stringify($data)
    {
        if ($data === null) {
            return '';
        }

        $res = json_encode($data, JSON_UNESCAPED_UNICODE);
        $res = json_decode($res, true);

        if (is_array($res)) {
            $flattened_array = [];
            array_walk_recursive($res, static function ($a) use (&$flattened_array) {
                $flattened_array[] = $a;
            });

            $res = array_values($flattened_array);
            $res = array_filter($res);
            $res = implode(' ', $res);
        }

        return (string) $res;
    }
    #####

    /**
     * @param $strJSON
     * @param string $strFrom
     * @param string $strTo
     * @return object
     */
    public static function jsonSearchReplace($strJSON, $strFrom = '', $strTo = '')
    {
        #region Defaults
        $d = (object) [
            'strSource'            => $strJSON,
            'mxdJsonDecoded'       => [],
            'strRes'               => '',
            'mxdResJsonDecoded'    => [],
            'strFrom'              => $strFrom,
            'strTo'                => $strTo,
            'tCount'               => 0,
            'isSourceStrJsonValid' => true,
            'isResStrJsonValid'    => true,
        ];
        #endregion Defaults
        $d->isSourceStrJsonValid = Data::isJsonEncodedObject($d->strSource, $d->mxdJsonDecoded);

        #####
        if ($d->isSourceStrJsonValid) {
            Data::isJsonEncodedObject($d->strSource, $d->mxdResJsonDecoded);
            $d->mxdResJsonDecoded = Data::itrSearchReplace($d->mxdResJsonDecoded, $strFrom, $strTo, $d->tCount);
            $d->strRes            = json_encode($d->mxdResJsonDecoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $d->isResStrJsonValid = Data::isJsonEncodedObject($d->strRes);
        }

        #####
        if (! $d->isSourceStrJsonValid) {
            AlinaResponseSuccess(0);
            Message::setDanger('Invalid SOURCE JSON string', []);
        }

        if (! $d->isResStrJsonValid) {
            AlinaResponseSuccess(0);
            Message::setDanger('Invalid RES JSON string', []);
        }

        return $d;
    }

    ##################################################
    #region Bulk Sanitize
    protected static $arrOutputDoNotTouch = [];
    protected static $arrOutputDoUnset
        = [
            'password',
            'password_confirm',
            'confirm_password',
            'alinapath',
            'dir',
        ];

    protected static $arrSensitiveStorageDoUnset
        = [
            'password',
            'password_confirm',
            'confirm_password',
            'current_password',
            'new_password',
            'alina_form_db_pass',
            'inputpassword',
            'token',
            'user_token',
            'reset_code',
            'authorization',
            'cookie',
            'tmp_name',
        ];

    public static function sensitiveStorageFields(): array
    {
        return static::$arrSensitiveStorageDoUnset;
    }

    public static function sanitizeForStorage(object $object): object
    {
        $copy = static::copyIterable($object);
        static::sanitizeOutputObj($copy, [], static::sensitiveStorageFields());

        return $copy;
    }

    public static function sanitizeOutputObj(object $object, $arrOutputDoNotTouch = null, $arrOutputDoUnset = null)
    {
        $arrOutputDoNotTouch = ($arrOutputDoNotTouch === null) ? static::$arrOutputDoNotTouch : $arrOutputDoNotTouch;
        $arrOutputDoUnset    = ($arrOutputDoUnset === null) ? static::$arrOutputDoUnset : $arrOutputDoUnset;

        $arrOutputDoNotTouch = array_map('mb_strtolower', $arrOutputDoNotTouch);
        $arrOutputDoUnset    = array_map('mb_strtolower', $arrOutputDoUnset);

        static::sanitizeOutputIterable($object, $arrOutputDoNotTouch, $arrOutputDoUnset);

        return $object;
    }

    protected static function sanitizeOutputIterable(&$iterable, array $arrOutputDoNotTouch, array $arrOutputDoUnset): void
    {
        foreach ($iterable as $f => &$v) {
            $fieldName = mb_strtolower((string) $f);

            if (in_array($fieldName, $arrOutputDoNotTouch, true)) {
                continue;
            }

            if (in_array($fieldName, $arrOutputDoUnset, true)) {
                if (is_array($iterable)) {
                    unset($iterable[$f]);
                }
                else {
                    unset($iterable->{$f});
                }

                continue;
            }

            if (static::isIterable($v)) {
                static::sanitizeOutputIterable($v, $arrOutputDoNotTouch, $arrOutputDoUnset);
            }
        }
        unset($v);
    }

    protected static function copyIterable($value)
    {
        if (is_array($value)) {
            $copy = [];

            foreach ($value as $key => $item) {
                $copy[$key] = static::copyIterable($item);
            }

            return $copy;
        }

        if (is_object($value)) {
            $copy = new stdClass();

            foreach ($value as $key => $item) {
                $copy->{$key} = static::copyIterable($item);
            }

            return $copy;
        }

        return $value;
    }

    ##################################################
    protected static $arrInputDoNotTouch = [];
    protected static $arrInputDoUnset    = [];

    public static function sanitizeInputObj(&$object, $arrInputDoNotTouch = null, $arrInputDoUnset = null)
    {
        #####
        $arrInputDoNotTouch = ($arrInputDoNotTouch === null) ? static::$arrInputDoNotTouch : $arrInputDoNotTouch;
        $arrInputDoUnset    = ($arrInputDoUnset === null) ? static::$arrInputDoUnset : $arrInputDoUnset;

        #####
        foreach ($object as $f => &$v) {
            #####
            if (in_array($f, $arrInputDoNotTouch)) {
                continue;
            }

            #####
            if (is_string($object->{$f})) {
                $object->{$f} = trim($object->{$f});
            }

            #####
            if (in_array($f, $arrInputDoUnset)) {
                unset($object->{$f});

                continue;
            }
        }

        return $object;
    }

    #endregion Bulk Sanitize
    ##################################################
    ##################################################
    ##################################################
    #region Filter_Var
    public static function smartTrim(?string $v)
    {
        $v = trim((string) $v);

        if ($v === '') {
            $v = null;
        }

        return $v;
    }

    public static function filterObject(stdClass &$data, array $filters)
    {
        foreach ($data as $fName => $fValue) {
            if (! empty($filters[$fName])) {
                foreach ($filters[$fName] as $filter) {
                    if (is_string($filter) && function_exists($filter)) {
                        $data->{$fName} = $filter($data->{$fName});
                    }
                    else {
                        if ($filter instanceof Closure) {
                            $data->{$fName} = call_user_func($filter, $data->{$fName});
                            ;
                        }
                        else {
                            if (is_array($filter)) {
                                $argsAmount = count($filter);
                                switch ($argsAmount) {
                                    case 2:
                                        [$obj, $method] = $filter;
                                        $data->{$fName} = call_user_func([$obj, $method], $data->{$fName});

                                        break;
                                }
                            }
                        }
                    }
                    // ToDo: Maybe more abilities for filter.
                }
            }
        }
    }

    public static function filterVarBoolean($v)
    {
        $v = filter_var($v, FILTER_VALIDATE_BOOLEAN);

        return $v;
    }

    public static function filterVarInteger($v)
    {
        $v = filter_var($v, FILTER_SANITIZE_NUMBER_INT);

        return $v;
    }

    public static function filterVarFloat($v)
    {
        $v = filter_var(
            $v,
            FILTER_SANITIZE_NUMBER_FLOAT,
            FILTER_FLAG_ALLOW_FRACTION | FILTER_FLAG_ALLOW_SCIENTIFIC
        );

        return $v;
    }

    public static function filterVarStrProperName($v)
    {
        $v = str_replace(
            ['\'', '"'],
            ['&#39;', '&#34;'],
            strip_tags((string)$v)
        );

        return $v;
    }

    public static function filterVarStripTags($v)
    {
        $v = strip_tags((string) $v);

        return $v;
    }

    public static function filterVarStrHtml($v)
    {
        #
        if (empty($v)) {
            return '';
        }
        #
        $forbidden = [
            '//style',
            '//script',
        ];
        #
        $html = $v;
        #
        $HTML5DOMDocument                     = new HTML5DOMDocument();
        $HTML5DOMDocument->preserveWhiteSpace = true;
        $HTML5DOMDocument->formatOutput       = false;
        $HTML5DOMDocument->loadHTML($html);
        #
        $DOMXpath = new DOMXpath($HTML5DOMDocument);

        foreach ($DOMXpath->query(implode('|', $forbidden)) as $node) {
            $node->parentNode->removeChild($node);
        }
        #
        $body     = $HTML5DOMDocument->getElementsByTagName('body')->item(0);
        $bodyHTML = $body->innerHTML;

        return $bodyHTML;
    }

    #rendegion Filter_Var
    ##################################################
    #region Validate
    public static function validateObject(stdClass &$data, array $validators)
    {
        foreach ($data as $fName => $fValue) {
            if (! empty($validators[$fName])) {
                foreach ($validators[$fName] as $validator) {
                    $VALIDATION_RESULT = true;

                    #####
                    if (is_array($validator) && array_key_exists('f', $validator)) {
                        $CHECKER = $validator['f'];
                    }
                    elseif (is_string($validator) || is_bool($validator)) {
                        $CHECKER   = $validator;
                        $validator = [$validator];
                    }
                    else {
                        Message::setDanger("Undefined validator for %s", [$fName]);

                        continue;
                    }
                    ;
                    #####
                    $errorIf = (isset($validator['errorIf']))
                        ? $validator['errorIf']
                        : [false, 0, '', null];
                    $msg = (! empty($validator['msg']))
                        ? $validator['msg']
                        : "Double check field value.";

                    #####
                    if (is_bool($CHECKER)) {
                        $VALIDATION_RESULT = $CHECKER;
                    }
                    elseif (is_string($CHECKER) && function_exists($CHECKER)) {
                        $VALIDATION_RESULT = $CHECKER($fValue);
                    }
                    elseif ($CHECKER instanceof Closure) {
                        $VALIDATION_RESULT = call_user_func($CHECKER, $fValue, $data);
                    }
                    elseif (is_array($CHECKER)) {
                        $countArgs = count($CHECKER);
                        switch ($countArgs) {
                            case 2:
                                [$class, $staticMethod] = $CHECKER;
                                $VALIDATION_RESULT      = call_user_func([$class, $staticMethod], $fValue, $data);

                                break;
                        }
                    }

                    // Validation Result process.
                    if (in_array($VALIDATION_RESULT, $errorIf, true)) {
                        Message::setDanger("Error in field: %s. %s", [$fName, $msg]);

                        throw new AppExceptionValidation('Validation Error.');
                    }
                }
            }
        }
    }

    #endregion Validate
    ##################################################
    #region Pagination
    /**
     * Summary of paginator
     * @param int $rowsTotal
     * @param int|'last'|'all' $pageCurrentNumber
     * @param int $pageSize
     * @param bool $versa
     * @return object
     */
    public static function paginator($rowsTotal, $pageCurrentNumber, $pageSize, $versa = false)
    {
        ##############################
        $pg = (object) [
            'limit'  => $pageSize,
            'offset' => null,
            'rows'   => $rowsTotal,
            'pages'  => null,
            'page'   => $pageCurrentNumber,
        ];

        ##############################
        #region Special Case All
        if ($pg->page === 'all') {
            $pg->limit  = $pg->rows;
            $pg->offset = 0;

            return $pg;
        }

        #endregion Special Case All
        ##############################
        #region Validation
        if (empty($pg->limit) || $pg->limit <= 0) {
            $pg->limit = $pg->rows;
        }

        if ($pg->page !== 'last') {
            if ($pg->rows <= $pg->limit) {
                $pg->page = 1;
            }

            if (empty($pg->page) || $pg->page <= 0) {
                $pg->page = 1;
            }
        }

        #region Validation
        ##############################
        #region Pages Total
        if ($pg->rows <= 0) {
            $pg->pages = 1;
        }
        else {
            $pg->pages = ceil($pg->rows / $pg->limit);
        }

        if ($pg->page > $pg->pages || $pg->page === 'last') {
            $pg->page = $pg->pages;
        }

        #endregion Pages Total
        ##############################
        #region Offset
        if (
            empty($pg->limit) || $pg->limit                    <= 0
                              || empty($pg->page) || $pg->page <= 0
        ) {
            $pg->offset = 0;
        }
        else {
            $pg->offset = $pg->limit * ($pg->page - 1);
        }

        ##############################
        #region Special Case Versa Pagination (when the last page has full page size, the first page has rest)
        if ($versa) {
            $rest = $pg->rows % $pg->limit;

            if ($rest < $pg->limit) {
                $diff       = $pg->limit                   - $rest;
                $pg->offset = $pg->limit * ($pg->page - 1) - $diff;
                //ToDo: limit vs pageSize!!!
                // if ($pg->offset < 0) {
                //     $pg->offset = 0;
                //     $pg->limit  = $rest;
                // }
                $pg->rest = $rest;
                $pg->diff = $diff;
            }
        }

        #endregion Special Case Versa Pagination (when the last page has full page size, the first page has rest)
        ##############################
        #endregion Offset
        ##############################
        return $pg;
    }

    #endregion Pagination
    ##################################################
    public static function XXX(): null
    {
        return null;
    }
    ##################################################
}
