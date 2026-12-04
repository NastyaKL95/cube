<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_layout.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'upload') {
        $files = uploaded_files('photos');
        $caption = post_str('caption');
        $saved = 0;
        $failed = [];
        $order = (int) db_value('SELECT MAX(sort_order) FROM gallery');
        foreach ($files as $file) {
            try {
                $path = store_image($file);
            } catch (UploadException $ex) {
                $failed[] = $file['name'] . ': ' . $ex->getMessage();
                continue;
            }
            try {
                db_insert('gallery', [
                    'image' => $path,
                    'caption' => $caption,
                    'sort_order' => ++$order,
                    'is_active' => 1,
                    'created_at' => now(),
                ]);
                $saved++;
            } catch (Throwable $ex) {
                delete_upload($path);
                throw $ex;
            }
        }
        if (!$files) {
            flash('Выберите одну или несколько фотографий.', 'error');
        }
        if ($saved) {
            flash('Загружено фото: ' . $saved . '.');
        }
        foreach ($failed as $msg) {
            flash($msg, 'error');
        }
        redirect('gallery.php');
    }

    $photo = db_one('SELECT * FROM gallery WHERE id = ?', [$id]);
    if ($photo && $action === 'delete') {
        delete_upload($photo['image']);
        db_exec('DELETE FROM gallery WHERE id = ?', [$id]);
        flash('Фото удалено.');
    } elseif ($photo && $action === 'update') {
        db_update('gallery', $id, [
            'caption' => post_str('caption'),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ]);
        flash('Фото обновлено.');
    }
    redirect('gallery.php');
}

$rows = db_all('SELECT * FROM gallery ORDER BY sort_order DESC, id DESC');

admin_header('Фотогалерея', 'gallery');
?>
<div class="admin-head">
    <div>
        <span class="eyebrow">Контент · главная и «Фотогалерея»</span>
        <h1>Фотогалерея</h1>
    </div>
    <a class="btn btn-outline btn-sm" href="<?= e($config['base']) ?>/gallery.php" target="_blank" rel="noopener">Открыть на сайте</a>
</div>

<form class="card admin-panel admin-form upload-panel" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="upload">
    <label class="dropzone">
        <?= icon('image') ?>
        <strong>Выберите фотографии</strong>
        <span class="muted" data-dropzone-label>Можно сразу несколько · JPG, PNG, WebP до 10 МБ</span>
        <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required>
    </label>
    <div class="form-cols">
        <?= field('Подпись (необязательно)', 'caption', '', ['placeholder' => 'Например: «Хакатон, май 2026»', 'hint' => 'Будет добавлена ко всем загружаемым фото.']) ?>
    </div>
    <div class="row-actions">
        <button class="btn btn-gradient" type="submit">Загрузить</button>
    </div>
</form>

<?php if (!$rows): ?>
    <div class="card admin-panel empty">Фотографий пока нет. Последние 6 фото появятся на главной в блоке «Жизнь центра».</div>
<?php else: ?>
    <div class="admin-gallery">
        <?php foreach ($rows as $row): ?>
            <div class="card admin-photo<?= $row['is_active'] ? '' : ' is-hidden' ?>">
                <a href="<?= e(upload_url($row['image'])) ?>" target="_blank" rel="noopener"><img src="<?= e(upload_url($row['image'])) ?>" alt="" loading="lazy"></a>
                <form method="post" class="admin-photo-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="text" name="caption" value="<?= e($row['caption']) ?>" placeholder="Подпись" aria-label="Подпись">
                    <div class="admin-photo-actions">
                        <?= checkbox_field('На сайте', 'is_active', (bool) $row['is_active']) ?>
                        <button class="btn btn-outline btn-sm" type="submit">Сохранить</button>
                    </div>
                </form>
                <form method="post" class="admin-photo-delete" data-confirm="Удалить это фото?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <input type="hidden" name="action" value="delete">
                    <button class="btn-link danger" type="submit">Удалить</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<script>
document.querySelectorAll('.dropzone input[type=file]').forEach((input) => {
  input.addEventListener('change', () => {
    const label = input.closest('.dropzone').querySelector('[data-dropzone-label]');
    if (label && input.files.length) label.textContent = 'Выбрано файлов: ' + input.files.length;
  });
});
</script>
<?php admin_footer(); ?>
