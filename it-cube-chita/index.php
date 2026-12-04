<?php
declare(strict_types=1);
$current = 'home';
$page_title = 'ИТ-Куб Чита — Центр цифрового образования детей';
$page_description = 'Официальный сайт ИТ-Куб Чита: направления обучения, расписание занятий, хакатоны, мастер-классы и запись в группы.';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-inner">
        <div class="hero-copy" data-reveal>
            <div class="hero-brand">ИТ-КУБ <span>ЧИТА</span></div>
            <h1>Практикуем IT-навыки и создаём будущее вместе</h1>
            <p>Центр цифрового образования детей на базе гимназии №21: профориентация, грамотность и креативное мышление.</p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="<?= e($config['base']) ?>/schedule.php">Смотреть расписание</a>
                <a class="btn btn-ghost" href="<?= e($config['base']) ?>/contacts.php#apply">Подать заявку</a>
            </div>
        </div>
        <div class="hero-visual" data-reveal aria-hidden="true">
            <div class="hero-stage">
                <div class="hero-ring"></div>
                <div class="hero-ring hero-ring-2"></div>
                <div class="mascot">
                    <div class="mascot-core">
                        <div class="mascot-face">
                            <div class="mascot-eye"></div>
                            <div class="mascot-eye"></div>
                        </div>
                        <div class="mascot-mouth"></div>
                        <div class="mascot-laptop"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head" data-reveal>
            <span class="eyebrow">Миссия центра</span>
            <h2>Школьникам — актуальные IT-навыки в практике</h2>
            <p>Помогаем осваивать технологии, находить свой интерес в IT и уверенно решать задачи будущего.</p>
        </div>
        <div class="mission-layout">
            <div class="mission-copy" data-reveal>
                <h2 class="block-title">Чем занимается ИТ-Куб Чита</h2>
                <p>Задача центра — дать школьникам возможность в практико-ориентированной форме осваивать актуальные IT-навыки, помогать с профориентацией, развивать математическую и информационную грамотность, критическое и креативное мышление.</p>
                <p>Площадка работает по адресу <?= e($config['address']) ?> и входит в сеть центров цифрового образования детей «ИТ-Куб» в рамках национального проекта «Образование».</p>
            </div>
            <div class="stat-stack" data-reveal>
                <div class="stat">
                    <strong>От 7 лет</strong>
                    <span>Программы для разных возрастов и уровней подготовки</span>
                </div>
                <div class="stat" style="background:linear-gradient(145deg,#075f7a,#19b7c8);">
                    <strong>6+ направлений</strong>
                    <span>От алгоритмики и роботов до VR, Python и мобильной разработки</span>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section" style="padding-top:0;">
    <div class="container">
        <div class="section-head" data-reveal>
            <span class="eyebrow">События</span>
            <h2>Не только занятия — живая IT-среда</h2>
            <p>Мероприятия, которые расширяют кругозор и дают опыт командной работы.</p>
        </div>
        <div class="events-rail">
            <?php foreach ($events as $index => $event): ?>
                <article class="event-row" data-reveal>
                    <div class="event-index">0<?= $index + 1 ?></div>
                    <div>
                        <h3><?= e($event['title']) ?></h3>
                        <p><?= e($event['text']) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" style="padding-top:0;">
    <div class="container">
        <div class="section-head" data-reveal>
            <span class="eyebrow">Направления</span>
            <h2>Чему можно научиться</h2>
            <p>Образовательные программы разработаны вместе с партнёрами — лидерами IT-рынка.</p>
        </div>
        <div class="programs-list">
            <?php foreach (array_slice($programs, 0, 6) as $program): ?>
                <a class="program-row" href="<?= e($config['base']) ?>/programs.php#<?= e($program['id']) ?>" data-reveal style="--accent: <?= e($program['accent']) ?>;">
                    <span class="program-accent" aria-hidden="true"></span>
                    <div>
                        <h3><?= e($program['title']) ?></h3>
                        <p><?= e($program['short']) ?></p>
                    </div>
                    <?php if (!empty($program['partner'])): ?>
                        <div class="program-partner"><?= e($program['partner']) ?></div>
                    <?php else: ?>
                        <div class="program-partner">ИТ-Куб</div>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="section-actions" data-reveal>
            <a class="btn btn-ghost" href="<?= e($config['base']) ?>/programs.php">Все направления</a>
        </div>
    </div>
</section>

<section class="section" style="padding-top:0;">
    <div class="container">
        <div class="cta-band" data-reveal>
            <div>
                <h2>Группы уже формируются</h2>
                <p>Смотрите актуальное расписание и подавайте заявку, пока есть места.</p>
            </div>
            <div class="hero-actions">
                <a class="btn btn-primary" href="<?= e($config['base']) ?>/schedule.php">Расписание</a>
                <a class="btn btn-ghost" href="<?= e($config['phone_href']) ?>">Позвонить</a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
