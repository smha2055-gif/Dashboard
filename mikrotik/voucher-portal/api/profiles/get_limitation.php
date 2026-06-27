<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../services/ProfileService.php';
require_once __DIR__ . '/../../services/LoggerService.php';

$endpoint = 'api/profiles/get_limitation.php';
LoggerService::logApiRequest($endpoint, $_GET);

function respondGetLimitation($payload, $httpStatus = 200)
{
    global $endpoint;
    http_response_code($httpStatus);
    LoggerService::logApiResponse($endpoint, $payload, $httpStatus);
    echo json_encode($payload);
    exit;
}

if (!isset($_SESSION['router_connected']) || $_SESSION['router_connected'] !== true) {
    respondGetLimitation(['status' => 'error', 'message' => 'Router not connected'], 401);
}

try {
    $service = new ProfileService();
    $data = $service->getLimitations();

    respondGetLimitation(['status' => 'success', 'data' => $data]);
} catch (Exception $e) {
    respondGetLimitation(['status' => 'error', 'message' => $e->getMessage()], 500);
}
