<?php
require_once __DIR__ . '/../libraries/routeros_api.php';

class RouterService
{
    private $api;

    public function __construct()
    {
        $this->api = new RouterosAPI();
    }

    public function connect($ip, $user, $pass): bool
    {
        try {
            return $this->api->connect($ip, $user, $pass);
        } catch (Exception $e) {
            return false;
        }
    }

    public function disconnect(): void
    {
        $this->api->disconnect();
    }

    public function checkConnection(): bool
    {
        if (!isset($_SESSION['router_ip']) || !isset($_SESSION['router_user'])) {
            return false;
        }

        return $this->connect(
            $_SESSION['router_ip'],
            $_SESSION['router_user'],
            $_SESSION['router_pass'] ?? ''
        );
    }
}
