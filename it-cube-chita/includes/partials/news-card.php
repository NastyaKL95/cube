<?php declare(strict_types=1); /** @var array $n */ ?>
<a class="card news-card" href="<?= e($config['base']) ?>/news.php?id=<?= (int) $n['id'] ?>" data-reveal>
    <div class="news-card-media">
        <?php if ($n['image']): ?>
            <img src="<?= e(upload_url($n['image'])) ?>" alt="" loading="lazy">
        <?php else: ?>
            <span class="news-card-placeholder"><?= logo_mark() ?></span>
        <?php endif; ?>
    </div>
    <div class="news-card-body">
        <time class="news-date" datetime="<?= e($n['published_at']) ?>"><?= e(format_date_ru($n['published_at'])) ?></time>
        <h3><?= e($n['title']) ?></h3>
        <?php if ($n['excerpt']): ?><p><?= e($n['excerpt']) ?></p><?php endif; ?>
    </div>
</a>
