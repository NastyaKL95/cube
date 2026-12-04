<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_layout.php';

require_admin();

/** @return array{0: list<array{0:string,1:string}>, 1: ?string} */
function parse_slots(string $input): array
{
    $slots = [];
    foreach (preg_split('/[,;\n]+/', $input) as $part) {
        $part = trim($part);
        if ($part === '') {
            continue;
        }
        if (!preg_match('/^(\d{1,2})[:.](\d{2})\s*[-–—]\s*(\d{1,2})[:.](\d{2})$/u', $part, $m)
            || (int) $m[1] > 23 || (int) $m[3] > 23 || (int) $m[2] > 59 || (int) $m[4] > 59) {
            return [[], $part];
        }
        $from = sprintf('%02d:%02d', $m[1], $m[2]);
        $to = sprintf('%02d:%02d', $m[3], $m[4]);
        if ($from >= $to) {
            return [[], $part];
        }
        $slots[] = [$from, $to];
    }
    usort($slots, static fn(array $a, array $b): int => strcmp($a[0], $b[0]));
    return [$slots, null];
}

$errors = [];
$editing = null;
$slotInputs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $id = (int) ($_POST['id'] ?? 0);

    if (($_POST['action'] ?? '') === 'delete') {
        db_exec('DELETE FROM schedule_slots WHERE item_id = ?', [$id]);
        db_exec('DELETE FROM schedule_items WHERE id = ?', [$id]);
        flash('Курс удалён из расписания.');
        redirect('schedule.php');
    }

    $data = [
        'name' => post_str('name'),
        'color' => post_color('color'),
        'icon' => post_icon('icon'),
        'status' => post_nullable('status'),
        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
    ];
    if ($data['name'] === '') {
        $errors[] = 'Укажите название курса.';
    }

    $parsed = [];
    foreach ($schedule_days as $day) {
        $slotInputs[$day] = post_str('slots_' . md5($day), 200);
        [$slots, $bad] = parse_slots($slotInputs[$day]);
        if ($bad !== null) {
            $errors[] = sprintf('%s: не удалось разобрать «%s». Формат: 14:30–16:00', $schedule_days_full[$day], $bad);
        }
        $parsed[$day] = $slots;
    }

    if (!$errors) {
        db()->beginTransaction();
        if ($id > 0) {
            db_update('schedule_items', $id, $data);
            db_exec('DELETE FROM schedule_slots WHERE item_id = ?', [$id]);
        } else {
            $id = db_insert('schedule_items', $data);
        }
        foreach ($parsed as $day => $slots) {
            foreach ($slots as [$from, $to]) {
                db_insert('schedule_slots', ['item_id' => $id, 'day' => $day, 'time_start' => $from, 'time_end' => $to]);
            }
        }
        db()->commit();
        flash('Расписание сохранено.');
        redirect('schedule.php');
    }
    $editing = $data + ['id' => $id];
}

function slots_for(int $itemId): array
{
    $byDay = [];
    foreach (db_all('SELECT day, time_start, time_end FROM schedule_slots WHERE item_id = ? ORDER BY time_start', [$itemId]) as $s) {
        $byDay[$s['day']][] = $s['time_start'] . '–' . $s['time_end'];
    }
    return $byDay;
}

if ($editing === null && isset($_GET['edit'])) {
    $editing = db_one('SELECT * FROM schedule_items WHERE id = ?', [(int) $_GET['edit']]);
    if ($editing) {
        $slotInputs = array_map(static fn(array $s): string => implode(', ', $s), slots_for((int) $editing['id']));
    }
}
if ($editing === null && isset($_GET['new'])) {
    $editing = ['id' => 0, 'name' => '', 'color' => '#a78bfa', 'icon' => 'algo', 'status' => null, 'is_active' => 1,
        'sort_order' => ((int) db_value('SELECT MAX(sort_order) FROM schedule_items')) + 10];
}

admin_header('Расписание', 'schedule');

if ($editing !== null):
?>
<div class="admin-head">
    <div>
        <a class="back-link" href="<?= e(admin_url('schedule.php')) ?>">← Всё расписание</a>
        <h1><?= $editing['id'] ? 'Редактирование курса' : 'Новый курс' ?></h1>
    </div>
</div>
<?php foreach ($errors as $err): ?><div class="form-alert is-error"><?= icon('info') ?><?= e($err) ?></div><?php endforeach; ?>
<form class="card admin-panel admin-form" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
    <div class="form-cols form-cols-3">
        <?= field('Название курса', 'name', $editing['name'], ['required' => true]) ?>
        <label class="field"><span>Цвет</span><input type="color" name="color" value="<?= e($editing['color']) ?>"></label>
        <?= field('Порядок', 'sort_order', (string) $editing['sort_order'], ['type' => 'number']) ?>
    </div>
    <div class="slot-editor">
        <h2>Время занятий</h2>
        <p class="muted">Формат: <code>14:30–16:00</code>. Несколько занятий в день — через запятую. Пустое поле — занятий нет.</p>
        <div class="form-cols form-cols-3">
            <?php foreach ($schedule_days as $day): ?>
                <?= field($schedule_days_full[$day], 'slots_' . md5($day), $slotInputs[$day] ?? '', ['placeholder' => '—']) ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?= field('Статус вместо расписания', 'status', $editing['status'], ['placeholder' => 'Например: В разработке', 'hint' => 'Если заполнено, в таблице вместо времени будет показана эта надпись']) ?>
    <?= icon_field('icon', $editing['icon']) ?>
    <?= checkbox_field('Показывать на сайте', 'is_active', (bool) $editing['is_active']) ?>
    <div class="row-actions">
        <button class="btn btn-gradient" type="submit">Сохранить</button>
        <a class="btn btn-outline" href="<?= e(admin_url('schedule.php')) ?>">Отмена</a>
    </div>
</form>
<?php else:
    $rows = db_all('SELECT * FROM schedule_items ORDER BY sort_order, id');
?>
<div class="admin-head">
    <div>
        <span class="eyebrow">Контент</span>
        <h1>Расписание</h1>
    </div>
    <a class="btn btn-light btn-sm" href="?new=1">+ Добавить курс</a>
</div>
<div class="card admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Курс</th>
                <?php foreach ($schedule_days as $day): ?><th><?= e($day) ?></th><?php endforeach; ?>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row): $slots = slots_for((int) $row['id']); ?>
                <tr class="<?= $row['is_active'] ? '' : 'is-hidden' ?>" style="--subject: <?= e($row['color']) ?>;">
                    <td>
                        <div class="subject-cell">
                            <span class="subject-icon"><?= icon($row['icon']) ?></span>
                            <span><?= e($row['name']) ?><?= $row['is_active'] ? '' : ' <small class="muted">(скрыт)</small>' ?></span>
                        </div>
                    </td>
                    <?php if ($row['status']): ?>
                        <td colspan="<?= count($schedule_days) ?>"><div class="status-span"><?= e($row['status']) ?></div></td>
                    <?php else: ?>
                        <?php foreach ($schedule_days as $day): ?>
                            <td><?php foreach ($slots[$day] ?? [] as $s): ?><div class="time-chip"><?= e($s) ?></div><?php endforeach; ?></td>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <td>
                        <div class="row-actions">
                            <a class="btn btn-outline btn-sm" href="?edit=<?= (int) $row['id'] ?>">Изменить</a>
                            <form method="post" data-confirm="Удалить курс «<?= e($row['name']) ?>» из расписания?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <button class="btn-link danger" type="submit">Удалить</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<?php admin_footer(); ?>
