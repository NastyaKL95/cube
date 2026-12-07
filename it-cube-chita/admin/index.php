<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_layout.php';

require_admin();

$counts = array_fill_keys(array_keys(APP_STATUSES), 0);
foreach (db_all('SELECT status, COUNT(*) AS n FROM applications GROUP BY status') as $row) {
    $counts[$row['status']] = (int) $row['n'];
}
$latest = db_all('SELECT * FROM applications ORDER BY id DESC LIMIT 6');
$stats = [
    ['Направлений', (int) db_value('SELECT COUNT(*) FROM programs WHERE is_active = 1'), 'programs.php', 'model3d'],
    ['Курсов в расписании', (int) db_value('SELECT COUNT(*) FROM schedule_items WHERE is_active = 1'), 'schedule.php', 'clock'],
    ['Событий', (int) db_value('SELECT COUNT(*) FROM events WHERE is_active = 1'), 'events.php', 'zap'],
    ['Новостей', (int) db_value('SELECT COUNT(*) FROM news WHERE is_active = 1'), 'news.php', 'news'],
    ['Фото в галерее', (int) db_value('SELECT COUNT(*) FROM gallery WHERE is_active = 1'), 'gallery.php', 'image'],
];

admin_header('Обзор', 'index');
?>
<div class="admin-head">
    <div>
        <span class="eyebrow">Админ-панель</span>
        <h1>Обзор</h1>
    </div>
    <a class="btn btn-light btn-sm" href="<?= e(admin_url('applications.php?status=new')) ?>">Новые заявки</a>
</div>

<div class="stat-grid">
    <?php foreach (APP_STATUSES as $key => $label): ?>
        <a class="card stat-card status-<?= e($key) ?>" href="<?= e(admin_url('applications.php?status=' . $key)) ?>">
            <span class="stat-label"><span class="status-dot"></span><?= e($label) ?></span>
            <strong><?= $counts[$key] ?></strong>
        </a>
    <?php endforeach; ?>
</div>

<div class="admin-columns">
    <section class="card admin-panel">
        <div class="panel-head">
            <h2>Последние заявки</h2>
            <a class="link-arrow" href="<?= e(admin_url('applications.php')) ?>">Все <?= icon('arrow') ?></a>
        </div>
        <?php if (!$latest): ?>
            <p class="empty">Заявок пока нет. Они появятся здесь после отправки формы на странице «Контакты».</p>
        <?php else: ?>
            <ul class="mini-list">
                <?php foreach ($latest as $app): ?>
                    <li>
                        <div>
                            <strong><?= e($app['name']) ?></strong>
                            <span class="muted"><?= e($app['program'] ?? 'Направление не выбрано') ?></span>
                        </div>
                        <div class="mini-meta">
                            <span class="status-pill status-<?= e($app['status']) ?>"><?= e(APP_STATUSES[$app['status']] ?? $app['status']) ?></span>
                            <small><?= e(format_dt($app['created_at'])) ?></small>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="admin-side-stats">
        <?php foreach ($stats as [$label, $value, $href, $ic]): ?>
            <a class="card stat-card" href="<?= e(admin_url($href)) ?>">
                <span class="note-icon"><?= icon($ic) ?></span>
                <span><strong><?= $value ?></strong><span class="stat-label"><?= e($label) ?></span></span>
            </a>
        <?php endforeach; ?>
    </section>
</div>
<?php admin_footer(); ?>
