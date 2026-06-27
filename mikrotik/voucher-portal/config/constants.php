<?php

define('APP_NAME', 'MikroTik Voucher Portal');
define('APP_VERSION', '1.0.0');

$baseUrl = '/mikrotik/voucher-portal/';

if (!empty($_SERVER['DOCUMENT_ROOT'])) {
    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT']);
    $projectRoot = realpath(__DIR__ . '/..');

    if ($documentRoot && $projectRoot) {
        $normalizedRoot = str_replace('\\', '/', rtrim($documentRoot, DIRECTORY_SEPARATOR));
        $normalizedProject = str_replace('\\', '/', rtrim($projectRoot, DIRECTORY_SEPARATOR));

        if (stripos($normalizedProject, $normalizedRoot) === 0) {
            $relativeProject = trim(substr($normalizedProject, strlen($normalizedRoot)), '/');
            $baseUrl = '/' . ($relativeProject ? $relativeProject . '/' : '');
        }
    }
}

define('BASE_URL', $baseUrl);
