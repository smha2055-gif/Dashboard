<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../services/UserManagerService.php';
require_once __DIR__ . '/../../services/LoggerService.php';

$raw = file_get_contents("php://input");
$endpoint = 'api/users/add_batch_users.php';

if (!$raw) {
    $payload = [
        "status" => "error",
        "message" => "Empty body"
    ];
    LoggerService::logApiRequest($endpoint, ['raw' => '']);
    LoggerService::logApiResponse($endpoint, $payload, 400);
    http_response_code(400);
    echo json_encode($payload);
    exit;
}

$data = json_decode($raw, true);
LoggerService::logApiRequest($endpoint, $data ?? ['raw' => $raw]);

function respondAddBatchUsers($payload, $httpStatus = 200)
{
    global $endpoint;
    http_response_code($httpStatus);
    LoggerService::logApiResponse($endpoint, $payload, $httpStatus);
    echo json_encode($payload);
    exit;
}

if (json_last_error() !== JSON_ERROR_NONE) {
    respondAddBatchUsers([
        "status" => "error",
        "message" => "Invalid JSON"
    ], 400);
}

if (!isset($data['users']) || !is_array($data['users'])) {
    LoggerService::logSystem('Batch save rejected because the users array was missing.', ['payload' => $data]);
    respondAddBatchUsers([
        "status" => "error",
        "message" => "Users array missing"
    ], 422);
}

try {

    if (!isRouterConnected()) {
        respondAddBatchUsers([
            "status" => "error",
            "message" => "Router not connected"
        ], 401);
    }

    $service = new UserManagerService();
    $results = $service->addBatch($data['users']);

    $failed = count(array_filter($results, static fn($item) => ($item['status'] ?? '') !== 'success'));

    respondAddBatchUsers([
        "status" => $failed === 0 ? "success" : "partial",
        "data" => $results,
        "summary" => [
            "total" => count($results),
            "success" => count($results) - $failed,
            "failed" => $failed
        ]
    ]);

} catch (Throwable $e) {

    LoggerService::logSystem('Batch save failed with an exception.', [
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
    ]);

    respondAddBatchUsers([
        "status" => "error",
        "message" => $e->getMessage()
    ], 500);
}
