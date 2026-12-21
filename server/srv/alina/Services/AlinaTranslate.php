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
        return $this->resolve($str, $language)[0];
    }

    public function plural(string $str, int $count, ?string $language = null): string
    {
        [$text, $locale] = $this->resolve($str, $language);
        if ($locale === null) {
            return $text;
        }

        $forms = array_map('trim', explode('|', $text));
        $size  = count($forms);
        $n     = abs($count);
        $index = match (true) {
            $size === 1 => 0,
            $size === 2 => $n === 1 ? 0 : 1,
            $locale === 'ru_RU' => $this->russianPluralIndex($n, $size),
            default => min($n, 2),
        };

        return str_replace('{count}', (string) $count, $forms[$index]);
    }

    private function russianPluralIndex(int $n, int $size): int
    {
        $offset = $size === 4 ? 1 : 0;
        if ($n === 0 && $offset) {
            return 0;
        }

        $last = $n % 10;
        return $offset + match (true) {
            $n % 100 >= 11 && $n % 100 <= 14 => 2,
            $last === 1 => 0,
            $last >= 2 && $last <= 4 => 1,
            default => 2,
        };
    }

    private function resolve(?string $str, ?string $language): array
    {
        if (empty($str)) {
            return ['', null];
        }

        if (\mb_strlen($str) > 444) {
            return [$str, null];
        }

        $language = $language ?? $this->LANGUAGE;

        if (isset($this->dict[$str])) {
            $row = $this->dict[$str];
            foreach ([$this->vocLocales[$language] ?? $language, 'en_US'] as $column) {
                $value = $row->{$column} ?? null;
                if (is_string($value) && trim($value) !== '') {
                    return [$value, $column];
                }
            }

            return [$str, null];
        }

        try {
            (new voc())->upsertByUniqueFields([
                'from' => $str,
            ], [['from']]);
            $this->dict[$str] = (object) ['from' => $str];
        }
        catch (Throwable $s) {
            return [$str, null];
        }

        return [$str, null];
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
