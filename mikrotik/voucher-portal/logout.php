<?php

require_once 'config/session.php';

destroyRouterSession();

header('Location: setup.php');
exit;