<?php

$file = $_GET['file'] ?? '';

$path = sys_get_temp_dir() . "/" . basename($file);

if (!file_exists($path)) {
    http_response_code(404);
    exit("File not found");
}

$extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$mimeType = $extension === 'html' ? 'text/html' : 'text/plain';
$disposition = $extension === 'html' ? 'inline' : 'attachment';

header('Content-Type: ' . $mimeType . '; charset=UTF-8');
header('Content-Disposition: ' . $disposition . '; filename="' . basename($file) . '"');

readfile($path);
exit;