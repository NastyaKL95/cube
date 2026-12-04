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
        db_exec('DELETE FROM programs WHERE id = ?', [$id]);
        flash('Направление удалено.');
        redirect('programs.php');
    }

    $data = [
        'title' => post_str('title'),
        'slug' => strtolower(post_str('slug', 64)),
        'partner' => post_nullable('partner'),
        'accent' => post_color('accent'),
        'icon' => post_icon('icon'),
        'short_text' => post_str('short_text'),
        'description' => post_str('description', 5000),
        'age' => post_nullable('age', 64),
        'duration' => post_nullable('duration', 64),
        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
    ];

    if ($data['title'] === '') {
        $errors[] = 'Укажите название.';
    }
    if (!preg_match('/^[a-z0-9-]{2,64}$/', $data['slug'])) {
        $errors[] = 'Адрес-якорь: латиница в нижнем регистре, цифры и дефис (например, python).';
    } elseif (db_value('SELECT COUNT(*) FROM programs WHERE slug = ? AND id <> ?', [$data['slug'], $id])) {
        $errors[] = 'Такой адрес-якорь уже используется.';
    }
    if ($data['description'] === '') {
        $errors[] = 'Добавьте описание.';
    }

    if (!$errors) {
        if ($id > 0) {
            db_update('programs', $id, $data);
            flash('Направление сохранено.');
        } else {
            db_insert('programs', $data);
            flash('Направление добавлено.');
        }
        redirect('programs.php');
    }
    $editing = $data + ['id' => $id];
}

if ($editing === null && isset($_GET['edit'])) {
    $editing = db_one('SELECT * FROM programs WHERE id = ?', [(int) $_GET['edit']]);
}
if ($editing === null && isset($_GET['new'])) {
    $editing = [
        'id' => 0, 'title' => '', 'slug' => '', 'partner' => null, 'accent' => '#a78bfa', 'icon' => 'algo',
        'short_text' => '', 'description' => '', 'age' => null, 'duration' => null,
        'sort_order' => ((int) db_value('SELECT MAX(sort_order) FROM programs')) + 10, 'is_active' => 1,
    ];
}

admin_header('Направления', 'programs');

if ($editing !== null):
?>
<div class="admin-head">
    <div>
        <a class="back-link" href="<?= e(admin_url('programs.php')) ?>">← Все направления</a>
        <h1><?= $editing['id'] ? 'Редактирование' : 'Новое направление' ?></h1>
    </div>
</div>
<?php foreach ($errors as $err): ?><div class="form-alert is-error"><?= icon('info') ?><?= e($err) ?></div><?php endforeach; ?>
<form class="card admin-panel admin-form" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
    <div class="form-cols">
        <?= field('Название', 'title', $editing['title'], ['required' => true]) ?>
        <?= field('Адрес-якорь', 'slug', $editing['slug'], ['required' => true, 'hint' => 'Используется в ссылке programs.php#якорь']) ?>
    </div>
    <div class="form-cols">
        <?= field('Партнёр программы', 'partner', $editing['partner'], ['placeholder' => 'Например, Яндекс.Лицей']) ?>
        <label class="field"><span>Цвет акцента</span><input type="color" name="accent" value="<?= e($editing['accent']) ?>"></label>
    </div>
    <?= field('Краткое описание (для карточки на главной)', 'short_text', $editing['short_text']) ?>
    <?= field('Полное описание', 'description', $editing['description'], ['type' => 'textarea', 'rows' => 5, 'required' => true]) ?>
    <div class="form-cols form-cols-3">
        <?= field('Возраст', 'age', $editing['age'], ['placeholder' => '8–12 лет']) ?>
        <?= field('Длительность', 'duration', $editing['duration'], ['placeholder' => 'от 32 часов']) ?>
        <?= field('Порядок', 'sort_order', (string) $editing['sort_order'], ['type' => 'number']) ?>
    </div>
    <?= icon_field('icon', $editing['icon']) ?>
    <?= checkbox_field('Показывать на сайте', 'is_active', (bool) $editing['is_active']) ?>
    <div class="row-actions">
        <button class="btn btn-gradient" type="submit">Сохранить</button>
        <a class="btn btn-outline" href="<?= e(admin_url('programs.php')) ?>">Отмена</a>
    </div>
</form>
<?php else:
    $rows = db_all('SELECT * FROM programs ORDER BY sort_order, id');
?>
<div class="admin-head">
    <div>
        <span class="eyebrow">Контент</span>
        <h1>Направления</h1>
    </div>
    <a class="btn btn-light btn-sm" href="?new=1">+ Добавить</a>
</div>
<div class="item-list">
    <?php foreach ($rows as $row): ?>
        <div class="card item-row<?= $row['is_active'] ? '' : ' is-hidden' ?>" style="--accent: <?= e($row['accent']) ?>;">
            <span class="tile-icon"><?= icon($row['icon']) ?></span>
            <div class="item-body">
                <strong><?= e($row['title']) ?></strong>
                <span class="muted"><?= e($row['partner'] ?? 'ИТ-Куб') ?> · #<?= e($row['slug']) ?><?= $row['is_active'] ? '' : ' · скрыто' ?></span>
            </div>
            <div class="row-actions">
                <a class="btn btn-outline btn-sm" href="?edit=<?= (int) $row['id'] ?>">Изменить</a>
                <form method="post" data-confirm="Удалить направление «<?= e($row['title']) ?>»?">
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
