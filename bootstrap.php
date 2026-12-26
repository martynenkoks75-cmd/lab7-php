<?php
declare(strict_types=1);

const THEMES = ['sand' => 'Песочная', 'forest' => 'Лесная', 'night' => 'Ночная'];

function cookieOptions(): array
{
    return ['path' => '/', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true, 'samesite' => 'Lax'];
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_name('lab7session');
    session_set_cookie_params(cookieOptions());
    session_start();
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function field(array $input, string $key): string
{
    return isset($input[$key]) && is_string($input[$key]) ? $input[$key] : '';
}

function redirect(string $target): never
{
    header('Location: ' . $target, true, 303);
    exit;
}

function requireUser(string $prefix = ''): void
{
    if (!isset($_SESSION['user'])) {
        redirect($prefix . 'login.php');
    }
}

function csrfField(): void
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    echo '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

function checkCsrf(): void
{
    if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], field($_POST, 'csrf'))) {
        http_response_code(403);
        exit('Запрос устарел. Обновите страницу и повторите действие.');
    }
}

function storage(): string
{
    $configured = getenv('LAB7_STORAGE');
    $dir = $configured ?: sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'web-lab7-' . substr(hash('sha256', __DIR__), 0, 16);
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('Каталог данных недоступен.');
    }
    return $dir;
}

function lastCookie(): string
{
    return 'lab7_last_' . substr(hash('sha256', $_SESSION['user']), 0, 16);
}

function theme(): string
{
    $theme = field($_COOKIE, 'lab7_theme');
    return isset(THEMES[$theme]) ? $theme : 'sand';
}

function renderStart(string $title, string $prefix = '', string $legacy = ''): void
{
    header('Content-Type: text/html; charset=UTF-8');
    $safeTitle = h($title);
    $activeTheme = theme();
    echo '<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>'
        . $safeTitle . ' — Лабораторная № 7</title>';
    if ($legacy !== '') {
        echo '<link rel="stylesheet" href="' . h($prefix . $legacy) . '">';
    }
    echo '<link rel="stylesheet" href="' . $prefix . 'assets/base.css"><link rel="stylesheet" href="' . $prefix . 'assets/' . $activeTheme . '.css"></head><body>';
    echo '<header class="lab-header"><div class="lab-wrap lab-bar"><a class="lab-brand" href="' . $prefix . 'index.php">PHP · Лабораторная № 7</a><nav aria-label="Разделы">';
    $links = ['tasks.php' => 'Упражнения'];
    if (isset($_SESSION['user'])) {
        $links += ['a.php' => 'Страница А', 'b.php' => 'Страница Б', 'groups.php' => 'Группа', 'setting.php' => 'Оформление', 'gallery/index.php' => 'Галерея'];
    } else {
        $links += ['login.php' => 'Вход', 'reg.php' => 'Регистрация', 'gallery/index.php' => 'Галерея'];
    }
    foreach ($links as $url => $label) {
        echo '<a href="' . $prefix . $url . '">' . h($label) . '</a>';
    }
    echo '</nav>';
    if (isset($_SESSION['user'])) {
        echo '<form method="post" action="' . $prefix . 'logout.php">';
        csrfField();
        echo '<button>Выйти</button></form>';
    }
    echo '</div></header><main class="lab-wrap lab-main"><p class="lab-kicker">HTTP / Серверный PHP</p>';
}

function renderEnd(): void
{
    echo '</main><footer class="lab-wrap lab-footer">Бондаренко Ксения Константиновна · Веб-программирование</footer></body></html>';
}
