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
    $existing = $id > 0 ? db_one('SELECT * FROM teachers WHERE id = ?', [$id]) : null;

    if (($_POST['action'] ?? '') === 'delete') {
        if ($existing) {
            delete_upload($existing['photo']);
            db_exec('DELETE FROM teachers WHERE id = ?', [$id]);
        }
        flash('Педагог удалён.');
        redirect('teachers.php');
    }

    $data = [
        'name' => post_str('name'),
        'role' => post_str('role'),
        'bio' => post_str('bio', 3000),
        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
        'photo' => $existing['photo'] ?? null,
    ];
    if ($data['name'] === '') {
        $errors[] = 'Укажите имя педагога.';
    }
    if (!$errors) {
        try {
            save_with_image('photo', $data['photo'], static function (?string $photo) use ($existing, $id, &$data): void {
                $data['photo'] = $photo;
                $existing ? db_update('teachers', $id, $data) : db_insert('teachers', $data);
            }, 900);
            flash('Карточка педагога сохранена.');
            redirect('teachers.php');
        } catch (UploadException $ex) {
            $errors[] = $ex->getMessage();
        }
    }
    $editing = $data + ['id' => $id];
}

if ($editing === null && isset($_GET['edit'])) {
    $editing = db_one('SELECT * FROM teachers WHERE id = ?', [(int) $_GET['edit']]);
}
if ($editing === null && isset($_GET['new'])) {
    $editing = ['id' => 0, 'name' => '', 'role' => '', 'bio' => '', 'photo' => null, 'is_active' => 1,
        'sort_order' => ((int) db_value('SELECT MAX(sort_order) FROM teachers')) + 10];
}

admin_header('Педагоги', 'teachers');

if ($editing !== null):
?>
<div class="admin-head">
    <div>
        <a class="back-link" href="<?= e(admin_url('teachers.php')) ?>">← Все педагоги</a>
        <h1><?= $editing['id'] ? 'Редактирование педагога' : 'Новый педагог' ?></h1>
    </div>
</div>
<?php foreach ($errors as $err): ?><div class="form-alert is-error"><?= icon('info') ?><?= e($err) ?></div><?php endforeach; ?>
<form class="card admin-panel admin-form" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
    <div class="form-cols">
        <?= field('Имя и фамилия', 'name', $editing['name'], ['required' => true]) ?>
        <?= field('Порядок', 'sort_order', (string) $editing['sort_order'], ['type' => 'number']) ?>
    </div>
    <?= field('Направления / должность', 'role', $editing['role'], ['placeholder' => 'Например: «Мобильная разработка», «Python»']) ?>
    <?= field('О педагоге', 'bio', $editing['bio'], ['type' => 'textarea', 'rows' => 5, 'hint' => 'Опыт, достижения, чем увлекается.']) ?>
    <?= image_field('Фото', 'photo', $editing['photo'], 'Лучше квадратное или вертикальное фото. JPG, PNG или WebP до 10 МБ.') ?>
    <?= checkbox_field('Показывать на сайте', 'is_active', (bool) $editing['is_active']) ?>
    <div class="row-actions">
        <button class="btn btn-gradient" type="submit">Сохранить</button>
        <a class="btn btn-outline" href="<?= e(admin_url('teachers.php')) ?>">Отмена</a>
    </div>
</form>
<?php else:
    $rows = db_all('SELECT * FROM teachers ORDER BY sort_order, id');
?>
<div class="admin-head">
    <div>
        <span class="eyebrow">Контент · страница «Педагоги»</span>
        <h1>Педагоги</h1>
    </div>
    <a class="btn btn-light btn-sm" href="?new=1">+ Добавить</a>
</div>
<?php if (!$rows): ?>
    <div class="card admin-panel empty">Педагогов пока нет. Пункт «Педагоги» появится в меню сайта, как только вы добавите первую карточку.</div>
<?php endif; ?>
<div class="item-list">
    <?php foreach ($rows as $row): ?>
        <div class="card item-row<?= $row['is_active'] ? '' : ' is-hidden' ?>">
            <?php if ($row['photo']): ?>
                <img class="item-thumb is-round" src="<?= e(upload_url($row['photo'])) ?>" alt="">
            <?php else: ?>
                <span class="event-icon"><?= icon('users') ?></span>
            <?php endif; ?>
            <div class="item-body">
                <strong><?= e($row['name']) ?><?= $row['is_active'] ? '' : ' <small class="muted">(скрыто)</small>' ?></strong>
                <span class="muted"><?= e($row['role'] ?? '') ?></span>
            </div>
            <div class="row-actions">
                <a class="btn btn-outline btn-sm" href="?edit=<?= (int) $row['id'] ?>">Изменить</a>
                <form method="post" data-confirm="Удалить карточку «<?= e($row['name']) ?>»?">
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
