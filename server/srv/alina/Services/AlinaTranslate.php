<?php

namespace alina\Services;

use alina\mvc\Model\CurrentUser;
use alina\mvc\Model\voc;
use alina\traits\Singleton;
use alina\Utils\Data;
use alina\Utils\Request;
use Throwable;

/**
 * ALINA translation reference
 *
 * The voc table stores one row per phrase. The "from" column holds the original
 * phrase or a stable key. Lookup order is requested language → English → original.
 * PHP registers unknown keys in voc for later translation. Keep variable data
 * out of the key so every value uses the same dictionary row.
 *
 * BACKEND — PHP
 *
 *     $label = ___('Save');
 *     $icon  = ___('i_edit');
 *     $text  = ___p('Already uploaded: %s.', [$uploaded]);
 *     $total = ___plural('COUNTER_COMMENTS', $count);
 *
 * Override the current language when needed.
 *
 *     $label = AlinaTranslate::obj()->t('Save', 'en');
 *     $total = AlinaTranslate::obj()->plural('COUNTER_COMMENTS', 22, 'ru');
 *
 * Message and MessageAdmin translate the template automatically. Pass literal
 * parameters separately. Raw diagnostics bypass both translation and vsprintf.
 *
 *     \alina\Message::setInfo('Already uploaded: %s.', [$uploaded]);
 *     \alina\MessageAdmin::setDanger($e->getMessage(), translate: false);
 *
 * FRONTEND — Vue 3 in ALINA_FE and ALINA_V/010.d
 *
 *     {{ $t('Save') }}
 *     {{ $t('i_edit') }}
 *     {{ $tp('Already uploaded: %s.', [uploaded]) }}
 *     {{ $t('COUNTER_COMMENTS', count) }}
 *
 * In Options API methods use this.$t(...) and this.$tp(...).
 * GET /AlinaConfigurator/dict supplies window.ALINA_DICT. When both the active
 * locale and English lack a phrase, Vue sends the original key in the "from"
 * field of POST /AlinaConfigurator/phrase. Repeated reports are suppressed
 * within the browser tab session. The endpoint registers the key for review.
 *
 * PLURAL FORMS — shared by PHP and Vue
 *
 * Use %s for ordinary parameters and {count} for plural forms separated by |.
 * Keep the count numeric in Vue. The language supplying the translation
 * determines which form is selected, including during English fallback.
 *
 *     from   COUNTER_COMMENTS
 *     en_US  no comments | one comment | {count} comments
 *     ru_RU  нет комментариев | {count} комментарий | {count} комментария | {count} комментариев
 *
 * ADMIN — run from the ALINA_BE repository root
 *
 * Each profile selects its databases through ALINA_BASES in
 * admin/bin/config/host/<profile>.sh. Append --dry-run to preview either action.
 *
 * Pull merges remote rows into local.zero.voc. It adds missing keys and fills
 * empty translations. Existing non-empty local values win independently for
 * each language. Pull never deletes local rows.
 *
 *     ./alina sss do/sql/voc.pull.sh --dry-run
 *     ./alina sss do/sql/voc.pull.sh
 *     ./alina bbb do/sql/voc.pull.sh
 *
 * Review and correct local.zero.voc before pushing. Push mirrors its contents
 * to every target, DELETES target-only keys and clears translations that are
 * empty locally. Matching keys retain their target IDs. An empty source is refused.
 *
 *     ./alina sss do/sql/voc.push.sh --dry-run
 *     ./alina sss do/sql/voc.push.sh
 *     ./alina bbb do/sql/voc.push.sh
 *
 * Local push skips zero itself and uses no SSH. Local pull is unsupported.
 *
 *     ./alina local do/sql/voc.push.sh --dry-run
 *     ./alina local do/sql/voc.push.sh
 */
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
