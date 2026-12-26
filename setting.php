<?php
require __DIR__ . '/bootstrap.php';
requireUser();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $value = field($_POST, 'theme');
    if (isset(THEMES[$value])) {
        setcookie('lab7_theme', $value, cookieOptions() + ['expires' => time() + 2592000]);
        $_SESSION['settings_saved'] = true;
        redirect('setting.php');
    }
    $error = 'Выберите один из трёх вариантов.';
}
renderStart('Оформление');
?>
<h1>Оформление</h1>
<?php if (!empty($_SESSION['settings_saved'])): unset($_SESSION['settings_saved']); ?><p role="status">Оформление сохранено.</p><?php endif ?>
<?php if ($error !== ''): ?><p role="alert"><?= h($error) ?></p><?php endif ?>
<form method="post" class="lab-form">
  <?php csrfField(); ?>
  <fieldset><legend>Цветовая тема</legend>
    <?php foreach (THEMES as $key => $name): ?>
      <label><input type="radio" name="theme" value="<?= h($key) ?>" <?= theme() === $key ? 'checked' : '' ?>> <?= h($name) ?></label>
    <?php endforeach ?>
  </fieldset><button>Применить тему</button>
</form>
<?php renderEnd(); ?>

