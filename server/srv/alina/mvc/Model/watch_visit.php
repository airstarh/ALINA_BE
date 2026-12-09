<?php

namespace alina\mvc\Model;

use alina\Utils\Data;
use alina\Utils\Request;

class watch_visit extends _BaseAlinaModel
{
    public $table = 'watch_visit';

    public function fields()
    {
        #####
        $Request     = Request::obj();
        $requestData = Data::sanitizeForStorage((object) [
            'GET'     => $Request->GET,
            'POST'    => $Request->POST,
            'FILES'   => $Request->FILES,
            'REFERAL' => $Request->REFERAL,
        ]);

        #####
        return [
            'id' => [],
            'ip' => [
                'default' => $Request->IP,
            ],
            'browser_enc' => [
                'default' => $Request->BROWSER_enc,
            ],
            'query_string' => [
                'default' => $Request->URL_PATH,
                'filters' => [static function ($v) {
                    return mb_substr($v, 0, 444, 'UTF-8');
                }],
            ],
            'user_id' => [
                'default' => CurrentUser::obj()->id(),
            ],
            'visited_at' => [
                'default' => ALINA_TIME,
            ],
            'method' => [
                'default' => $Request->METHOD,
            ],
            'data' => [
                'default' => Data::hlpGetBeautifulJsonString($requestData),
            ],
            'controller' => [

            ],
            'action' => [

            ],

            'suspicious' => [
                'default' => 0,
            ],
            'ajax' => [
                'default' => $Request->AJAX,
            ],
            'answer'         => [],
            'error_class'    => [],
            'error_severity' => [],
            'error_code'     => [],
            'error_text'     => [],
            'error_file'     => [],
            'error_line'     => [],
            'error_trace'    => [],
            'referal'        => [
                'default' => $Request->REFERAL,
            ],
            'ban_point' => [],
        ];
    }
}
