<?php
declare(strict_types=1);
$current = 'about';
$page_title = 'Фотогалерея — ИТ-Куб Чита';
$page_description = 'Фотографии занятий, хакатонов и мероприятий центра «ИТ-Куб» в Чите.';
require __DIR__ . '/includes/header.php';
$photos = get_gallery();
?>

<section class="page-hero">
    <div class="container">
        <div class="page-hero-panel" data-reveal>
            <span class="eyebrow">Фотогалерея</span>
            <h1>Как проходят <span class="text-gradient">занятия</span></h1>
            <p class="lede">Занятия, хакатоны, мастер-классы и проекты учеников.</p>
        </div>
    </div>
</section>

<section class="section section-tight">
    <div class="container">
        <?php if (!$photos): ?>
            <div class="card empty-state" data-reveal>
                <span class="note-icon"><?= icon('image') ?></span>
                <div>
                    <h2>Фотографии скоро появятся</h2>
                    <p>Больше фото и видео с занятий — в нашем сообществе ВКонтакте.</p>
                </div>
                <?php if (!empty($config['vk_url'])): ?>
                    <a class="btn btn-light btn-sm" href="<?= e($config['vk_url']) ?>" target="_blank" rel="noopener"><?= icon('vk') ?>Перейти ВКонтакте</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php require __DIR__ . '/includes/partials/gallery-grid.php'; ?>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
