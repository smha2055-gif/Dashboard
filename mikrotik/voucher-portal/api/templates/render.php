<?php

header("Content-Type: application/json");

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../processing/templates/template_engine.php';

if (!isRouterConnected()) {
    echo json_encode([
        "status" => "error",
        "message" => "Router not connected"
    ]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true) ?: [];
$template = basename($data['template'] ?? '');
$users = is_array($data['users'] ?? null) ? $data['users'] : [];

$allowedTemplates = ['basic.html', 'modern.html'];
if ($template === '' || !in_array($template, $allowedTemplates, true)) {
    echo json_encode([
        "status" => "error",
        "message" => "Template not found or not allowed"
    ]);
    exit;
}

$baseDir = realpath(__DIR__ . '/../../assets/templates');
$templatePath = realpath(__DIR__ . '/../../assets/templates/' . $template);

if (!$baseDir || !$templatePath || strpos($templatePath, $baseDir) !== 0 || !is_file($templatePath)) {
    echo json_encode([
        "status" => "error",
        "message" => "Template path invalid"
    ]);
    exit;
}

if (!is_array($users)) {
    echo json_encode([
        "status" => "error",
        "message" => "Template render data is invalid"
    ]);
    exit;
}

$html = file_get_contents($templatePath);

$output = renderTemplate($html, $users);

echo json_encode([
    "status" => "success",
    "html" => $output
]);