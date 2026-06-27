<?php

class LoggerService
{
    private static $file = __DIR__ . '/../storage/logs/api.log';
    private static $maxEntries = 1000;
    private static $secretKeys = [
        'pass',
        'password',
        'router_pass',
        'router_password',
        'secret',
        'token',
    ];

    public static function log($type, $message, $context = [])
    {
        self::ensureDirectory();

        $entry = [
            "time" => date("Y-m-d H:i:s"),
            "type" => $type,
            "message" => $message,
            "context" => self::redact($context),
        ];

        $result = file_put_contents(
            self::$file,
            json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND
        );

        if ($result === false) {
            error_log('Unable to write to application log: ' . self::$file);
        }

        self::trimLog();
    }

    public static function logApiRequest($endpoint, $payload = [], $method = null)
    {
        self::log('api_request', $endpoint, [
            'method' => $method ?: ($_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN'),
            'payload' => $payload,
        ]);
    }

    public static function logApiResponse($endpoint, $payload = [], $status = 200)
    {
        self::log('api_response', $endpoint, [
            'status' => $status,
            'payload' => $payload,
        ]);
    }

    public static function logSystem($message, $context = [])
    {
        self::log('system', $message, $context);
    }

    public static function getLogs($limit = 50)
    {
        if (!file_exists(self::$file)) {
            return [];
        }

        $lines = file(self::$file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $logs = array_values(array_filter(array_map(static function ($line) {
            $decoded = json_decode($line, true);
            return is_array($decoded) ? $decoded : null;
        }, $lines)));

        return array_slice(array_reverse($logs), 0, $limit);
    }

    private static function ensureDirectory()
    {
        $dir = dirname(self::$file);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
    }

    private static function trimLog()
    {
        if (!file_exists(self::$file)) {
            return;
        }

        $lines = file(self::$file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (count($lines) <= self::$maxEntries) {
            return;
        }

        $lines = array_slice($lines, -self::$maxEntries);
        file_put_contents(self::$file, implode(PHP_EOL, $lines) . PHP_EOL);
    }

    private static function redact($value)
    {
        if (is_array($value)) {
            $redacted = [];
            foreach ($value as $key => $item) {
                if (self::isSecretKey($key)) {
                    $redacted[$key] = '[redacted]';
                } else {
                    $redacted[$key] = self::redact($item);
                }
            }
            return $redacted;
        }

        if (is_string($value) && strlen($value) > 2000) {
            return substr($value, 0, 2000) . '... [truncated]';
        }

        return $value;
    }

    private static function isSecretKey($key)
    {
        $normalized = strtolower((string)$key);
        return in_array($normalized, self::$secretKeys, true);
    }
}
