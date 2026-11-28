<?php

// Global constraint: English copy lives in lang/en.json. Every literal passed
// to __() / trans_choice() and every label read from config must have an entry.

function translationKeysInSource(): array
{
    $files = array_merge(
        iterator_to_array(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('app'), FilesystemIterator::SKIP_DOTS))),
        iterator_to_array(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('resources/views'), FilesystemIterator::SKIP_DOTS))),
    );

    $keys = [];
    foreach ($files as $file) {
        $path = (string) $file;
        if (! str_ends_with($path, '.php')) {
            continue;
        }
        preg_match_all('/(?:__|trans_choice)\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/', file_get_contents($path), $m);
        foreach ($m[1] as $i => $single) {
            $key = $single !== '' ? stripslashes($single) : stripslashes($m[2][$i]);
            if ($key !== '' && ! preg_match('/^[a-z_]+\.[a-z_]+$/', $key)) { // skip group keys like auth.failed
                $keys[] = $key;
            }
        }
    }

    $fromConfig = array_merge(
        array_column(config('navigation'), 'label'),
        array_column(config('platform_navigation'), 'label'),
        array_values(config('kada_permissions.labels')),
        array_values(config('kada_permissions.descriptions')),
        array_column(config('business_types'), 'label'),
        array_column(config('palettes'), 'label'),
    );

    return array_values(array_unique(array_merge($keys, $fromConfig)));
}

it('has an English entry for every user-facing string', function () {
    $path = base_path('lang/en.json');
    expect(file_exists($path))->toBeTrue('lang/en.json is missing');

    $missing = array_values(array_diff(translationKeysInSource(), array_keys(json_decode(file_get_contents($path), true))));
    expect($missing)->toBe([]);
});
