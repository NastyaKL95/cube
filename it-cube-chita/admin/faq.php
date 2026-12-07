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
        db_exec('DELETE FROM faq WHERE id = ?', [$id]);
        flash('Вопрос удалён.');
        redirect('faq.php');
    }

    $data = [
        'question' => post_str('question', 500),
        'answer' => post_str('answer', 5000),
        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
    ];
    if ($data['question'] === '' || $data['answer'] === '') {
        $errors[] = 'Заполните вопрос и ответ.';
    }
    if (!$errors) {
        if ($id > 0) {
            db_update('faq', $id, $data);
        } else {
            db_insert('faq', $data);
        }
        flash('Вопрос сохранён.');
        redirect('faq.php');
    }
    $editing = $data + ['id' => $id];
}

if ($editing === null && isset($_GET['edit'])) {
    $editing = db_one('SELECT * FROM faq WHERE id = ?', [(int) $_GET['edit']]);
}
if ($editing === null && isset($_GET['new'])) {
    $editing = ['id' => 0, 'question' => '', 'answer' => '', 'is_active' => 1,
        'sort_order' => ((int) db_value('SELECT MAX(sort_order) FROM faq')) + 10];
}

admin_header('Частые вопросы', 'faq');

if ($editing !== null):
?>
<div class="admin-head">
    <div>
        <a class="back-link" href="<?= e(admin_url('faq.php')) ?>">← Все вопросы</a>
        <h1><?= $editing['id'] ? 'Редактирование вопроса' : 'Новый вопрос' ?></h1>
    </div>
</div>
<?php foreach ($errors as $err): ?><div class="form-alert is-error"><?= icon('info') ?><?= e($err) ?></div><?php endforeach; ?>
<form class="card admin-panel admin-form" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
    <div class="form-cols">
        <?= field('Вопрос', 'question', $editing['question'], ['required' => true]) ?>
        <?= field('Порядок', 'sort_order', (string) $editing['sort_order'], ['type' => 'number']) ?>
    </div>
    <?= field('Ответ', 'answer', $editing['answer'], ['type' => 'textarea', 'rows' => 5, 'required' => true, 'hint' => 'Пустая строка — новый абзац.']) ?>
    <?= checkbox_field('Показывать на сайте', 'is_active', (bool) $editing['is_active']) ?>
    <div class="row-actions">
        <button class="btn btn-gradient" type="submit">Сохранить</button>
        <a class="btn btn-outline" href="<?= e(admin_url('faq.php')) ?>">Отмена</a>
    </div>
</form>
<?php else:
    $rows = db_all('SELECT * FROM faq ORDER BY sort_order, id');
?>
<div class="admin-head">
    <div>
        <span class="eyebrow">Контент · главная страница</span>
        <h1>Частые вопросы</h1>
    </div>
    <a class="btn btn-light btn-sm" href="?new=1">+ Добавить</a>
</div>
<div class="item-list">
    <?php foreach ($rows as $row): ?>
        <div class="card item-row<?= $row['is_active'] ? '' : ' is-hidden' ?>">
            <span class="event-icon"><?= icon('help') ?></span>
            <div class="item-body">
                <strong><?= e($row['question']) ?><?= $row['is_active'] ? '' : ' <small class="muted">(скрыто)</small>' ?></strong>
                <span class="muted"><?= e(text_limit($row['answer'], 160)) ?></span>
            </div>
            <div class="row-actions">
                <a class="btn btn-outline btn-sm" href="?edit=<?= (int) $row['id'] ?>">Изменить</a>
                <form method="post" data-confirm="Удалить вопрос?">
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
