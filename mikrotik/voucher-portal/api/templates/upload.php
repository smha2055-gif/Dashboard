<?php

header("Content-Type: application/json");

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../processing/templates/txt_reader.php';

if (!isRouterConnected()) {
    echo json_encode([
        "status" => "error",
        "message" => "Router not connected"
    ]);
    exit;
}

if (!isset($_FILES['file'])) {
    echo json_encode([
        "status" => "error",
        "message" => "No file uploaded"
    ]);
    exit;
}

$fileInfo = $_FILES['file'];

if ($fileInfo['error'] !== UPLOAD_ERR_OK) {
    echo json_encode([
        "status" => "error",
        "message" => "File upload failed with error code " . $fileInfo['error']
    ]);
    exit;
}

if (!is_uploaded_file($fileInfo['tmp_name'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Uploaded file is invalid"
    ]);
    exit;
}

$extension = strtolower(pathinfo($fileInfo['name'], PATHINFO_EXTENSION));
if ($extension !== 'txt') {
    echo json_encode([
        "status" => "error",
        "message" => "Only .txt template files are supported"
    ]);
    exit;
}

$tmpPath = $fileInfo['tmp_name'];

$users = readUsersFromTxt($tmpPath);

echo json_encode([
    "status" => "success",
    "data" => $users
]);