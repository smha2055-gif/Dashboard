<?php

function renderTemplate($templateHtml, $users)
{
    $output = "";

    foreach ($users as $u) {
        $item = $templateHtml;
        $replacements = array_merge(
            [
                'username' => (string)($u['username'] ?? $u['name'] ?? ''),
                'name' => (string)($u['name'] ?? $u['username'] ?? ''),
                'password' => (string)($u['password'] ?? ''),
                'comment' => (string)($u['comment'] ?? ''),
                'profile' => (string)($u['profile'] ?? $u['profile-name'] ?? ''),
            ],
            array_map(static fn($value) => is_scalar($value) ? (string)$value : '', $u)
        );

        foreach ($replacements as $key => $value) {
            $item = str_replace('{{' . $key . '}}', $value, $item);
            $item = str_replace('{{' . strtoupper($key) . '}}', $value, $item);
        }

        $output .= $item;
    }

    return $output;
}