<?php
declare(strict_types=1);

function admin_header(string $title, string $active = '', bool $bare = false): void
{
    global $config;
    $admin = current_admin();
    $newCount = $admin ? (int) db_value("SELECT COUNT(*) FROM applications WHERE status = 'new'") : 0;
    $nav = [
        'index' => ['Обзор', 'index.php', 'layers'],
        'applications' => ['Заявки', 'applications.php', 'mail'],
        'programs' => ['Направления', 'programs.php', 'model3d'],
        'schedule' => ['Расписание', 'schedule.php', 'clock'],
        'events' => ['События', 'events.php', 'zap'],
        'news' => ['Новости', 'news.php', 'news'],
        'gallery' => ['Фотогалерея', 'gallery.php', 'image'],
        'teachers' => ['Педагоги', 'teachers.php', 'users'],
        'faq' => ['Вопросы', 'faq.php', 'help'],
        'settings' => ['Настройки', 'settings.php', 'shield'],
    ];
    ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#070a1e">
    <title><?= e($title) ?> — Админ-панель IT-Куб</title>
    <link rel="stylesheet" href="<?= e($config['base']) ?>/assets/css/fonts.css">
    <link rel="icon" href="<?= e($config['base']) ?>/assets/img/favicon-48.png" sizes="48x48" type="image/png">
    <link rel="icon" href="<?= e($config['base']) ?>/assets/img/icon-512.png" sizes="512x512" type="image/png">
    <link rel="apple-touch-icon" href="<?= e($config['base']) ?>/assets/img/apple-touch-icon.png">
    <link rel="stylesheet" href="<?= e($config['base']) ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= e($config['base']) ?>/assets/css/admin.css">
    <?= theme_boot_script() ?>
</head>
<body class="admin<?= $bare ? ' admin-bare' : '' ?>">
    <div class="bg-glow" aria-hidden="true"></div>
    <?php if (!$bare && $admin): ?>
    <aside class="admin-sidebar" id="admin-sidebar">
        <a class="logo" href="<?= e(admin_url('index.php')) ?>">
            <?= logo_mark() ?>
            <span class="logo-text"><strong>IT-КУБ</strong><small>Админка</small></span>
        </a>
        <nav class="admin-nav">
            <?php foreach ($nav as $key => [$label, $href, $ic]): ?>
                <a class="admin-nav-link<?= $key === $active ? ' is-active' : '' ?>" href="<?= e(admin_url($href)) ?>">
                    <?= icon($ic) ?><span><?= e($label) ?></span>
                    <?php if ($key === 'applications' && $newCount > 0): ?><b class="badge"><?= $newCount ?></b><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="admin-sidebar-foot">
            <button class="theme-toggle-row" type="button" data-theme-toggle><?= icon('sun', 'icon icon-sun') ?><?= icon('moon', 'icon icon-moon') ?><span class="label-dark">Светлая тема</span><span class="label-light">Тёмная тема</span></button>
            <a class="admin-nav-link" href="<?= e($config['base']) ?>/index.php" target="_blank" rel="noopener"><?= icon('arrow') ?><span>Открыть сайт</span></a>
            <form method="post" action="<?= e(admin_url('logout.php')) ?>">
                <?= csrf_field() ?>
                <button class="admin-nav-link" type="submit"><?= icon('users') ?><span>Выйти (<?= e($admin['login']) ?>)</span></button>
            </form>
        </div>
    </aside>
    <button class="admin-menu-toggle" type="button" aria-controls="admin-sidebar" aria-expanded="false" aria-label="Меню"><span></span><span></span></button>
    <?php else: ?>
    <?= theme_toggle() ?>
    <?php endif; ?>
    <main class="admin-main">
        <?php foreach (take_flashes() as $flash): ?>
            <div class="form-alert is-<?= e($flash['type']) ?>"><?= icon($flash['type'] === 'success' ? 'check' : 'info') ?><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
    <?php
}

function admin_footer(): void
{
    ?>
    </main>
    <script>
    (() => {
      const t = document.querySelector('.admin-menu-toggle');
      const s = document.getElementById('admin-sidebar');
      if (t && s) t.addEventListener('click', () => {
        const open = s.classList.toggle('is-open');
        t.setAttribute('aria-expanded', String(open));
      });
      document.querySelectorAll('form[data-confirm]').forEach((f) => {
        f.addEventListener('submit', (e) => { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
      });
    })();
    </script>
</body>
</html>
    <?php
}
