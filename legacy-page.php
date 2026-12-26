<?php
require __DIR__ . '/bootstrap.php';
requireUser();
if (!in_array($page ?? '', ['a', 'b'], true)) {
    http_response_code(404);
    exit;
}
$_SESSION['last'] = $page . '.php';
setcookie(lastCookie(), $_SESSION['last'], cookieOptions() + ['expires' => time() + 2592000]);
$title = $page === 'a' ? 'Горловка' : 'Зоомагазин «Лапа»';
renderStart($title, '', 'assets/legacy-' . $page . '.css');
require __DIR__ . '/views/' . $page . '.html';
renderEnd();
