<?php

header("Content-Type: application/json");

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../processing/exporters/txt_exporter.php';

if (!isRouterConnected()) {
    echo json_encode([
        "status" => "error",
        "message" => "Router not connected"
    ]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$users = is_array($data['users'] ?? null) ? $data['users'] : [];
$comment = $data['comment'] ?? null;
$format = strtolower((string)($data['format'] ?? 'txt'));
$html = (string)($data['html'] ?? '');

if (!is_array($users) || empty($users)) {
    echo json_encode([
        "status" => "error",
        "message" => "No users provided"
    ]);
    exit;
}

if ($format === 'html') {
    $safeComment = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string)($comment ?: 'voucher-export'));
    $filename = $safeComment . '.html';
    $filePath = sys_get_temp_dir() . '/' . $filename;
    $document = '<!doctype html>' . PHP_EOL .
        '<html lang="en">' . PHP_EOL .
        '<head>' . PHP_EOL .
        '  <meta charset="utf-8" />' . PHP_EOL .
        '  <title>' . htmlspecialchars($safeComment) . '</title>' . PHP_EOL .
        '</head>' . PHP_EOL .
        '<body>' . PHP_EOL .
        $html . PHP_EOL .
        '</body>' . PHP_EOL .
        '</html>';

    if (file_put_contents($filePath, $document) === false) {
        echo json_encode(["status" => "error", "message" => "HTML export failed"]);
        exit;
    }

    echo json_encode([
        "status" => "success",
        "file" => basename($filePath),
        "download_url" => BASE_URL . "download.php?file=" . urlencode(basename($filePath))
    ]);
    exit;
}

$filename = $comment ? $comment . ".txt" : null;

$filePath = exportUsersToTxt($users, $filename);

if (!$filePath) {
    echo json_encode([
        "status" => "error",
        "message" => "Export failed"
    ]);
    exit;
}

echo json_encode([
    "status" => "success",
    "file" => basename($filePath),
    "download_url" => "download.php?file=" . basename($filePath)
]);