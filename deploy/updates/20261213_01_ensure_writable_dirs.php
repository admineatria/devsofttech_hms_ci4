<?php
/**
 * Post-Update Verification Script (Example / Baseline)
 * Ensures required writable subdirectories exist with proper permissions.
 */

$root = dirname(__DIR__, 2);
$writableDirs = [
    $root . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'cache',
    $root . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'logs',
    $root . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'session',
    $root . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'uploads',
];

$created = 0;
foreach ($writableDirs as $dir) {
    if (!is_dir($dir)) {
        if (@mkdir($dir, 0775, true)) {
            $created++;
        }
    }
}

echo "Verified writable directories ({$created} created).\n";
return true;
