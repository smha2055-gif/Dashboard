<?php
header("Content-Type: application/json");

error_reporting(0);
ini_set('display_errors', 0);

session_start();

require_once __DIR__ . '/../../libraries/routeros_api.php';

try {
    $data = json_decode(file_get_contents("php://input"), true);

    $ip = $data['ip'] ?? '';
    $user = $data['user'] ?? '';
    $pass = $data['pass'] ?? '';

    if (empty($ip) || empty($user)) {
        echo json_encode([
            "status" => "error",
            "message" => "Router IP and username are required."
        ]);
        exit;
    }

    $API = new RouterosAPI();
    $API->debug = false;

    if ($API->connect($ip, $user, $pass)) {
        $_SESSION['router_connected'] = true;
        $_SESSION['router_ip'] = $ip;
        $_SESSION['router_user'] = $user;
        $_SESSION['router_pass'] = $pass;

        echo json_encode([
            "status" => "success",
            "message" => "Connected successfully."
        ]);
        exit;
    }

    echo json_encode([
        "status" => "error",
        "message" => "Router connection failed."
    ]);
    exit;
} catch (Throwable $e) {
    echo json_encode([
        "status" => "error",
        "message" => "Server error."
    ]);
    exit;
}
