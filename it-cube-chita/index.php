<?php
declare(strict_types=1);
$current = 'home';
$page_title = 'ИТ-Куб Чита — Центр цифрового образования детей';
$page_description = 'Официальный сайт ИТ-Куб Чита: направления обучения, расписание занятий, хакатоны, мастер-классы и запись в группы.';
require_once __DIR__ . '/includes/config.php';
$canonical = site_url();
$json_ld = [
    '@context' => 'https://schema.org',
    '@type' => 'EducationalOrganization',
    'name' => $config['site_name'],
    'description' => $page_description,
    'url' => site_url(),
    'logo' => site_url('assets/img/favicon.svg'),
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
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container">
        <div class="hero-panel">
            <div class="hero-copy" data-reveal>
                <span class="pill"><span class="pill-dot"></span>Набор в группы открыт</span>
                <h1>Превращаем интерес к&nbsp;IT в&nbsp;<span class="text-gradient">реальные навыки</span></h1>
                <p class="hero-lede">Центр цифрового образования детей в Чите: программирование, роботы, VR и искусственный интеллект — на практике, с наставниками.</p>
                <div class="hero-actions">
                    <a class="btn btn-light" href="<?= e($config['base']) ?>/contacts.php#apply">Записаться на занятия</a>
                    <a class="btn btn-outline" href="<?= e($config['base']) ?>/schedule.php">Расписание</a>
                </div>
            </div>

            <div class="hero-visual" aria-hidden="true">
                <div class="cube-scene">
                    <div class="cube">
                        <span class="face face-front"></span>
                        <span class="face face-back"></span>
                        <span class="face face-right"></span>
                        <span class="face face-left"></span>
                        <span class="face face-top"></span>
                        <span class="face face-bottom"></span>
                        <div class="cube cube-core">
                            <span class="face face-front"></span>
                            <span class="face face-back"></span>
                            <span class="face face-right"></span>
                            <span class="face face-left"></span>
                            <span class="face face-top"></span>
                            <span class="face face-bottom"></span>
                        </div>
                    </div>
                    <span class="sat sat-1"></span>
                    <span class="sat sat-2"></span>
                    <span class="sat sat-3"></span>
                </div>
                <div class="float-card float-card-1">
                    <?= icon('algo') ?>
                    <span>Python · Java · C#</span>
                </div>
                <div class="float-card float-card-2">
                    <?= icon('robot') ?>
                    <span>Роботы и VR</span>
                </div>
            </div>

            <dl class="hero-stats" data-reveal>
                <div><dt>от 7 лет</dt><dd>возраст учеников</dd></div>
                <div><dt>10</dt><dd>курсов в расписании</dd></div>
                <div><dt>7+</dt><dd>партнёров — лидеров IT</dd></div>
            </dl>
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

<section class="section">
    <div class="container split">
        <div class="section-head" data-reveal>
            <span class="eyebrow">О центре</span>
            <h2>IT-навыки — в&nbsp;практике, а не в&nbsp;теории</h2>
        </div>
        <div class="split-text" data-reveal>
            <p>Задача центра — дать школьникам возможность в практико-ориентированной форме осваивать актуальные IT-навыки, помогать с профориентацией, развивать математическую и информационную грамотность, критическое и креативное мышление.</p>
            <p>Площадка работает на базе гимназии №21 по адресу <?= e($config['address']) ?> и входит в сеть «ИТ-Куб» национального проекта «Образование».</p>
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
                    <span class="tile-partner"><?= e($program['partner'] ?? 'ИТ-Куб') ?></span>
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
