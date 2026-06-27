<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../libraries/routeros_api.php';
require_once __DIR__ . '/../../services/LoggerService.php';

$endpoint = 'api/profiles/link_profile_limitation.php';
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
LoggerService::logApiRequest($endpoint, $input);

function respondLinkProfileLimitation($payload, $httpStatus = 200)
{
    global $endpoint;
    http_response_code($httpStatus);
    LoggerService::logApiResponse($endpoint, $payload, $httpStatus);
    echo json_encode($payload);
    exit;
}

if (!isset($_SESSION['router_connected']) || $_SESSION['router_connected'] !== true) {
    respondLinkProfileLimitation(['status' => 'error', 'message' => 'Router not connected'], 401);
}

$profile = trim($input['profile'] ?? '');
$limitation = trim($input['limitation'] ?? '');

if ($profile === '' || $limitation === '') {
    respondLinkProfileLimitation(['status' => 'error', 'message' => 'Profile name and limitation are required'], 422);
}

try {
    $api = new RouterosAPI();
    $api->debug = false;

    if (!$api->connect($_SESSION['router_ip'], $_SESSION['router_user'], $_SESSION['router_pass'] ?? '')) {
        throw new Exception('Failed to connect to RouterOS');
    }

    $raw = $api->comm('/user-manager/profile-limitation/add', [
        'profile' => $profile,
        'limitation' => $limitation,
    ]);

    $api->disconnect();

    if (!is_array($raw) || in_array('!trap', $raw, true)) {
        respondLinkProfileLimitation(['status' => 'error', 'message' => 'RouterOS rejected the profile-limitation link command', 'debug' => $raw], 422);
    }

    respondLinkProfileLimitation(['status' => 'success', 'message' => 'Limitation linked successfully', 'data' => $raw]);
} catch (Exception $e) {
    respondLinkProfileLimitation(['status' => 'error', 'message' => $e->getMessage()], 500);
}
