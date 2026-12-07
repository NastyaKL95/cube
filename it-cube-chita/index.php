<?php
declare(strict_types=1);
$current = 'home';
$page_title = 'IT-Куб Чита — Центр цифрового образования детей';
$page_description = 'Официальный сайт IT-Куб Чита: направления обучения, расписание занятий, хакатоны, мастер-классы и запись в группы.';
require_once __DIR__ . '/includes/config.php';
$canonical = site_url();
$json_ld = [
    '@context' => 'https://schema.org',
    '@type' => 'EducationalOrganization',
    'name' => $config['site_name'],
    'description' => $page_description,
    'url' => site_url(),
    'logo' => site_url('assets/img/icon-512.png'),
    'image' => site_url('assets/img/og-image.png'),
    'telephone' => $config['phone'],
    'email' => $config['email'],
    'address' => [
        '@type' => 'PostalAddress',
        'streetAddress' => $config['address'],
        'addressLocality' => 'Чита',
        'addressCountry' => 'RU',
    ],
    'parentOrganization' => ['@type' => 'Organization', 'name' => $config['org_name'] ?? ''],
    'sameAs' => array_values(array_filter([$config['vk_url'] ?? ''])),
];
$latest_news = get_news(3);
$latest_photos = get_gallery(5);
$faq = get_faq();
$by_id = array_column($programs, null, 'id');
$hero_programs = array_values(array_filter(array_map(static fn ($id) => $by_id[$id] ?? null, ['robots', 'python', 'vrar'])));
if (count($hero_programs) < 3) {
    $hero_programs = array_slice($programs, 0, 3);
}
require_once __DIR__ . '/includes/scene.php';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container">
        <div class="hero-scene">
            <?= hero_scene() ?>
            <div class="hero-grid">
                <div class="hero-copy">
                    <span class="pill"><span class="pill-dot"></span>Набор в группы открыт</span>
                    <h1>Превращаем интерес к&nbsp;IT в&nbsp;<span class="text-gradient">реальные навыки</span></h1>
                    <p class="hero-lede">Центр цифрового образования детей в Чите: программирование, роботы, VR и искусственный интеллект — на практике, с наставниками.</p>
                    <div class="hero-actions">
                        <a class="btn btn-glow" href="<?= e($config['base']) ?>/contacts.php#apply">Записаться на занятия <?= icon('arrow') ?></a>
                        <a class="btn btn-ghost" href="<?= e($config['base']) ?>/schedule.php"><span class="btn-ghost-icon"><?= icon('calendar') ?></span>Расписание</a>
                    </div>
                    <dl class="hero-stats">
                        <div><dt>от 7 лет</dt><dd>возраст учеников</dd></div>
                        <div><dt>10</dt><dd>курсов в расписании</dd></div>
                        <div><dt>7+</dt><dd>партнёров — лидеров IT</dd></div>
                    </dl>
                </div>

                <div class="hero-stage" aria-hidden="true">
                    <div class="stage-float">
                        <div class="robot-wrap">
                            <div class="logo-cube">
                                <div class="logo-cube-body">
                                    <span class="lc-face lc-front"></span><span class="lc-face lc-back"></span>
                                    <span class="lc-face lc-right"></span><span class="lc-face lc-left"></span>
                                    <span class="lc-face lc-top"></span><span class="lc-face lc-bottom"></span>
                                </div>
                            </div>
                            <img class="robot" src="<?= e($config['base']) ?>/assets/img/robot-kubik.webp" width="700" height="970" alt="">
                        </div>
                        <?= hero_island() ?>
                    </div>
                </div>

                <nav class="hero-cards" aria-label="Популярные направления">
                    <?php foreach ($hero_programs as $program): ?>
                        <a class="glass-card" href="<?= e($config['base']) ?>/programs.php#<?= e($program['id']) ?>" style="--accent: <?= e($program['accent']) ?>;">
                            <span class="glass-card-icon"><?= icon($program['icon']) ?></span>
                            <span class="glass-card-text"><strong><?= e($program['title']) ?></strong><small><?= e($program['short']) ?></small></span>
                            <span class="glass-card-arrow"><?= icon('arrow') ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>

            <a class="scroll-hint" href="#about"><span class="scroll-mouse" aria-hidden="true"></span>Листайте</a>
        </div>
    </div>
</section>

<div class="marquee" aria-label="Партнёры программ">
    <div class="marquee-track">
        <?php for ($i = 0; $i < 2; $i++): ?>
            <?php foreach ($partners as $partner): ?>
                <span<?= $i ? ' aria-hidden="true"' : '' ?>><?= e($partner) ?></span>
            <?php endforeach; ?>
        <?php endfor; ?>
    </div>
</div>

<section class="section" id="about">
    <div class="container split">
        <div class="section-head" data-reveal>
            <span class="eyebrow">О центре</span>
            <h2>IT-навыки — в&nbsp;практике, а не в&nbsp;теории</h2>
        </div>
        <div class="split-text" data-reveal>
            <p>Задача центра — дать школьникам возможность в практико-ориентированной форме осваивать актуальные IT-навыки, помогать с профориентацией, развивать математическую и информационную грамотность, критическое и креативное мышление.</p>
            <p>Площадка работает на базе гимназии №21 по адресу <?= e($config['address']) ?> и входит в сеть «IT-Куб» национального проекта «Образование».</p>
            <a class="link-arrow" href="<?= e($config['base']) ?>/about.php">Подробнее о проекте <?= icon('arrow') ?></a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head section-head-row" data-reveal>
            <div>
                <span class="eyebrow">Направления</span>
                <h2>Чему можно научиться</h2>
            </div>
            <a class="btn btn-outline btn-sm" href="<?= e($config['base']) ?>/programs.php">Все направления</a>
        </div>
        <div class="bento">
            <?php foreach ($programs as $program): ?>
                <a class="card program-tile" href="<?= e($config['base']) ?>/programs.php#<?= e($program['id']) ?>" data-reveal style="--accent: <?= e($program['accent']) ?>;">
                    <span class="tile-icon"><?= icon($program['icon']) ?></span>
                    <span class="tile-partner"><?= e($program['partner'] ?? 'IT-Куб') ?></span>
                    <h3><?= e($program['title']) ?></h3>
                    <p><?= e($program['short']) ?></p>
                    <span class="tile-arrow"><?= icon('arrow') ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head" data-reveal>
            <span class="eyebrow">События</span>
            <h2>Не только занятия — живая IT-среда</h2>
        </div>
        <div class="events-grid">
            <?php foreach ($events as $index => $event): ?>
                <article class="card event-card" data-reveal>
                    <div class="event-top">
                        <span class="event-icon"><?= icon($event['icon']) ?></span>
                        <span class="event-index">0<?= $index + 1 ?></span>
                    </div>
                    <h3><?= e($event['title']) ?></h3>
                    <p><?= e($event['text']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ($latest_news): ?>
<section class="section">
    <div class="container">
        <div class="section-head section-head-row" data-reveal>
            <div>
                <span class="eyebrow">Новости</span>
                <h2>Что происходит в центре</h2>
            </div>
            <a class="btn btn-outline btn-sm" href="<?= e($config['base']) ?>/news.php">Все новости</a>
        </div>
        <div class="news-grid">
            <?php foreach ($latest_news as $n): ?>
                <?php require __DIR__ . '/includes/partials/news-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($latest_photos): ?>
<section class="section">
    <div class="container">
        <div class="section-head section-head-row" data-reveal>
            <div>
                <span class="eyebrow">Жизнь центра</span>
                <h2>Как это выглядит</h2>
            </div>
            <a class="btn btn-outline btn-sm" href="<?= e($config['base']) ?>/gallery.php">Вся галерея</a>
        </div>
        <?php $photos = $latest_photos; $gallery_class = 'gallery-preview'; require __DIR__ . '/includes/partials/gallery-grid.php'; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($faq): ?>
<section class="section" id="faq">
    <div class="container split">
        <div class="section-head" data-reveal>
            <span class="eyebrow">Вопросы</span>
            <h2>Частые вопросы родителей</h2>
            <p class="section-note">Не нашли ответ? Позвоните <a href="<?= e($config['phone_href']) ?>"><?= e($config['phone']) ?></a><?php if (!empty($config['vk_url'])): ?> или напишите нам <a href="<?= e($config['vk_url']) ?>" target="_blank" rel="noopener">ВКонтакте</a><?php endif; ?>.</p>
        </div>
        <div class="faq-list" data-reveal>
            <?php foreach ($faq as $i => $q): ?>
                <details class="faq-item"<?= $i === 0 ? ' open' : '' ?>>
                    <summary><?= e($q['question']) ?><span class="faq-plus" aria-hidden="true"></span></summary>
                    <div class="faq-answer"><?= paragraphs($q['answer']) ?></div>
                </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="container">
        <div class="cta-band" data-reveal>
            <div class="cta-copy">
                <h2>Группы уже формируются</h2>
                <p>Смотрите актуальное расписание и подавайте заявку, пока есть свободные места.</p>
            </div>
            <div class="hero-actions">
                <a class="btn btn-light" href="<?= e($config['base']) ?>/contacts.php#apply">Оставить заявку</a>
                <a class="btn btn-outline" href="<?= e($config['phone_href']) ?>"><?= icon('phone') ?><?= e($config['phone']) ?></a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
