<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../services/ProfileService.php';
require_once __DIR__ . '/../../services/LoggerService.php';

$endpoint = 'api/profiles/get_profile_limitation.php';
LoggerService::logApiRequest($endpoint, $_GET);

function respondGetProfileLimitation($payload, $httpStatus = 200)
{
    global $endpoint;
    http_response_code($httpStatus);
    LoggerService::logApiResponse($endpoint, $payload, $httpStatus);
    echo json_encode($payload);
    exit;
}

if (!isset($_SESSION['router_connected']) || $_SESSION['router_connected'] !== true) {
    respondGetProfileLimitation(['status' => 'error', 'message' => 'Router not connected'], 401);
}

$profileName = $_GET['name'] ?? '';

if ($profileName === '') {
    respondGetProfileLimitation(['status' => 'error', 'message' => 'Profile name is required'], 422);
}

try {
    $service = new ProfileService();
    $data = $service->getProfileLimitation($profileName);

    respondGetProfileLimitation(['status' => 'success', 'data' => $data]);
} catch (Exception $e) {
    respondGetProfileLimitation(['status' => 'error', 'message' => $e->getMessage()], 500);
}
