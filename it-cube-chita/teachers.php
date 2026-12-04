<?php
declare(strict_types=1);
$current = 'teachers';
$page_title = 'Педагоги — ИТ-Куб Чита';
$page_description = 'Педагоги и наставники центра «ИТ-Куб» в Чите — практикующие специалисты в программировании, робототехнике и VR.';
require __DIR__ . '/includes/header.php';
$teachers = get_teachers();
?>

<section class="page-hero">
    <div class="container">
        <div class="page-hero-panel" data-reveal>
            <span class="eyebrow">Команда</span>
            <h1>Наши <span class="text-gradient">педагоги</span></h1>
            <p class="lede">Наставники центра — в большинстве практикующие специалисты, которые постоянно развиваются вместе с отраслью.</p>
        </div>
    </div>
</section>

<section class="section section-tight">
    <div class="container">
        <?php if (!$teachers): ?>
            <div class="card empty-state" data-reveal>
                <span class="note-icon"><?= icon('users') ?></span>
                <div>
                    <h2>Скоро расскажем о нашей команде</h2>
                    <p>Раздел наполняется. Познакомиться с педагогами можно на открытых мероприятиях центра.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="teachers-grid">
                <?php foreach ($teachers as $t): ?>
                    <article class="card teacher-card" data-reveal>
                        <div class="teacher-photo">
                            <?php if ($t['photo']): ?>
                                <img src="<?= e(upload_url($t['photo'])) ?>" alt="<?= e($t['name']) ?>" loading="lazy">
                            <?php else: ?>
                                <span class="teacher-initials"><?= e(initials($t['name'])) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="teacher-body">
                            <h2><?= e($t['name']) ?></h2>
                            <?php if ($t['role']): ?><p class="teacher-role"><?= e($t['role']) ?></p><?php endif; ?>
                            <?php if ($t['bio']): ?><div class="teacher-bio"><?= paragraphs($t['bio']) ?></div><?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
