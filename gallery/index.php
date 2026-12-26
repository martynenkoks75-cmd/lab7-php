<?php
require dirname(__DIR__) . '/bootstrap.php';

function savePhoto(array $file): string
{
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
        return 'Выберите изображение размером до 2 МиБ.';
    }
    if (!extension_loaded('gd')) return 'На сервере нужно включить расширение PHP GD.';
    $path = $file['tmp_name'];
    $info = @getimagesize($path);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) return 'Допустимы только JPEG, PNG и WebP.';
    [$width, $height, $type] = $info;
    if ($width < 1 || $height < 1 || $width * $height > 12000000) {
        return 'Изображение должно содержать не более 12 миллионов пикселей.';
    }
    $source = @imagecreatefromstring(file_get_contents($path));
    if ($source === false) return 'Изображение повреждено.';
    $ratio = min(1, 360 / max($width, $height));
    $thumbWidth = max(1, (int) round($width * $ratio));
    $thumbHeight = max(1, (int) round($height * $ratio));
    $thumb = imagecreatetruecolor($thumbWidth, $thumbHeight);
    imagefill($thumb, 0, 0, imagecolorallocate($thumb, 255, 255, 255));
    imagecopyresampled($thumb, $source, 0, 0, 0, 0, $thumbWidth, $thumbHeight, $width, $height);
    $id = bin2hex(random_bytes(16));
    $base = storage() . '/photo-' . $id;
    $thumbPath = $base . '-thumb.jpg';
    if (!imagejpeg($thumb, $thumbPath, 85)) return 'Не удалось создать миниатюру.';
    if (!move_uploaded_file($path, $base . '.' . $types[$type])) {
        unlink($thumbPath);
        return 'Не удалось сохранить оригинал.';
    }
    return 'Фотография загружена. Миниатюра готова.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    try {
        $_SESSION['photo_result'] = isset($_FILES['photo']) ? savePhoto($_FILES['photo']) : 'Файл не получен.';
    } catch (RuntimeException) {
        $_SESSION['photo_result'] = 'Хранилище недоступно.';
    }
    redirect('index.php');
}
$message = $_SESSION['photo_result'] ?? '';
unset($_SESSION['photo_result']);
$photos = glob(storage() . '/photo-*-thumb.jpg') ?: [];
usort($photos, static fn($a, $b) => filemtime($b) <=> filemtime($a) ?: strcmp($a, $b));
renderStart('Фотогалерея', '../');
?>
<h1>Фотогалерея</h1>
<p>Загрузите JPEG, PNG или WebP до 2 МиБ. Нажмите на миниатюру, чтобы открыть оригинал.</p>
<form method="post" enctype="multipart/form-data" class="lab-form">
  <?php csrfField(); ?><label>Изображение <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label><button>Добавить фотографию</button>
</form>
<?php if ($message !== ''): ?><p role="status"><?= h($message) ?></p><?php endif ?>
<?php if (!$photos): ?><p>Фотографий пока нет.</p><?php endif ?>
<div class="lab-gallery">
<?php foreach ($photos as $index => $file): ?>
  <?php if (!preg_match('/^photo-([a-f0-9]{32})-thumb\.jpg$/D', basename($file), $match)) continue; ?>
  <a href="image.php?id=<?= h($match[1]) ?>" target="_blank" rel="noopener"><img src="image.php?id=<?= h($match[1]) ?>&amp;thumb=1" alt="Открыть фотографию <?= $index + 1 ?> в новой вкладке" loading="lazy"></a>
<?php endforeach ?>
</div>
<?php renderEnd(); ?>

