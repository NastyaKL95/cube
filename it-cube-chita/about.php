<?php
declare(strict_types=1);
$current = 'about';
$page_title = 'О проекте — IT-Куб Чита';
$page_description = 'О проекте IT-Куб Чита: национальный проект «Образование», цифровая образовательная среда и центр цифрового образования детей.';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <div class="page-hero-panel" data-reveal>
            <span class="eyebrow">О проекте</span>
            <h1>Точка притяжения для будущих <span class="text-gradient">IT-специалистов</span></h1>
            <p class="lede">Инновационная площадка дополнительного образования детей, направленная на развитие знаний и навыков в области программирования.</p>
        </div>
    </div>
</section>

<section class="section">
    <div class="container two-cards">
        <article class="card text-card" data-reveal>
            <span class="card-num">01</span>
            <h2>Задача центра в Чите</h2>
            <p>Дать школьникам возможность в практико-ориентированной форме осваивать актуальные IT-навыки, помогать с профориентацией, развивать математическую и информационную грамотность, критическое и креативное мышление.</p>
            <p>В центре проводят хакатоны, мастер-классы и воркшопы, знакомят с технологиями искусственного интеллекта и вопросами цифровой безопасности.</p>
            <p>Площадка работает на базе МБОУ «Гимназия №21» по адресу <?= e($config['address']) ?>.</p>
        </article>
        <article class="card text-card" data-reveal>
            <span class="card-num">02</span>
            <h2>Национальный проект «Образование»</h2>
            <p>Инициатива направлена на глобальную конкурентоспособность российского образования и воспитание гармонично развитой личности.</p>
            <p>Ключевые направления: обновление содержания, современная инфраструктура, подготовка кадров и эффективные механизмы управления сферой образования.</p>
        </article>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head" data-reveal>
            <span class="eyebrow">Три опоры</span>
            <h2>Как устроены центры «IT-Куб»</h2>
        </div>
        <div class="pillars">
            <article class="card pillar" data-reveal style="--accent:#3b82f6;">
                <span class="tile-icon"><?= icon('model3d') ?></span>
                <h3>Инфраструктура</h3>
                <p>Высокотехнологичное оборудование и современные пространства, куда хочется возвращаться.</p>
            </article>
            <article class="card pillar" data-reveal style="--accent:#a855f7;">
                <span class="tile-icon"><?= icon('layers') ?></span>
                <h3>Содержание</h3>
                <p>Программы вместе с партнёрами — лидерами рынка, актуальные методики и онлайн-курсы.</p>
            </article>
            <article class="card pillar" data-reveal style="--accent:#ec4899;">
                <span class="tile-icon"><?= icon('users') ?></span>
                <h3>Кадры</h3>
                <p>Квалифицированные, постоянно развивающиеся педагоги — в большинстве практикующие специалисты.</p>
            </article>
        </div>
    </div>
</section>

<section class="section">
    <div class="container split">
        <div class="section-head" data-reveal>
            <span class="eyebrow">Партнёры</span>
            <h2>Программы от лидеров IT-рынка</h2>
        </div>
        <div class="split-text" data-reveal>
            <div class="chips">
                <?php foreach ($partners as $partner): ?>
                    <span class="chip"><?= e($partner) ?></span>
                <?php endforeach; ?>
            </div>
            <p>Большая вариативность программ для возрастов от 7 лет — каждая отвечает современным запросам IT-отрасли. Для педагогов центров организованы курсы повышения квалификации по реализуемым направлениям.</p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
