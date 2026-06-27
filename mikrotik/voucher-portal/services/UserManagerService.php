<?php

require_once __DIR__ . '/../libraries/routeros_api.php';

class UserManagerService
{
    private $API;
    private $routerIp;
    private $routerUser;
    private $routerPass;
    private $maxCommandAttempts = 2;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['router_ip'])) {
            throw new Exception("No router session");
        }

        $this->routerIp = $_SESSION['router_ip'];
        $this->routerUser = $_SESSION['router_user'];
        $this->routerPass = $_SESSION['router_pass'] ?? '';

        $this->connect();
    }

    private function connect()
    {
        $this->API = new RouterosAPI();
        $this->API->debug = false;

        $ok = $this->API->connect(
            $this->routerIp,
            $this->routerUser,
            $this->routerPass
        );

        if (!$ok) {
            throw new Exception("Cannot connect to MikroTik API");
        }
    }

    private function reconnect()
    {
        $this->disconnect();
        $this->connect();
    }

    private function disconnect()
    {
        if (isset($this->API) && is_object($this->API)) {
            $this->API->disconnect();
        }
    }

    public function addUser($username, $password, $profile, $comment = '')
    {
        $username = trim((string)($username ?? ''));
        $password = trim((string)($password ?? ''));
        $profile = trim((string)($profile ?? ''));

        if ($username === '' || $password === '') {
            error_log('User add failed: username or password is empty.');
            return ['ok' => false, 'message' => 'Username or password is empty.'];
        }

        $profileName = $profile === '' ? 'default' : $profile;

        $response = $this->executeRouterCommand([
            '/user-manager/user/add',
            '/tool/user-manager/user/add',
        ], [
            'name' => $username,
            'password' => $password,
            'group' => 'default',
            'shared-users' => 1,
            'comment' => $comment,
            'disabled' => 'no'
        ]);

        if (!$response['ok']) {
            $message = $response['message'] ?? 'Router API command returned an error.';
            error_log('User add failed: ' . $message);
            return ['ok' => false, 'message' => $message];
        }

        $profileResponse = $this->executeRouterCommand([
            '/user-manager/user-profile/add',
            '/tool/user-manager/user-profile/add',
        ], [
            'user' => $username,
            'profile' => $profileName,
        ]);

        if (!$profileResponse['ok']) {
            $message = $profileResponse['message'] ?? 'User was created, but assigning the profile failed.';
            error_log('User profile assignment failed: ' . $message);
            return ['ok' => false, 'message' => $message];
        }

        return ['ok' => true, 'message' => 'User created successfully.'];
    }

    public function executeRouterCommand(array $commands, array $params = [])
    {
        $lastError = null;

        foreach ($commands as $command) {
            for ($attempt = 1; $attempt <= $this->maxCommandAttempts; $attempt++) {
                try {
                    $response = $this->API->comm($command, $params);
                } catch (Throwable $e) {
                    $response = false;
                    $lastError = 'Router API command failed for ' . $command . ': ' . $e->getMessage();
                }

                if ($response === false || !is_array($response)) {
                    $lastError = 'Router API command returned false for ' . $command . '.';

                    if ($attempt < $this->maxCommandAttempts && $this->canReconnect()) {
                        $this->reconnect();
                        continue;
                    }

                    break;
                }

                if ($this->hasTrap($response)) {
                    $lastError = 'Router rejected the command ' . $command . ': ' . $this->extractRouterMessage($response);
                    break;
                }

                return ['ok' => true, 'command' => $command, 'raw' => $response];
            }
        }

        return ['ok' => false, 'message' => $lastError ?? 'Router command failed.'];
    }

    public function addBatch($users = [])
    {
        $results = [];

        try {
            foreach ($users as $u) {
                $username = trim((string)($u['username'] ?? ''));
                $password = trim((string)($u['password'] ?? ''));
                $profile = trim((string)($u['profile'] ?? 'default'));
                $comment = trim((string)($u['comment'] ?? ''));

                try {
                    $result = $this->addUser($username, $password, $profile, $comment);
                    $ok = $result['ok'] ?? false;
                    $message = $ok ? 'User created' : ($result['message'] ?? 'User creation failed');
                } catch (Throwable $e) {
                    $ok = false;
                    $message = $e->getMessage();
                    error_log('Batch user add failed for ' . $username . ': ' . $message);
                }

                $results[] = [
                    'username' => $username,
                    'password' => $password,
                    'profile' => $profile,
                    'status' => $ok ? 'success' : 'failed',
                    'message' => $message
                ];
            }

            return $results;
        } finally {
            $this->disconnect();
        }
    }

    private function canReconnect()
    {
        return $this->routerIp !== null && $this->routerUser !== null;
    }

    private function hasTrap(array $response)
    {
        foreach ($response as $line) {
            if (is_string($line) && str_contains($line, '!trap')) {
                return true;
            }
        }

        return false;
    }

    private function extractRouterMessage(array $response)
    {
        $details = [];

        foreach ($response as $line) {
            if (!is_string($line) || $line === '' || $line === '!done') {
                continue;
            }

            if (str_starts_with($line, '=message=')) {
                $details[] = substr($line, 9);
                continue;
            }

            $details[] = $line;
        }

        return $details ? implode(' | ', $details) : 'RouterOS rejected the command.';
    }
}
