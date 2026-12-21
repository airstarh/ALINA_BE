<?php

use alina\mvc\Model\voc;
use Illuminate\Database\Capsule\Manager as DB;

// Load only the model layer. The web bootstrap also starts request and user handling.
require '/srv/alina/vendor/autoload.php';
spl_autoload_register(static function (string $class) {
    $file = '/srv/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

function AlinaCfg($key)
{
    if ($key === 'dbRetry') {
        return [];
    }
    $db = require '/srv/alina/cfg/db.php';
    $db['database'] = VOC_DATABASE;

    return $db;
}

function vocRows(bool $lock = false): array
{
    $query = (new voc())->q()->orderBy('id');
    if ($lock) {
        $query->lockForUpdate();
    }

    return $query->get(['id', 'from', 'en_US', 'ru_RU'])->all();
}

function indexVoc(array $rows): array
{
    $index = [];
    foreach ($rows as $row) {
        if (! is_string($row->from ?? null) || trim($row->from) === '' || isset($index[$row->from])) {
            throw new RuntimeException('Missing or duplicate voc.from');
        }
        foreach (['en_US', 'ru_RU'] as $field) {
            if (! property_exists($row, $field) || ($row->$field !== null && ! is_string($row->$field))) {
                throw new RuntimeException("Invalid voc.$field");
            }
        }
        $index[$row->from] = $row;
    }

    return $index;
}

// Pull fills local gaps. Push mirrors local translations while keeping destination IDs.
function vocChanges(array $source, array $destination, bool $pull): array
{
    $changes = [];
    foreach ($source as $row) {
        $target = $destination[$row->from] ?? null;
        if ($target === null) {
            $changes[] = [null, ['from' => $row->from, 'en_US' => $row->en_US, 'ru_RU' => $row->ru_RU]];
            continue;
        }

        $patch = [];
        foreach (['en_US', 'ru_RU'] as $field) {
            $value = $row->$field;
            if ($value === $target->$field || ($value === '' && $target->$field === null)) {
                continue;
            }
            if (! $pull || (trim((string) $value) !== '' && trim((string) $target->$field) === '')) {
                $patch[$field] = $value;
            }
        }
        if ($patch) {
            $changes[] = [$target, $patch];
        }
    }

    return $changes;
}

define('VOC_DATABASE', $argv[1]);
$direction = $argv[2];
if ($direction === 'read') {
    fwrite(STDOUT, json_encode(vocRows(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    exit;
}
if (! in_array($direction, ['pull', 'push'], true) || ! in_array($argv[3], ['preview', 'apply'], true)) {
    throw new InvalidArgumentException('Invalid voc sync operation');
}

$source = indexVoc(json_decode(stream_get_contents(STDIN), false, 512, JSON_THROW_ON_ERROR));
if ($direction === 'push' && ! $source) {
    throw new RuntimeException('Refusing to erase remote voc from an empty local dictionary');
}
$apply = $argv[3] === 'apply';
new voc(); // Initialize the configured connection before starting the transaction.
$result = DB::connection()->transaction(static function () use ($source, $direction, $apply) {
    $destination = indexVoc(vocRows($apply));
    $changes     = vocChanges($source, $destination, $direction === 'pull');
    $deletions   = $direction === 'push' ? array_diff_key($destination, $source) : [];
    foreach ($deletions as $row) {
        if (! $apply) {
            fwrite(STDOUT, 'DELETE ' . json_encode($row->from, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) . PHP_EOL);
        }
        elseif ((new voc())->deleteById($row->id) !== 1) {
            throw new RuntimeException('Unexpected voc deletion, rolling back');
        }
    }

    $inserts = 0;
    foreach ($changes as [$target, $data]) {
        if (! $apply) {
            $key = $target->from ?? $data['from'];
            fwrite(STDOUT, sprintf("%s %s %s\n",
                $target ? 'UPDATE' : 'INSERT',
                json_encode($key, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                implode(', ', array_keys($data))));
        }
        if ($target === null) {
            ++$inserts;
            if ($apply) {
                (new voc())->insert($data);
            }
        }
        elseif ($apply) {
            (new voc())->update($data, ['id' => $target->id]);
        }
    }

    if ($apply && ($changes || $deletions)) {
        $saved = indexVoc(vocRows());
        if ($direction === 'push' && (array_diff_key($saved, $source) || vocChanges($source, $saved, false))) {
            throw new RuntimeException('Remote voc does not match local dictionary, rolling back');
        }
        foreach ($changes as [$target, $data]) {
            $key = $target->from ?? $data['from'];
            $row = $saved[$key] ?? null;
            if (! $row || ($target && $row->id !== $target->id)) {
                throw new RuntimeException('Unexpected voc row, rolling back');
            }
            foreach ($data as $field => $value) {
                if ($row->$field !== $value && ! (trim((string) $value) === '' && $row->$field === null)) {
                    throw new RuntimeException("Unexpected voc.$field value, rolling back");
                }
            }
        }
    }

    return sprintf("Source %d, destination %d, insert %d, update %d, delete %d, unchanged %d\n",
        count($source), count($destination), $inserts, count($changes) - $inserts, count($deletions),
        count($destination) + $inserts - count($changes) - count($deletions));
});
fwrite(STDOUT, $result);
