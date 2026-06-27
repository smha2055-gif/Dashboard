<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/constants.php';

if (!isRouterConnected()) {
    header("Location: ../setup.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MikroTik Voucher Portal</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/dashboard.css">
</head>
<body>
    <header class="navbar">
        <div class="brand">
            <span class="logo-dot"></span>
            <span class="title">MikroTik Voucher Portal</span>
        </div>
        <div class="user-profile">
            <div class="router-info">
                <span class="label">Router:</span>
                <span class="value"><?= htmlspecialchars($_SESSION['router_ip'] ?? 'N/A') ?></span>
                <span class="separator"></span>
                <span class="label">User:</span>
                <span class="value"><?= htmlspecialchars($_SESSION['router_user'] ?? 'Guest') ?></span>
            </div>
            <a href="<?= BASE_URL ?>logout.php" class="btn-logout">Logout</a>
        </div>
    </header>

    <nav class="tabs-container" aria-label="Dashboard sections">
        <button class="tab-btn active" data-tab="profiles">Profiles</button>
        <button class="tab-btn" data-tab="generator">Generator</button>
        <button class="tab-btn" data-tab="search">Search</button>
        <button class="tab-btn" data-tab="export">Export</button>
        <button class="tab-btn" data-tab="templates">Templates</button>
        <button class="tab-btn" data-tab="console">Console</button>
    </nav>

    <main id="content">
        <section id="profiles" class="tab active"><?php include __DIR__ . '/tabs/profiles.php'; ?></section>
        <section id="generator" class="tab"><?php include __DIR__ . '/tabs/generator.php'; ?></section>
        <section id="search" class="tab"><?php include __DIR__ . '/tabs/search.php'; ?></section>
        <section id="export" class="tab"><?php include __DIR__ . '/tabs/export.php'; ?></section>
        <section id="templates" class="tab"><?php include __DIR__ . '/tabs/templates.php'; ?></section>
        <section id="console" class="tab"><?php include __DIR__ . '/tabs/console.php'; ?></section>
    </main>

    <footer class="footer-tagline">
        MikroTik voucher management dashboard.
    </footer>

    <script>
        window.APP_BASE_URL = <?= json_encode(BASE_URL) ?>;
    </script>
    <script src="<?= BASE_URL ?>assets/js/profiles.js"></script>
    <script src="<?= BASE_URL ?>assets/js/search.js"></script>
    <script src="<?= BASE_URL ?>assets/js/export.js"></script>
    <script src="<?= BASE_URL ?>assets/js/generator.js"></script>
    <script src="<?= BASE_URL ?>assets/js/console.js"></script>
    <script src="<?= BASE_URL ?>assets/js/dashboard.js"></script>
</body>
</html>
