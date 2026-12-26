<?php
require dirname(__DIR__) . '/bootstrap.php';
$id = field($_GET, 'id');
if (!preg_match('/^[a-f0-9]{32}$/D', $id)) {
    http_response_code(404);
    exit;
}
$base = storage() . '/photo-' . $id;
$paths = field($_GET, 'thumb') === '1'
    ? ['-thumb.jpg' => 'image/jpeg']
    : ['.jpg' => 'image/jpeg', '.png' => 'image/png', '.webp' => 'image/webp'];
foreach ($paths as $suffix => $type) {
    $file = $base . $suffix;
    if (!is_file($file)) continue;
    header('Content-Type: ' . $type);
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($file));
    readfile($file);
    exit;
}
http_response_code(404);

