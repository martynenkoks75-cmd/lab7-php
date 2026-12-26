<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

function account(string $login, ?string $password = null): ?string
{
    $file = fopen(storage() . '/accounts.json', 'c+');
    if ($file === false) {
        throw new RuntimeException('Хранилище пользователей недоступно.');
    }
    try {
        if (!flock($file, $password === null ? LOCK_SH : LOCK_EX)) {
            throw new RuntimeException('Не удалось заблокировать хранилище.');
        }
        $json = stream_get_contents($file);
        $users = $json !== '' ? json_decode($json, true, flags: JSON_THROW_ON_ERROR) : [];
        if ($password === null) return $users[$login] ?? null;
        if (isset($users[$login])) return null;
        $users[$login] = password_hash($password, PASSWORD_DEFAULT);
        $result = json_encode($users, JSON_THROW_ON_ERROR);
        rewind($file);
        if (fwrite($file, $result) !== strlen($result) || !ftruncate($file, strlen($result))) {
            throw new RuntimeException('Не удалось сохранить пользователя.');
        }
        fflush($file);
        return $users[$login];
    } finally {
        fclose($file);
    }
}

