<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../libraries/routeros_api.php';
require_once __DIR__ . '/../../processing/parsers/profile_parser.php';

$input = json_decode(file_get_contents('php://input'), true) ?: $_GET;

function respondSearchUsers($payload, $httpStatus = 200)
{
    http_response_code($httpStatus);
    echo json_encode($payload);
    exit;
}

function parseNumber($value): float
{
    if (!is_numeric($value)) {
        $clean = preg_replace('/[^0-9.\-]/', '', (string)$value);
        return is_numeric($clean) ? (float)$clean : 0.0;
    }

    return (float)$value;
}

function parseUptimeToSeconds($value): int
{
    $text = strtolower((string)$value);
    $total = 0;

    if (preg_match_all('/(\d+)\s*([smhdw])/i', $text, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            $amount = (int)$match[1];
            $unit = strtolower($match[2]);

            $multipliers = [
                's' => 1,
                'm' => 60,
                'h' => 3600,
                'd' => 86400,
                'w' => 604800,
            ];

            $total += $amount * ($multipliers[$unit] ?? 1);
        }
    }

    return $total;
}

function isDisabled(array $user): bool
{
    $value = strtolower((string)($user['disabled'] ?? $user['enabled'] ?? ''));
    return $value === 'yes' || $value === 'true' || $value === '1' || $value === 'disabled';
}

function isActive(array $user): bool
{
    return !isDisabled($user);
}

function isNew(array $user): bool
{
    $last = strtolower(trim((string)($user['last-logged-in'] ?? $user['last_logged_in'] ?? $user['last-login'] ?? '')));
    return $last === '' || $last === 'never' || $last === 'none' || $last === '0s';
}

function hasReachedTransferLimit(array $user): bool
{
    $limit = parseNumber($user['limit-bytes-total'] ?? $user['limit_bytes_total'] ?? $user['bytes-total'] ?? $user['bytes_total'] ?? 0);
    if ($limit <= 0) {
        return false;
    }

    $used = parseNumber($user['bytes-in'] ?? 0) + parseNumber($user['bytes-out'] ?? 0);

    return $used >= $limit;
}

function hasReachedMaxUptime(array $user): bool
{
    $limit = parseNumber($user['limit-uptime'] ?? $user['limit_uptime'] ?? $user['uptime-limit'] ?? $user['uptime_limit'] ?? 0);
    if ($limit <= 0) {
        return false;
    }

    $uptime = parseUptimeToSeconds($user['uptime'] ?? '0');
    return $uptime >= $limit;
}

function isExpired(array $user): bool
{
    $expires = trim((string)($user['expires'] ?? $user['expiration'] ?? ''));
    if ($expires === '' || strtolower($expires) === 'never') {
        return false;
    }

    $timestamp = strtotime($expires);
    return $timestamp !== false && $timestamp <= time();
}

if (!isRouterConnected()) {
    respondSearchUsers(['status' => 'error', 'message' => 'Router not connected'], 401);
}

$comment = trim((string)($input['comment'] ?? ''));
$selectedCriteria = is_array($input['criteria'] ?? null) ? array_filter($input['criteria'], static fn($value) => (bool)$value) : [];
$batchSize = max(1, (int)($input['batch_size'] ?? 1000));
$cursor = max(0, (int)($input['cursor'] ?? 0));
$delayMs = max(0, (int)($input['delay_ms'] ?? 0));

$api = new RouterosAPI();
$api->debug = false;

if (!$api->connect($_SESSION['router_ip'], $_SESSION['router_user'], $_SESSION['router_pass'] ?? '')) {
    respondSearchUsers(['status' => 'error', 'message' => 'Unable to connect to MikroTik.'], 503);
}

$raw = [];

if ($comment !== '') {
    $queryResults = [];

    $nameResult = $api->comm('/tool/user-manager/user/print', ['?name' => $comment]);
    if (is_array($nameResult)) {
        $queryResults[] = parseNamedRows($nameResult);
    }

    $commentResult = $api->comm('/tool/user-manager/user/print', ['?comment' => $comment]);
    if (is_array($commentResult)) {
        $queryResults[] = parseNamedRows($commentResult);
    }

    $users = [];
    $seen = [];
    foreach ($queryResults as $chunk) {
        foreach ($chunk as $user) {
            $signature = json_encode($user);
            if (!isset($seen[$signature])) {
                $users[] = $user;
                $seen[$signature] = true;
            }
        }
    }

    if ($users === []) {
        $fallback = $api->comm('/tool/user-manager/user/print');
        if ($fallback === false || !is_array($fallback)) {
            $fallback = $api->comm('/user-manager/user/print');
        }
        if (is_array($fallback)) {
            $users = parseNamedRows($fallback);
        }
    }
} else {
    $raw = $api->comm('/tool/user-manager/user/print');
    if ($raw === false || !is_array($raw)) {
        $raw = $api->comm('/user-manager/user/print');
    }

    if (!is_array($raw)) {
        respondSearchUsers(['status' => 'error', 'message' => 'Unable to read users from MikroTik.'], 500);
    }

    $users = parseNamedRows($raw);
}

$api->disconnect();

if (!is_array($users)) {
    respondSearchUsers(['status' => 'error', 'message' => 'Unable to read users from MikroTik.'], 500);
}

$filtered = array_values(array_filter($users, static function (array $user) use ($comment, $selectedCriteria) {
    $name = strtolower((string)($user['name'] ?? ''));
    $commentField = strtolower((string)($user['comment'] ?? ''));

    if ($comment !== '' && stripos($name, $comment) === false && stripos($commentField, $comment) === false) {
        return false;
    }

    if ($selectedCriteria === []) {
        return true;
    }

    $matches = [];
    $matches['expired'] = isExpired($user);
    $matches['transfer_limit'] = hasReachedTransferLimit($user);
    $matches['max_uptime'] = hasReachedMaxUptime($user);
    $matches['active'] = isActive($user);
    $matches['new'] = isNew($user);
    $matches['disabled'] = isDisabled($user);

    foreach ($selectedCriteria as $criterion) {
        if (($matches[$criterion] ?? false) === true) {
            return true;
        }
    }

    return false;
}));

foreach ($filtered as &$user) {
    $user['status_flags'] = [
        'expired' => isExpired($user),
        'transfer_limit' => hasReachedTransferLimit($user),
        'max_uptime' => hasReachedMaxUptime($user),
        'active' => isActive($user),
        'new' => isNew($user),
        'disabled' => isDisabled($user),
    ];
}

if ($delayMs > 0) {
    usleep($delayMs * 1000);
}

$chunk = array_slice($filtered, $cursor, $batchSize);
$nextCursor = $cursor + count($chunk);

respondSearchUsers([
    'status' => 'success',
    'total' => count($filtered),
    'data' => $chunk,
    'cursor' => $cursor,
    'next_cursor' => $nextCursor,
    'has_more' => $nextCursor < count($filtered),
    'batch_size' => $batchSize,
]);
