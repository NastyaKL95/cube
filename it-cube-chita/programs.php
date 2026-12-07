<?php
declare(strict_types=1);
$current = 'programs';
$page_title = 'Направления — IT-Куб Чита';
$page_description = 'Образовательные направления IT-Куб Чита: Python, мобильная разработка, VR/AR, робототехника, алгоритмика, кибергигиена и ИИ.';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <div class="page-hero-panel" data-reveal>
            <span class="eyebrow">Программы</span>
            <h1>Направления <span class="text-gradient">обучения</span></h1>
            <p class="lede">От первых шагов в алгоритмике до создания приложений, роботов и VR-проектов.</p>
        </div>
    </div>
</section>

<section class="section">
    <div class="container program-list">
        <?php foreach ($programs as $index => $program): ?>
            <article class="card program-card" id="<?= e($program['id']) ?>" data-reveal style="--accent: <?= e($program['accent']) ?>;">
                <div class="program-card-head">
                    <span class="tile-icon"><?= icon($program['icon']) ?></span>
                    <span class="card-num"><?= sprintf('%02d', $index + 1) ?></span>
                </div>
                <div class="program-card-body">
                    <h2><?= e($program['title']) ?></h2>
                    <p><?= e($program['description']) ?></p>
                    <div class="chips">
                        <?php if (!empty($program['partner'])): ?>
                            <span class="chip chip-accent"><?= e($program['partner']) ?></span>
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
</section>

<section class="section">
    <div class="container">
        <div class="cta-band" data-reveal>
            <div class="cta-copy">
                <h2>Готовы выбрать направление?</h2>
                <p>Сверьте время занятий в расписании и оставьте заявку — администратор поможет с выбором.</p>
            </div>
            <div class="hero-actions">
                <a class="btn btn-light" href="<?= e($config['base']) ?>/contacts.php#apply">Записаться</a>
                <a class="btn btn-outline" href="<?= e($config['base']) ?>/schedule.php">Открыть расписание</a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
