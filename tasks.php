<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/exercises.php';

$regions = [
    'Московская область' => ['Клин', 'Коломна', 'Красногорск', 'Дмитров'],
    'Ленинградская область' => ['Всеволожск', 'Кировск', 'Кингисепп', 'Гатчина'],
    'Рязанская область' => ['Рязань', 'Касимов', 'Кораблино', 'Скопин'],
];
$multiples = [];
$i = 0;
while ($i <= 100) {
    if ($i % 3 === 0) $multiples[] = $i;
    $i++;
}
$digits = [];
for ($i = 0; $i < 10; $digits[] = $i++) {
    // Здесь пусто.
}

$base = '2';
$exponent = '8';
$phrase = 'Привет, Горловка!';
$left = $right = '';
$calculation = '';
$uploadMessage = $_SESSION['upload_result'] ?? '';
unset($_SESSION['upload_result']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = field($_POST, 'action');
    if ($action === 'power') {
        $base = field($_POST, 'base');
        $exponent = field($_POST, 'exponent');
    } elseif ($action === 'transliteration') {
        $phrase = field($_POST, 'phrase');
    } elseif ($action === 'calculator') {
        $left = field($_POST, 'left');
        $right = field($_POST, 'right');
        $operator = field($_POST, 'operator');
        if (!is_numeric($left) || !is_numeric($right) || !is_finite((float) $left) || !is_finite((float) $right)) {
            $calculation = 'Введите два конечных числа.';
        } elseif ($operator === '/' && (float) $right === 0.0) {
            $calculation = 'Деление на ноль невозможно.';
        } else {
            $a = (float) $left;
            $b = (float) $right;
            $result = match ($operator) {
                '+' => $a + $b, '-' => $a - $b, '*' => $a * $b, '/' => $a / $b, default => NAN
            };
            $calculation = is_finite($result) ? "$left $operator $right = $result" : 'Результат вне диапазона.';
        }
    } elseif ($action === 'upload') {
        $file = $_FILES['attachment'] ?? null;
        $message = 'Файл не загружен. Максимальный размер — 2 МиБ.';
        if ($file && $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 2 * 1024 * 1024) {
            try {
                $key = bin2hex(random_bytes(16));
                if (move_uploaded_file($file['tmp_name'], storage() . '/file-' . $key)) {
                    $message = 'Загружен файл: ' . basename(str_replace('\\', '/', $file['name']));
                }
            } catch (RuntimeException) {
                $message = 'Хранилище недоступно.';
            }
        }
        $_SESSION['upload_result'] = $message;
        redirect('tasks.php#upload');
    }
}
$validExponent = filter_var($exponent, FILTER_VALIDATE_INT);
$canPower = is_numeric($base) && is_finite((float) $base) && $validExponent !== false
    && abs($validExponent) <= 1000 && !((float) $base === 0.0 && $validExponent < 0);
try {
    $powerResult = $canPower ? power((float) $base, $validExponent) : NAN;
} catch (DivisionByZeroError) {
    $powerResult = NAN;
}

renderStart('Упражнения');
?>
<h1>Упражнения по PHP</h1>
<div class="lab-grid">
<section class="lab-card"><h2>1. Степень числа</h2>
  <form method="post" class="lab-form"><?php csrfField(); ?><input type="hidden" name="action" value="power">
    <label>Число <input type="number" step="any" name="base" required value="<?= h($base) ?>"></label>
    <label>Целая степень <input type="number" name="exponent" required min="-1000" max="1000" value="<?= h($exponent) ?>"></label>
    <button>Возвести в степень</button>
  </form>
  <p>Результат: <?= is_finite((float) $powerResult) ? h($powerResult) : 'вне диапазона или недопустимые аргументы' ?></p>
</section>
<section class="lab-card"><h2>2. Текущее время</h2><p><?= h(timeInWords()) ?> · МСК</p></section>
<section class="lab-card"><h2>3. Числа, кратные трём</h2><p><?= h(implode(', ', $multiples)) ?></p></section>
<section class="lab-card"><h2>4. Чётность чисел</h2><ul><?php foreach (parity() as $line): ?><li><?= h($line) ?></li><?php endforeach ?></ul></section>
<section class="lab-card"><h2>5. От 0 до 9</h2><p><?= h(implode(', ', $digits)) ?></p></section>
<?php foreach ([false, true] as $onlyK): ?>
<section class="lab-card"><h2><?= $onlyK ? '7. Города на «К»' : '6. Города по областям' ?></h2>
  <?php foreach ($regions as $region => $cities): ?>
    <?php $chosen = $onlyK ? array_filter($cities, static fn($city) => preg_match('/^к/iu', $city)) : $cities; ?>
    <p><strong><?= h($region) ?>:</strong> <?= h(implode(', ', $chosen)) ?></p>
  <?php endforeach ?>
</section>
<?php endforeach ?>
<section class="lab-card"><h2>8–9. Транслитерация</h2>
  <form method="post" class="lab-form"><?php csrfField(); ?><input type="hidden" name="action" value="transliteration">
    <label>Текст <input name="phrase" maxlength="200" value="<?= h($phrase) ?>"></label><button>Преобразовать</button>
  </form>
  <p>8. <?= h(transliterate($phrase)) ?></p><p>9. <?= h(withUnderscores($phrase)) ?></p>
</section>
<section class="lab-card"><h2>10. Калькулятор</h2>
  <form method="post" class="lab-form"><?php csrfField(); ?><input type="hidden" name="action" value="calculator">
    <label>Первое число <input type="number" step="any" name="left" required value="<?= h($left) ?>"></label>
    <label>Второе число <input type="number" step="any" name="right" required value="<?= h($right) ?>"></label>
    <div class="lab-actions"><?php foreach (['+' => 'Сложить', '-' => 'Вычесть', '*' => 'Умножить', '/' => 'Разделить'] as $symbol => $label): ?>
      <button name="operator" value="<?= h($symbol) ?>" aria-label="<?= h($label) ?>"><?= h($symbol) ?></button>
    <?php endforeach ?></div>
  </form>
  <p role="status"><?= h($calculation) ?></p>
</section>
<section class="lab-card" id="upload"><h2>11. Загрузка файла</h2>
  <form method="post" enctype="multipart/form-data" class="lab-form"><?php csrfField(); ?><input type="hidden" name="action" value="upload">
    <label>Файл до 2 МиБ <input type="file" name="attachment" required></label><button>Загрузить</button>
  </form>
  <?php if ($uploadMessage !== ''): ?><p role="status"><?= h($uploadMessage) ?></p><?php endif ?>
</section>
</div>
<?php renderEnd(); ?>

