<?php

function readUsersFromTxt($filePath)
{
    $users = [];

    if (!file_exists($filePath)) {
        return $users;
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {

        $parts = explode(' ', trim($line));

        if (count($parts) >= 2) {
            $users[] = [
                "username" => $parts[0],
                "password" => $parts[1]
            ];
        }
    }

    return $users;
}