<?php

require_once __DIR__ . '/../processing/templates/template_engine.php';

$users = [
    [
        'username' => 'demo-user',
        'password' => 'secret-pass',
        'comment' => 'Customer A',
        'profile' => 'Daily',
    ],
];

$html = 'User: {{username}} | Pass: {{password}} | Comment: {{comment}} | Profile: {{profile}}';
$output = renderTemplate($html, $users);

if (!str_contains($output, 'demo-user') || !str_contains($output, 'secret-pass') || !str_contains($output, 'Customer A') || !str_contains($output, 'Daily')) {
    fwrite(STDERR, "Template rendering test failed.\n");
    fwrite(STDERR, $output . "\n");
    exit(1);
}

fwrite(STDOUT, "Template rendering test passed.\n");
