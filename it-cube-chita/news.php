<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';

$current = 'news';
$item = null;
if (isset($_GET['id'])) {
    $item = db_one('SELECT * FROM news WHERE id = ? AND is_active = 1', [(int) $_GET['id']]);
    if ($item === null) {
        http_response_code(404);
    }
}

if ($item) {
    $page_title = $item['title'] . ' — IT-Куб Чита';
    $page_description = $item['excerpt'] ?: text_limit(preg_replace('/\s+/', ' ', $item['body']), 180);
    $page_type = 'article';
    $canonical = site_url('news.php?id=' . (int) $item['id']);
    if ($item['image']) {
        $page_image = $item['image'];
    }
} else {
    $page_title = 'Новости — IT-Куб Чита';
    $page_description = 'Новости и анонсы центра «IT-Куб» в Чите: наборы в группы, хакатоны, мастер-классы и достижения учеников.';
    $canonical = site_url('news.php');
}

$perPage = 9;
$total = (int) db_value('SELECT COUNT(*) FROM news WHERE is_active = 1');
$pages = max(1, (int) ceil($total / $perPage));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));

require __DIR__ . '/includes/header.php';
?>

<?php if ($item): ?>
<section class="page-hero">
    <div class="container">
        <a class="back-link-site" href="<?= e($config['base']) ?>/news.php">← Все новости</a>
    </div>
</section>
<section class="section section-tight">
    <div class="container">
        <article class="news-article" data-reveal>
            <header>
                <time class="news-date" datetime="<?= e($item['published_at']) ?>"><?= icon('calendar') ?><?= e(format_date_ru($item['published_at'])) ?></time>
                <h1><?= e($item['title']) ?></h1>
                <?php if ($item['excerpt']): ?><p class="lede"><?= e($item['excerpt']) ?></p><?php endif; ?>
            </header>
            <?php if ($item['image']): ?>
                <img class="news-cover" src="<?= e(upload_url($item['image'])) ?>" alt="<?= e($item['title']) ?>">
            <?php endif; ?>
            <div class="prose prose-plain"><?= paragraphs($item['body']) ?></div>
        </article>
    </div>
</section>
<?php elseif (isset($_GET['id'])): ?>
<section class="page-hero">
    <div class="container">
        <div class="page-hero-panel page-hero-compact">
            <h1>Новость не найдена</h1>
            <p class="lede">Возможно, она была удалена. <a class="link-arrow" href="<?= e($config['base']) ?>/news.php">Все новости <?= icon('arrow') ?></a></p>
        </div>
    </div>
</section>
<?php else: ?>
<section class="page-hero">
    <div class="container">
        <div class="page-hero-panel" data-reveal>
            <span class="eyebrow">Новости</span>
            <h1>Жизнь <span class="text-gradient">IT-Куба</span></h1>
            <p class="lede">Наборы в группы, хакатоны, мастер-классы и успехи наших учеников.</p>
        </div>
    </div>
</section>
<section class="section section-tight">
    <div class="container">
        <?php $list = get_news($perPage, ($page - 1) * $perPage); ?>
        <?php if (!$list): ?>
            <div class="card empty-state" data-reveal>
                <span class="note-icon"><?= icon('news') ?></span>
                <div>
                    <h2>Скоро здесь появятся новости</h2>
                    <p>А пока следите за жизнью центра в нашем сообществе ВКонтакте.</p>
                </div>
                <?php if (!empty($config['vk_url'])): ?>
                    <a class="btn btn-light btn-sm" href="<?= e($config['vk_url']) ?>" target="_blank" rel="noopener"><?= icon('vk') ?>Перейти ВКонтакте</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="news-grid">
                <?php foreach ($list as $n): ?>
                    <?php require __DIR__ . '/includes/partials/news-card.php'; ?>
                <?php endforeach; ?>
            </div>
            <?php if ($pages > 1): ?>
                <nav class="site-pager" aria-label="Страницы">
                    <?php for ($p = 1; $p <= $pages; $p++): ?>
                        <a class="<?= $p === $page ? 'is-active' : '' ?>" href="?page=<?= $p ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>><?= $p ?></a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
