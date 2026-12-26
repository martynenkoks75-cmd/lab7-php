<?php
require __DIR__ . '/bootstrap.php';
requireUser();
$last = $_SESSION['last'] ?? '';
if (!in_array($last, ['a.php', 'b.php'], true)) {
    $last = field($_COOKIE, lastCookie());
}
redirect($last === 'b.php' ? 'b.php' : 'a.php');
