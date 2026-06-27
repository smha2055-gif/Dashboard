<?php

header("Content-Type: application/json");

require_once __DIR__ . '/../../services/LoggerService.php';

$logs = LoggerService::getLogs(100);

echo json_encode([
    "status" => "success",
    "data" => $logs
]);