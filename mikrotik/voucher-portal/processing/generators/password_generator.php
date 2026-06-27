<?php

function generatePassword(
    int $length = 8,
    string $type = 'mixed'
): string {

    // ✅ enforce safe length
    $length = max(4, min($length, 50));

    switch ($type) {

        case 'letters':
            $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
            break;

        case 'numbers':
            $chars = '0123456789';
            break;

        case 'mixed':
        default:
            $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
            break;
    }

    $password = '';

    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, strlen($chars) - 1)];
    }

    return $password;
}