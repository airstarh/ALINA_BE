<?php

namespace alina\Services;

use alina\mvc\Model\CurrentUser;
use alina\mvc\Model\voc;
use alina\traits\Singleton;
use alina\Utils\Data;
use alina\Utils\Request;
use Throwable;

class AlinaTranslate
{
    use Singleton;

    private string $LANGUAGE = 'ru_RU';
    private $dict;
    private array $vocLocales = [
        'en' => 'en_US',
        'ru' => 'ru_RU',
    ];

    private function __construct()
    {
        $this->LANGUAGE = $this->discoverLanguage();
        $this->dict     = (new voc())->q()->get()->keyBy('from');
    }

    public function t(?string $str, ?string $language = null)
    {
        if (empty($str)) {
            return '';
        }

        if (\mb_strlen($str) > 444) {
            return $str;
        }

        $language = $language ?? $this->LANGUAGE;

        if (isset($this->dict[$str])) {
            $row = $this->dict[$str];
            foreach ([$this->vocLocales[$language] ?? $language, 'en_US'] as $column) {
                $value = $row->{$column} ?? null;
                if (is_string($value) && trim($value) !== '') {
                    return $value;
                }
            }

            return $str;
        }

        try {
            (new voc())->upsertByUniqueFields([
                'from' => $str,
            ], [['from']]);
            $this->dict[$str] = (object) ['from' => $str];
        }
        catch (Throwable $s) {
            return $str;
        }

        return $str;
    }

    private function discoverLanguage()
    {
        $default = $this->LANGUAGE;
        $tmp     = Data::getFirstNonEmpty(
            [
            CurrentUser::obj()->language(),
            Request::obj()->R->LANGUAGE ?? null, // GET POST COOKIE
            Request::obj()->tryHeader('LANGUAGE'),
            //ToDo: Translations from browser locale are not robust.
            // substr(Request::obj()->SERVER->HTTP_ACCEPT_LANGUAGE ?? '', 0, 2),
            $default,
        ]
        );

        if (strlen((string)($tmp ?? '')) === 2) {
            $tmp = $this->vocLocales[$tmp] ?? $this->LANGUAGE;
        }

        return $tmp;
    }

    public function getFrontendDict(): object
    {
        $messages = [];
        foreach ($this->vocLocales as $locale => $column) {
            $phrases = [];
            foreach ($this->dict as $row) {
                $value = $row->{$column} ?? null;
                if (is_string($value) && trim($value) !== '') {
                    $phrases[$row->from] = $value;
                }
            }
            $messages[$locale] = (object) $phrases;
        }

        return (object) $messages;
    }

    public function getDict()
    {
        return $this->dict;
    }
}
