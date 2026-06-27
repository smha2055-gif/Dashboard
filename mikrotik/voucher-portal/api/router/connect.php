<?php
header('Content-Type: application/json');
require_once '../../services/RouterService.php';
require_once '../../services/LoggerService.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$data = json_decode(file_get_contents('php://input'), true);
$endpoint = 'api/router/connect.php';
LoggerService::logApiRequest($endpoint, $data ?? []);

function respondRouterConnect($payload, $httpStatus = 200)
{
    global $endpoint;
    http_response_code($httpStatus);
    LoggerService::logApiResponse($endpoint, $payload, $httpStatus);
    echo json_encode($payload);
    exit;
}

$ip = $data['router_ip'] ?? '';
$user = $data['router_user'] ?? '';
$pass = $data['router_pass'] ?? '';

if (empty($ip) || empty($user)) {
    respondRouterConnect(['status' => 'error', 'message' => 'Router IP and username are required.'], 422);
}

$router = new RouterService();
if ($router->connect($ip, $user, $pass)) {
    $_SESSION['router_connected'] = true;
    $_SESSION['router_ip'] = $ip;
    $_SESSION['router_user'] = $user;
    $_SESSION['router_pass'] = $pass;

    respondRouterConnect(['status' => 'success']);
} else {
    respondRouterConnect(['status' => 'error', 'message' => 'Connection failed. Verify the router details and try again.'], 422);
}
