<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../libraries/routeros_api.php';
require_once __DIR__ . '/../../services/LoggerService.php';

$endpoint = 'api/profiles/create_profile.php';
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
LoggerService::logApiRequest($endpoint, $input);

function respondProfileCreate($payload, $httpStatus = 200)
{
    global $endpoint;
    http_response_code($httpStatus);
    LoggerService::logApiResponse($endpoint, $payload, $httpStatus);
    echo json_encode($payload);
    exit;
}

function runRouterCommand($api, $command, $params)
{
    $raw = $api->comm($command, $params);

    if ($raw === false || !is_array($raw)) {
        return ['ok' => false, 'raw' => $raw, 'message' => 'RouterOS command returned no response.'];
    }

    $trapLines = array_values(array_filter($raw, static function ($line) {
        return is_string($line) && str_contains($line, '!trap');
    }));

    if ($trapLines !== []) {
        return ['ok' => false, 'raw' => $raw, 'message' => extractRouterMessage($raw)];
    }

    return ['ok' => true, 'raw' => $raw];
}

function extractRouterMessage($raw)
{
    $messages = [];
    foreach ($raw as $line) {
        if (!is_string($line)) {
            continue;
        }
        if (strpos($line, '=message=') === 0) {
            $messages[] = substr($line, 9);
        } elseif ($line !== '!trap' && $line !== '!done') {
            $messages[] = $line;
        }
    }

    return $messages ? implode(' | ', $messages) : 'RouterOS rejected the command.';
}

if (!isset($_SESSION['router_connected']) || $_SESSION['router_connected'] !== true) {
    respondProfileCreate(['status' => 'error', 'message' => 'Router not connected'], 401);
}

$name = trim((string)($input['name'] ?? ''));
$price = trim((string)($input['price'] ?? ''));
$validity = trim((string)($input['validity'] ?? ''));
if ($validity === '') {
    $validity = '30d';
}
$nameForUsers = trim((string)($input['name_for_users'] ?? $input['name-for-users'] ?? $input['user_name'] ?? $input['user-name'] ?? $input['comment'] ?? ''));
$startsWhen = trim((string)($input['starts_when'] ?? $input['starts-when'] ?? $input['start_when'] ?? $input['start-when'] ?? ''));
$overrideSharedUsers = trim((string)($input['override_shared_users'] ?? $input['override-shared-users'] ?? $input['shared_users'] ?? $input['shared-users'] ?? ''));

function normalizeSharedUsersValue(string $value): ?string
{
    $trimmed = trim($value);
    if ($trimmed === '' || strtolower($trimmed) === 'off') {
        return null;
    }

    if (strtolower($trimmed) === 'unlimited') {
        return 'unlimited';
    }

    return ctype_digit($trimmed) && (int)$trimmed > 0 ? (string)(int)$trimmed : null;
}

if ($name === '') {
    respondProfileCreate(['status' => 'error', 'message' => 'Profile name is required'], 422);
}

try {
    $api = new RouterosAPI();
    $api->debug = false;

    if (!$api->connect($_SESSION['router_ip'], $_SESSION['router_user'], $_SESSION['router_pass'] ?? '')) {
        throw new Exception('Failed to connect to RouterOS');
    }

    $profileParams = ['name' => $name];

    if ($price !== '' && $price !== '0' && $price !== '0.00') {
        $profileParams['price'] = $price;
    }

    if ($validity !== '') {
        $profileParams['validity'] = $validity;
    }

    $normalizedSharedUsers = normalizeSharedUsersValue($overrideSharedUsers);
    if ($normalizedSharedUsers !== null) {
        $profileParams['override-shared-users'] = $normalizedSharedUsers;
    }

    if ($startsWhen !== '') {
        $profileParams['starts-when'] = $startsWhen;
    }

    if ($nameForUsers !== '') {
        $profileParams['name-for-users'] = $nameForUsers;
    }

    $profileResult = runRouterCommand($api, '/user-manager/profile/add', $profileParams);
    $fallbackUsed = false;

    if (!$profileResult['ok']) {
        $fallbackParams = ['name' => $name];

        if ($validity !== '') {
            $fallbackParams['validity'] = $validity;
        }

        if ($startsWhen !== '') {
            $fallbackParams['starts-when'] = $startsWhen;
        }

        if ($nameForUsers !== '') {
            $fallbackParams['name-for-users'] = $nameForUsers;
        }

        $normalizedSharedUsers = normalizeSharedUsersValue($overrideSharedUsers);
        if ($normalizedSharedUsers !== null) {
            $fallbackParams['override-shared-users'] = $normalizedSharedUsers;
        }

        LoggerService::logSystem('Profile creation with optional fields was rejected. Retrying with required profile fields.', [
            'profile' => $name,
            'router_response' => $profileResult,
            'fallback_params' => $fallbackParams,
        ]);

        $profileResult = runRouterCommand($api, '/user-manager/profile/add', $fallbackParams);
        $fallbackUsed = true;
    }

    $api->disconnect();

    if (!$profileResult['ok']) {
        respondProfileCreate([
            'status' => 'error',
            'message' => 'RouterOS rejected the profile creation command: ' . ($profileResult['message'] ?? 'Unknown RouterOS error.'),
            'debug' => $profileResult,
        ], 422);
    }

    respondProfileCreate([
        'status' => 'success',
        'message' => $fallbackUsed
            ? 'Profile created successfully. RouterOS accepted the required profile fields after retrying.'
            : 'Profile created successfully. You can now link it to a limitation.',
        'data' => [
            'profile' => $profileResult,
            'profile_name' => $name,
            'price_saved_on_router' => !$fallbackUsed,
        ],
    ]);
} catch (Exception $e) {
    respondProfileCreate(['status' => 'error', 'message' => $e->getMessage()], 500);
}
