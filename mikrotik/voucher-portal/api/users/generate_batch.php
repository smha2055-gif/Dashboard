<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../processing/generators/username_generator.php';
require_once __DIR__ . '/../../processing/generators/password_generator.php';
require_once __DIR__ . '/../../services/LoggerService.php';

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);
$endpoint = 'api/users/generate_batch.php';
LoggerService::logApiRequest($endpoint, $data ?? ['raw' => $raw]);

function respondGenerateBatch($payload, $httpStatus = 200)
{
    global $endpoint;
    http_response_code($httpStatus);
    LoggerService::logApiResponse($endpoint, $payload, $httpStatus);
    echo json_encode($payload);
    exit;
}

// debug مهم جداً
if ($data === null) {
    LoggerService::logSystem('Invalid JSON payload received by generate_batch endpoint.', ['raw' => $raw]);
    respondGenerateBatch([
        "status" => "error",
        "message" => "Invalid JSON",
        "raw" => $raw
    ], 400);
}

$count = (int)($data['count'] ?? 0);
$profile = $data['profile'] ?? 'default';
$prefix = $data['prefix'] ?? '';

$username_length = (int)($data['username_length'] ?? 6);
$username_type = $data['username_type'] ?? 'mixed';

$password_length = (int)($data['password_length'] ?? 8);
$password_type = $data['password_type'] ?? 'mixed';
$comment = trim((string)($data['comment'] ?? ''));

if ($count <= 0) {
    LoggerService::logSystem('Batch generation rejected because count is invalid.', ['count' => $count, 'profile' => $profile]);
    respondGenerateBatch([
        "status" => "error",
        "message" => "Invalid count"
    ], 422);
}

$users = [];

for ($i = 0; $i < $count; $i++) {

    $username = generateUsername($username_length, $username_type, $prefix);
    $password = generatePassword($password_length, $password_type);

    $users[] = [
        "username" => $username,
        "password" => $password,
        "profile"  => $profile,
        "comment"  => $comment,
        "status"   => "pending"
    ];
}

LoggerService::logSystem('Generated batch of voucher users.', [
    'count' => count($users),
    'profile' => $profile,
    'username_length' => $username_length,
    'password_length' => $password_length,
]);

respondGenerateBatch([
    "status" => "success",
    "total" => count($users),
    "data" => $users
]);
