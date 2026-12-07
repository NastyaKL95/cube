<?php
declare(strict_types=1);
http_response_code(404);
$current = '';
$page_title = 'Страница не найдена — IT-Куб Чита';
$noindex = true;
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <div class="page-hero-panel not-found">
            <div class="not-found-copy">
                <span class="eyebrow">Ошибка 404</span>
                <h1>Кубик не нашёл <span class="text-gradient">эту страницу</span></h1>
                <p class="lede">Возможно, ссылка устарела или в адресе опечатка. Начните с главной или загляните в направления и расписание.</p>
                <div class="hero-actions">
                    <a class="btn btn-glow" href="<?= e($config['base']) ?>/index.php">На главную <?= icon('arrow') ?></a>
                    <a class="btn btn-ghost" href="<?= e($config['base']) ?>/programs.php">Направления</a>
                    <a class="btn btn-ghost" href="<?= e($config['base']) ?>/schedule.php">Расписание</a>
                </div>
            </div>
            <img class="not-found-robot" src="<?= e($config['base']) ?>/assets/img/robot-kubik.webp" width="700" height="970" alt="">
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
