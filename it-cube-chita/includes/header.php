<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
$current = $current ?? 'home';
$page_title = $page_title ?? $config['site_name'];
$page_description = $page_description ?? 'Центр цифрового образования детей «IT-Куб» в Чите. Практико-ориентированное освоение IT-навыков, профориентация и современные технологии.';
$page_image = $page_image ?? 'assets/img/og-image.png';
$page_type = $page_type ?? 'website';
$canonical = $canonical ?? site_url(ltrim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/'));
$og_image = preg_match('#^https?://#', $page_image) ? $page_image : site_url($page_image);
$has_teachers = (bool) db_value('SELECT COUNT(*) FROM teachers WHERE is_active = 1');
$nav = [
    'about' => ['О центре', 'about.php'],
    'programs' => ['Направления', 'programs.php'],
    'schedule' => ['Расписание', 'schedule.php'],
    'teachers' => ['Педагоги', 'teachers.php'],
    'news' => ['Новости', 'news.php'],
    'contacts' => ['Контакты', 'contacts.php'],
];
if (!$has_teachers) {
    unset($nav['teachers']);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#070a1e">
    <title><?= e($page_title) ?></title>
    <meta name="description" content="<?= e($page_description) ?>">
<?php if (!empty($noindex)): ?>
    <meta name="robots" content="noindex">
<?php endif; ?>
    <link rel="canonical" href="<?= e($canonical) ?>">
    <meta property="og:type" content="<?= e($page_type) ?>">
    <meta property="og:site_name" content="<?= e($config['site_name']) ?>">
    <meta property="og:locale" content="ru_RU">
    <meta property="og:title" content="<?= e($page_title) ?>">
    <meta property="og:description" content="<?= e($page_description) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:image" content="<?= e($og_image) ?>">
    <meta property="og:image:alt" content="<?= e($config['site_name']) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="<?= e($og_image) ?>">
    <link rel="preload" href="<?= e($config['base']) ?>/assets/fonts/onest-cyrillic.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="<?= e($config['base']) ?>/assets/fonts/unbounded-cyrillic.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e($config['base']) ?>/assets/css/fonts.css">
    <link rel="icon" href="<?= e($config['base']) ?>/assets/img/favicon-48.png" sizes="48x48" type="image/png">
    <link rel="icon" href="<?= e($config['base']) ?>/assets/img/icon-512.png" sizes="512x512" type="image/png">
    <link rel="apple-touch-icon" href="<?= e($config['base']) ?>/assets/img/apple-touch-icon.png">
    <link rel="manifest" href="<?= e($config['base']) ?>/site.webmanifest">
    <link rel="stylesheet" href="<?= e($config['base']) ?>/assets/css/style.css">
    <?= theme_boot_script() ?>
<?php if (!empty($json_ld)): ?>
    <script type="application/ld+json"><?= json_encode($json_ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>
</head>
<body>
    <a class="skip-link" href="#main">Перейти к содержимому</a>
    <div class="bg-glow" aria-hidden="true"></div>
    <header class="site-header" id="top">
        <div class="container header-inner">
            <a class="logo" href="<?= e($config['base']) ?>/index.php" aria-label="<?= e($config['site_name']) ?> — на главную">
                <?= logo_mark() ?>
                <span class="logo-text">
                    <strong>IT-КУБ</strong>
                    <small>Чита</small>
                </span>
            </a>
            <nav class="site-nav" id="site-nav" aria-label="Основное меню">
                <a class="nav-link nav-home<?= is_active('home', $current) ?>" href="<?= e($config['base']) ?>/index.php">Главная</a>
                <?php foreach ($nav as $key => [$label, $href]): ?>
                    <a class="nav-link<?= is_active($key, $current) ?>" href="<?= e($config['base'] . '/' . $href) ?>"<?= $key === $current ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
                <a class="btn btn-light btn-sm nav-cta-mobile" href="<?= e($config['base']) ?>/contacts.php#apply">Записаться</a>
            </nav>
            <div class="header-actions">
                <?= theme_toggle() ?>
                <a class="btn btn-glow btn-sm nav-cta" href="<?= e($config['base']) ?>/contacts.php#apply">Записаться</a>
                <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Открыть меню">
                    <span></span><span></span>
                </button>
            </div>
        </div>
    </header>
    <main id="main">
