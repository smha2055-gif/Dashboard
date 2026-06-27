<?php

header('Content-Type: application/json');

$templatesDir = __DIR__ . '/../../assets/templates';
$templates = [];

if (is_dir($templatesDir)) {
    $files = scandir($templatesDir);

    foreach ($files as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }

        $path = $templatesDir . '/' . $file;
        if (!is_file($path)) {
            continue;
        }

        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!in_array($ext, ['html', 'htm'], true)) {
            continue;
        }

        $templates[] = [
            'name' => $file,
            'path' => 'assets/templates/' . $file,
            'size' => filesize($path),
            'updated_at' => date('c', filemtime($path)),
        ];
    }
}

usort($templates, static fn($a, $b) => strcmp($a['name'], $b['name']));

echo json_encode([
    'status' => 'success',
    'data' => $templates,
]);
