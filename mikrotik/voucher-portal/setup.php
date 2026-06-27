<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/constants.php';
if (isRouterConnected()) {
    header("Location: dashboard/dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Router Setup</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/setup.css">
    <script>
        window.APP_BASE_URL = <?= json_encode(BASE_URL) ?>;
    </script>
    <script defer src="<?= BASE_URL ?>assets/js/setup.js"></script>
</head>

<body class="setup-page">
<div class="setup-container">

    <div class="setup-form">
    <h2>Router Connection Setup</h2>

    <input id="ip" placeholder="Router IP">
    <input id="user" placeholder="Username">
    <input id="pass" type="password" placeholder="Password">

    <button id="connectBtn">Connect</button>

    <div id="statusBox"></div>

</div>
</div>

</body>
</html>
