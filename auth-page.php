<?php
require_once __DIR__ . '/accounts.php';
if (!isset($register)) {
    http_response_code(404);
    exit;
}
if (isset($_SESSION['user'])) redirect('index.php');

$error = '';
$login = '';
$title = $register ? 'Регистрация' : 'Вход';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $login = strtolower(trim(field($_POST, 'login')));
    $password = field($_POST, 'password');
    if (!preg_match('/^[a-z0-9._-]{3,30}$/D', $login) || strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = 'Логин: 3–30 латинских букв, цифр, точек, дефисов или подчёркиваний. Пароль: от 8 до 72 байт.';
    } else {
        try {
            if ($register) {
                if (account($login, $password) === null) $error = 'Этот логин уже занят.';
            } else {
                $hash = account($login);
                if ($hash === null || !password_verify($password, $hash)) $error = 'Неверный логин или пароль.';
            }
            if ($error === '') {
                session_regenerate_id(true);
                $_SESSION = ['user' => $login];
                redirect('index.php');
            }
        } catch (RuntimeException | JsonException) {
            $error = 'Хранилище пользователей недоступно.';
        }
    }
}

renderStart($title);
?>
<h1><?= h($title) ?></h1>
<p>Учебная учётная запись открывает страницы из лабораторных № 1 и № 2.</p>
<?php if ($error !== ''): ?><p class="lab-error" role="alert"><?= h($error) ?></p><?php endif ?>
<form method="post" class="lab-form">
  <?php csrfField(); ?>
  <label>Логин <input name="login" value="<?= h($login) ?>" autocomplete="username" required minlength="3" maxlength="30" pattern="[A-Za-z0-9._\-]{3,30}"></label>
  <label>Пароль <input name="password" type="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" required minlength="8" maxlength="72"></label>
  <button><?= $register ? 'Зарегистрироваться' : 'Войти' ?></button>
</form>
<p><a href="<?= $register ? 'login.php' : 'reg.php' ?>"><?= $register ? 'Уже есть учётная запись' : 'Создать учётную запись' ?></a></p>
<?php renderEnd(); ?>
