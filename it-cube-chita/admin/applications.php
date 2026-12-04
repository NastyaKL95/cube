<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_layout.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $back = 'applications.php?' . http_build_query(array_filter([
        'status' => $_POST['back_status'] ?? '',
        'q' => $_POST['back_q'] ?? '',
    ]));

    if (($_POST['action'] ?? '') === 'delete') {
        db_exec('DELETE FROM applications WHERE id = ?', [$id]);
        flash('Заявка удалена.');
    } else {
        $status = (string) ($_POST['status'] ?? 'new');
        if (!array_key_exists($status, APP_STATUSES)) {
            $status = 'new';
        }
        db_update('applications', $id, ['status' => $status, 'admin_note' => post_nullable('admin_note', 2000)]);
        flash('Заявка обновлена.');
    }
    redirect($back);
}

$status = (string) ($_GET['status'] ?? '');
$q = trim((string) ($_GET['q'] ?? ''));
$where = [];
$params = [];
if (array_key_exists($status, APP_STATUSES)) {
    $where[] = 'status = ?';
    $params[] = $status;
} else {
    $status = '';
}
if ($q !== '') {
    $where[] = '(name LIKE ? OR phone LIKE ? OR program LIKE ? OR message LIKE ?)';
    array_push($params, ...array_fill(0, 4, '%' . $q . '%'));
}
$sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

if (isset($_GET['export'])) {
    $rows = db_all('SELECT * FROM applications' . $sqlWhere . ' ORDER BY id DESC', $params);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="zayavki-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['№', 'Дата', 'Имя', 'Телефон', 'Направление', 'Комментарий', 'Статус', 'Заметка', 'Согласие на ПДн'], ';');
    foreach ($rows as $r) {
        $cells = [$r['id'], format_dt($r['created_at']), $r['name'], $r['phone'], $r['program'], $r['message'], APP_STATUSES[$r['status']] ?? $r['status'], $r['admin_note'], format_dt($r['consent_at'] ?? null)];
        // Prevent spreadsheet formula injection from user-submitted values.
        $cells = array_map(static fn($v): string => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v, $cells);
        fputcsv($out, $cells, ';');
    }
    fclose($out);
    exit;
}

$perPage = 25;
$total = (int) db_value('SELECT COUNT(*) FROM applications' . $sqlWhere, $params);
$pages = max(1, (int) ceil($total / $perPage));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$rows = db_all('SELECT * FROM applications' . $sqlWhere . ' ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage), $params);

$query = static fn(array $extra = []): string => http_build_query(array_filter(['status' => $status, 'q' => $q] + $extra));

admin_header('Заявки', 'applications');
?>
<div class="admin-head">
    <div>
        <span class="eyebrow">Форма на сайте</span>
        <h1>Заявки <span class="muted-count"><?= $total ?></span></h1>
    </div>
    <a class="btn btn-outline btn-sm" href="?<?= e($query(['export' => 1])) ?>">Скачать CSV</a>
</div>

<div class="toolbar">
    <div class="tabs">
        <a class="tab<?= $status === '' ? ' is-active' : '' ?>" href="?<?= e(http_build_query(array_filter(['q' => $q]))) ?>">Все</a>
        <?php foreach (APP_STATUSES as $key => $label): ?>
            <a class="tab<?= $status === $key ? ' is-active' : '' ?>" href="?<?= e(http_build_query(array_filter(['status' => $key, 'q' => $q]))) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <form class="search" method="get">
        <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Поиск по имени, телефону…">
    </form>
</div>

<?php if (!$rows): ?>
    <div class="card admin-panel"><p class="empty">Заявок не найдено.</p></div>
<?php else: ?>
    <div class="app-list">
        <?php foreach ($rows as $app): ?>
            <article class="card app-card status-<?= e($app['status']) ?>">
                <div class="app-main">
                    <div class="app-title">
                        <strong><?= e($app['name']) ?></strong>
                        <span class="status-pill status-<?= e($app['status']) ?>"><?= e(APP_STATUSES[$app['status']] ?? $app['status']) ?></span>
                    </div>
                    <div class="app-meta">
                        <a href="tel:<?= e(preg_replace('/[^\d+]/', '', $app['phone'])) ?>"><?= icon('phone') ?><?= e($app['phone']) ?></a>
                        <span><?= icon('model3d') ?><?= e($app['program'] ?? 'Не выбрано') ?></span>
                        <span><?= icon('clock') ?><?= e(format_dt($app['created_at'])) ?></span>
                        <?php if (!empty($app['consent_at'])): ?><span title="Согласие на обработку ПДн: <?= e(format_dt($app['consent_at'])) ?>"><?= icon('shield') ?>Согласие</span><?php endif; ?>
                        <span class="muted">№<?= (int) $app['id'] ?></span>
                    </div>
                    <?php if ($app['message']): ?><p class="app-message"><?= nl2br(e($app['message'])) ?></p><?php endif; ?>
                </div>
                <form class="app-form" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $app['id'] ?>">
                    <input type="hidden" name="back_status" value="<?= e($status) ?>">
                    <input type="hidden" name="back_q" value="<?= e($q) ?>">
                    <?= select_field('Статус', 'status', APP_STATUSES, $app['status']) ?>
                    <?= field('Заметка администратора', 'admin_note', $app['admin_note'], ['type' => 'textarea', 'rows' => 2, 'placeholder' => 'Например: перезвонить в пятницу']) ?>
                    <div class="row-actions">
                        <button class="btn btn-light btn-sm" type="submit">Сохранить</button>
                    </div>
                </form>
                <form class="app-delete" method="post" data-confirm="Удалить заявку безвозвратно?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $app['id'] ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="back_status" value="<?= e($status) ?>">
                    <input type="hidden" name="back_q" value="<?= e($q) ?>">
                    <button class="btn-link danger" type="submit">Удалить</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if ($pages > 1): ?>
        <nav class="pager">
            <?php for ($p = 1; $p <= $pages; $p++): ?>
                <a class="tab<?= $p === $page ? ' is-active' : '' ?>" href="?<?= e($query(['page' => $p])) ?>"><?= $p ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?php admin_footer(); ?>
