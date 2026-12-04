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

    if (($_POST['action'] ?? '') === 'delete') {
        db_exec('DELETE FROM events WHERE id = ?', [$id]);
        flash('Событие удалено.');
        redirect('events.php');
    }

    $data = [
        'title' => post_str('title'),
        'icon' => post_icon('icon'),
        'body' => post_str('body', 2000),
        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
    ];
    if ($data['title'] === '' || $data['body'] === '') {
        $errors[] = 'Заполните название и описание.';
    }
    if (!$errors) {
        if ($id > 0) {
            db_update('events', $id, $data);
        } else {
            db_insert('events', $data);
        }
        flash('Событие сохранено.');
        redirect('events.php');
    }
    $editing = $data + ['id' => $id];
}

if ($editing === null && isset($_GET['edit'])) {
    $editing = db_one('SELECT * FROM events WHERE id = ?', [(int) $_GET['edit']]);
}
if ($editing === null && isset($_GET['new'])) {
    $editing = ['id' => 0, 'title' => '', 'icon' => 'zap', 'body' => '', 'is_active' => 1,
        'sort_order' => ((int) db_value('SELECT MAX(sort_order) FROM events')) + 10];
}

admin_header('События', 'events');

if ($editing !== null):
?>
<div class="admin-head">
    <div>
        <a class="back-link" href="<?= e(admin_url('events.php')) ?>">← Все события</a>
        <h1><?= $editing['id'] ? 'Редактирование события' : 'Новое событие' ?></h1>
    </div>
</div>
<?php foreach ($errors as $err): ?><div class="form-alert is-error"><?= icon('info') ?><?= e($err) ?></div><?php endforeach; ?>
<form class="card admin-panel admin-form" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
    <div class="form-cols">
        <?= field('Название', 'title', $editing['title'], ['required' => true]) ?>
        <?= field('Порядок', 'sort_order', (string) $editing['sort_order'], ['type' => 'number']) ?>
    </div>
    <?= field('Описание', 'body', $editing['body'], ['type' => 'textarea', 'rows' => 3, 'required' => true]) ?>
    <?= icon_field('icon', $editing['icon']) ?>
    <?= checkbox_field('Показывать на сайте', 'is_active', (bool) $editing['is_active']) ?>
    <div class="row-actions">
        <button class="btn btn-gradient" type="submit">Сохранить</button>
        <a class="btn btn-outline" href="<?= e(admin_url('events.php')) ?>">Отмена</a>
    </div>
</form>
<?php else:
    $rows = db_all('SELECT * FROM events ORDER BY sort_order, id');
?>
<div class="admin-head">
    <div>
        <span class="eyebrow">Контент · главная страница</span>
        <h1>События</h1>
    </div>
    <a class="btn btn-light btn-sm" href="?new=1">+ Добавить</a>
</div>
<div class="item-list">
    <?php foreach ($rows as $row): ?>
        <div class="card item-row<?= $row['is_active'] ? '' : ' is-hidden' ?>">
            <span class="event-icon"><?= icon($row['icon']) ?></span>
            <div class="item-body">
                <strong><?= e($row['title']) ?><?= $row['is_active'] ? '' : ' <small class="muted">(скрыто)</small>' ?></strong>
                <span class="muted"><?= e($row['body']) ?></span>
            </div>
            <div class="row-actions">
                <a class="btn btn-outline btn-sm" href="?edit=<?= (int) $row['id'] ?>">Изменить</a>
                <form method="post" data-confirm="Удалить событие «<?= e($row['title']) ?>»?">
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
