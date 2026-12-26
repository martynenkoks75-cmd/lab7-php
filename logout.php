<?php
require __DIR__ . '/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}
checkCsrf();
$_SESSION = [];
setcookie(session_name(), '', cookieOptions() + ['expires' => time() - 3600]);
session_destroy();
redirect('login.php');

