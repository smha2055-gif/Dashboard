<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isRouterConnected(): bool
{
    return isset($_SESSION['router_connected']) && $_SESSION['router_connected'] === true;
}

function getRouterIP(): string
{
    return $_SESSION['router_ip'] ?? '';
}

function getRouterUser(): string
{
    return $_SESSION['router_user'] ?? '';
}

function getRouterPass(): string
{
    return $_SESSION['router_pass'] ?? '';
}

function setRouterSession(
    string $ip,
    string $user,
    string $pass
): void {

    $_SESSION['router_ip'] = $ip;
    $_SESSION['router_user'] = $user;
    $_SESSION['router_pass'] = $pass;
    $_SESSION['router_connected'] = true;
}

function destroyRouterSession(): void
{
    session_unset();
    session_destroy();
}