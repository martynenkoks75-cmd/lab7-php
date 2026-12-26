<?php
require __DIR__ . '/bootstrap.php';
requireUser();
$query = trim(field($_GET, 'q'));
$requested = field($_GET, 'show') === '1';
$rows = [];
$error = '';
if ($requested) {
    $sheet = simplexml_load_file(__DIR__ . '/data/group.xls', options: LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    if ($sheet === false) {
        $error = 'Не удалось прочитать таблицу группы.';
    } else {
        $sheet->registerXPathNamespace('ss', 'urn:schemas-microsoft-com:office:spreadsheet');
        foreach (array_slice($sheet->xpath('//ss:Table/ss:Row') ?: [], 1) as $row) {
            $row->registerXPathNamespace('ss', 'urn:schemas-microsoft-com:office:spreadsheet');
            $cells = array_map('strval', $row->xpath('ss:Cell/ss:Data') ?: []);
            if (count($cells) >= 3 && ($query === '' || preg_match('/' . preg_quote($query, '/') . '/iu', $cells[1]))) {
                $rows[] = $cells;
            }
        }
    }
}
renderStart('Список группы');
?>
<h1>Список группы</h1>
<p>Учебная таблица. ФИО остальных участников демонстрационные.</p>
<form class="lab-form" method="get">
  <input type="hidden" name="show" value="1">
  <label>Имя или часть ФИО <input name="q" type="search" maxlength="100" value="<?= h($query) ?>"></label>
  <button>Показать список</button>
</form>
<?php if ($error !== ''): ?><p role="alert"><?= h($error) ?></p>
<?php elseif ($requested): ?>
  <?php if (!$rows): ?><p>Совпадений нет.</p>
  <?php else: ?><table class="lab-table"><thead><tr><th scope="col">№</th><th scope="col">ФИО</th><th scope="col">Группа</th></tr></thead><tbody>
    <?php foreach ($rows as $cells): ?><tr><td><?= h($cells[0]) ?></td><td><?= h($cells[1]) ?></td><td><?= h($cells[2]) ?></td></tr><?php endforeach ?>
  </tbody></table><?php endif ?>
<?php endif ?>
<?php renderEnd(); ?>

