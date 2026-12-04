<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
$current = $current ?? 'home';
$page_title = $page_title ?? $config['site_name'];
$page_description = $page_description ?? 'Центр цифрового образования детей «ИТ-Куб» в Чите. Практико-ориентированное освоение IT-навыков, профориентация и современные технологии.';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#07060d">
    <title><?= e($page_title) ?></title>
    <meta name="description" content="<?= e($page_description) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Onest:wght@300;400;500;600;700&family=Unbounded:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="icon" href="<?= e($config['base']) ?>/assets/img/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e($config['base']) ?>/assets/css/style.css">
    <?= theme_boot_script() ?>
</head>
<body>
    <div class="bg-glow" aria-hidden="true"></div>
    <header class="site-header" id="top">
        <div class="container header-inner">
            <a class="logo" href="<?= e($config['base']) ?>/index.php" aria-label="<?= e($config['site_name']) ?>">
                <?= logo_mark() ?>
                <span class="logo-text">
                    <strong>ИТ-КУБ</strong>
                    <small>Чита</small>
                </span>
            </a>
            <nav class="site-nav" id="site-nav">
                <a class="nav-link<?= is_active('home', $current) ?>" href="<?= e($config['base']) ?>/index.php">Главная</a>
                <a class="nav-link<?= is_active('about', $current) ?>" href="<?= e($config['base']) ?>/about.php">О проекте</a>
                <a class="nav-link<?= is_active('programs', $current) ?>" href="<?= e($config['base']) ?>/programs.php">Направления</a>
                <a class="nav-link<?= is_active('schedule', $current) ?>" href="<?= e($config['base']) ?>/schedule.php">Расписание</a>
                <a class="nav-link<?= is_active('contacts', $current) ?>" href="<?= e($config['base']) ?>/contacts.php">Контакты</a>
                <a class="btn btn-light btn-sm nav-cta-mobile" href="<?= e($config['base']) ?>/contacts.php#apply">Записаться</a>
            </nav>
            <div class="header-actions">
                <?= theme_toggle() ?>
                <a class="btn btn-light btn-sm nav-cta" href="<?= e($config['base']) ?>/contacts.php#apply">Записаться</a>
                <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Открыть меню">
                    <span></span><span></span>
                </button>
            </div>
        </div>
    </header>
    <main>
