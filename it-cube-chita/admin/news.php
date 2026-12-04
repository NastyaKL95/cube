<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_layout.php';

require_admin();

$errors = [];
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $existing = $id > 0 ? db_one('SELECT * FROM news WHERE id = ?', [$id]) : null;

    if (($_POST['action'] ?? '') === 'delete') {
        if ($existing) {
            delete_upload($existing['image']);
            db_exec('DELETE FROM news WHERE id = ?', [$id]);
        }
        flash('Новость удалена.');
        redirect('news.php');
    }

    $date = post_str('published_at', 10);
    $data = [
        'title' => post_str('title'),
        'excerpt' => post_str('excerpt', 500),
        'body' => post_str('body', 20000),
        'published_at' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : date('Y-m-d'),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
        'image' => $existing['image'] ?? null,
    ];
    if ($data['title'] === '' || $data['body'] === '') {
        $errors[] = 'Заполните заголовок и текст новости.';
    }
    if (!$errors) {
        try {
            save_with_image('image', $data['image'], static function (?string $image) use ($existing, $id, &$data): void {
                $data['image'] = $image;
                $existing ? db_update('news', $id, $data) : db_insert('news', $data + ['sort_order' => 0]);
            });
            flash('Новость сохранена.');
            redirect('news.php');
        } catch (UploadException $ex) {
            $errors[] = $ex->getMessage();
        }
    }
    $editing = $data + ['id' => $id];
}

if ($editing === null && isset($_GET['edit'])) {
    $editing = db_one('SELECT * FROM news WHERE id = ?', [(int) $_GET['edit']]);
}
if ($editing === null && isset($_GET['new'])) {
    $editing = ['id' => 0, 'title' => '', 'excerpt' => '', 'body' => '', 'image' => null,
        'published_at' => date('Y-m-d'), 'is_active' => 1];
}

admin_header('Новости', 'news');

if ($editing !== null):
?>
<div class="admin-head">
    <div>
        <a class="back-link" href="<?= e(admin_url('news.php')) ?>">← Все новости</a>
        <h1><?= $editing['id'] ? 'Редактирование новости' : 'Новая новость' ?></h1>
    </div>
    <?php if ($editing['id']): ?>
        <a class="btn btn-outline btn-sm" href="<?= e($config['base']) ?>/news.php?id=<?= (int) $editing['id'] ?>" target="_blank" rel="noopener">Открыть на сайте</a>
    <?php endif; ?>
</div>
<?php foreach ($errors as $err): ?><div class="form-alert is-error"><?= icon('info') ?><?= e($err) ?></div><?php endforeach; ?>
<form class="card admin-panel admin-form" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
    <div class="form-cols">
        <?= field('Заголовок', 'title', $editing['title'], ['required' => true]) ?>
        <?= field('Дата публикации', 'published_at', $editing['published_at'], ['type' => 'date']) ?>
    </div>
    <?= field('Анонс', 'excerpt', $editing['excerpt'], ['type' => 'textarea', 'rows' => 2, 'hint' => 'Одно-два предложения для карточки и превью ссылки в ВК / Telegram.']) ?>
    <?= field('Текст', 'body', $editing['body'], ['type' => 'textarea', 'rows' => 10, 'required' => true, 'hint' => 'Пустая строка — новый абзац.']) ?>
    <?= image_field('Обложка', 'image', $editing['image']) ?>
    <?= checkbox_field('Опубликовать на сайте', 'is_active', (bool) $editing['is_active']) ?>
    <div class="row-actions">
        <button class="btn btn-gradient" type="submit">Сохранить</button>
        <a class="btn btn-outline" href="<?= e(admin_url('news.php')) ?>">Отмена</a>
    </div>
</form>
<?php else:
    $rows = db_all('SELECT * FROM news ORDER BY published_at DESC, id DESC');
?>
<div class="admin-head">
    <div>
        <span class="eyebrow">Контент · раздел «Новости»</span>
        <h1>Новости и анонсы</h1>
    </div>
    <a class="btn btn-light btn-sm" href="?new=1">+ Добавить</a>
</div>
<?php if (!$rows): ?>
    <div class="card admin-panel empty">Новостей пока нет. Добавьте первую — она появится на главной и в разделе «Новости».</div>
<?php endif; ?>
<div class="item-list">
    <?php foreach ($rows as $row): ?>
        <div class="card item-row<?= $row['is_active'] ? '' : ' is-hidden' ?>">
            <?php if ($row['image']): ?>
                <img class="item-thumb" src="<?= e(upload_url($row['image'])) ?>" alt="">
            <?php else: ?>
                <span class="event-icon"><?= icon('news') ?></span>
            <?php endif; ?>
            <div class="item-body">
                <strong><?= e($row['title']) ?><?= $row['is_active'] ? '' : ' <small class="muted">(черновик)</small>' ?></strong>
                <span class="muted"><?= e(format_date_ru($row['published_at'])) ?><?= $row['excerpt'] ? ' · ' . e($row['excerpt']) : '' ?></span>
            </div>
            <div class="row-actions">
                <a class="btn btn-outline btn-sm" href="?edit=<?= (int) $row['id'] ?>">Изменить</a>
                <form method="post" data-confirm="Удалить новость «<?= e($row['title']) ?>»?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <input type="hidden" name="action" value="delete">
                    <button class="btn-link danger" type="submit">Удалить</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php admin_footer(); ?>
