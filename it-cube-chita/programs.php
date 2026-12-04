<?php
declare(strict_types=1);
$current = 'programs';
$page_title = 'Направления — ИТ-Куб Чита';
$page_description = 'Образовательные направления ИТ-Куб Чита: Python, мобильная разработка, VR/AR, робототехника, алгоритмика, кибергигиена и ИИ.';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container" data-reveal>
        <span class="eyebrow">Программы</span>
        <h1>Направления обучения</h1>
        <p class="lede">Актуальные IT-программы для школьников: от первых шагов в алгоритмике до создания приложений, роботов и VR-проектов.</p>
    </div>
</section>

<section class="section section-tight">
    <div class="container">
        <div class="programs-grid programs-grid-detailed">
            <?php foreach ($programs as $program): ?>
                <article class="program-card" id="<?= e($program['id']) ?>" data-reveal style="--accent: <?= e($program['accent']) ?>;">
                    <div class="accent-bar" aria-hidden="true"></div>
                    <div>
                        <h3><?= e($program['title']) ?></h3>
                        <p><?= e($program['description']) ?></p>
                        <div class="program-meta">
                            <?php if (!empty($program['partner'])): ?>
                                <span class="chip"><?= e($program['partner']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($program['age'])): ?>
                                <span class="chip">Возраст: <?= e($program['age']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($program['duration'])): ?>
                                <span class="chip"><?= e($program['duration']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" style="padding-top:0;">
    <div class="container">
        <div class="cta-band" data-reveal>
            <div>
                <h2>Готовы выбрать направление?</h2>
                <p>Сверьте время занятий в расписании и свяжитесь с администратором для записи.</p>
            </div>
            <div class="hero-actions">
                <a class="btn btn-primary" href="<?= e($config['base']) ?>/schedule.php">Открыть расписание</a>
                <a class="btn btn-ghost" href="<?= e($config['base']) ?>/contacts.php#apply">Записаться</a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
