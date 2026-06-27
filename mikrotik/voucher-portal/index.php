<?php

require_once 'config/session.php';

if (isRouterConnected()) {

    header(
        'Location: dashboard/dashboard.php'
    );

} else {

    header(
        'Location: setup.php'
    );
}

exit;