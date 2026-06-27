<?php

function exportUsersToTxt($users = [], $filename = null)
{
    if (empty($users)) {
        return false;
    }

    $content = "";

    foreach ($users as $u) {
        $username = $u['username'] ?? '';
        $password = $u['password'] ?? '';

        if ($username && $password) {
            $content .= $username . " " . $password . PHP_EOL;
        }
    }

    if (!$filename) {
        $filename = "users_" . date("Ymd_His") . ".txt";
    }

    $path = sys_get_temp_dir() . "/" . $filename;

    file_put_contents($path, $content);

    return $path;
}