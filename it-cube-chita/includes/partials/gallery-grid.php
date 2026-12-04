<?php declare(strict_types=1); /** @var array $photos */ ?>
<div class="gallery-grid <?= e($gallery_class ?? '') ?>" data-lightbox>
    <?php foreach ($photos as $photo): ?>
        <a class="gallery-item" href="<?= e(upload_url($photo['image'])) ?>" data-caption="<?= e($photo['caption']) ?>" data-reveal>
            <img src="<?= e(upload_url($photo['image'])) ?>" alt="<?= e($photo['caption'] ?: 'Фото из жизни ИТ-Куба') ?>" loading="lazy">
            <?php if ($photo['caption']): ?><span class="gallery-caption"><?= e($photo['caption']) ?></span><?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>
