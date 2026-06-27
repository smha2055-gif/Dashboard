<?php

function generateUsername(
    int $length = 6,
    string $type = 'mixed',
    string $prefix = ''
): string {

    // ✅ enforce length rule (3 - 50)
    $length = max(3, min($length, 50));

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

    $randomPart = '';

    for ($i = 0; $i < $length; $i++) {
        $randomPart .= $chars[random_int(0, strlen($chars) - 1)];
    }

    return $prefix . $randomPart;
}