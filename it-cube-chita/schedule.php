<?php
declare(strict_types=1);
$current = 'schedule';
$page_title = 'Расписание занятий — ИТ-Куб Чита';
$page_description = 'Актуальное расписание занятий ИТ-Куб Чита: робототехника, алгоритмика, графика, анимация, веб, 3D и VR.';
require __DIR__ . '/includes/header.php';

$icons = [
    'robot' => 'R',
    'algo' => 'A',
    'media' => 'M',
    'graphics' => 'G',
    'anim' => 'An',
    'web' => '</>',
    'model3d' => '3D',
    'vr' => 'VR',
    'python' => 'Py',
];
?>

<section class="page-hero">
    <div class="container" data-reveal>
        <span class="eyebrow">Расписание</span>
        <h1>Расписание занятий ИТ-Куба</h1>
        <p class="lede">Уже начинаем формировать группы. Если вы ещё не записались — подавайте заявку и уточняйте актуальные места у администратора.</p>
    </div>
</section>

<section class="section" style="padding-top:1rem;">
    <div class="container">
        <div class="schedule-shell" data-reveal>
            <table class="schedule-table" aria-label="Расписание занятий по дням недели">
                <thead>
                    <tr>
                        <th class="subject-col">Направление</th>
                        <?php foreach ($schedule_days as $day): ?>
                            <th><?= e($schedule_days_full[$day]) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($schedule as $rowIndex => $row): ?>
                        <tr class="schedule-row" style="--subject: <?= e($row['color']) ?>;">
                            <td>
                                <div class="subject-cell">
                                    <span class="subject-icon" aria-hidden="true"><?= e($icons[$row['icon']] ?? '•') ?></span>
                                    <span><?= e($row['name']) ?></span>
                                </div>
                            </td>
                            <?php if (!empty($row['status'])): ?>
                                <td colspan="6">
                                    <div class="status-span"><?= e($row['status']) ?></div>
                                </td>
                            <?php else: ?>
                                <?php foreach ($schedule_days as $day): ?>
                                    <td>
                                        <div class="slot-cell">
                                            <?php if (!empty($row['slots'][$day])): ?>
                                                <?php foreach ($row['slots'][$day] as $slotIndex => $slot): ?>
                                                    <?php
                                                    $isHighlight = !empty($row['highlight']) && $day === 'Сб';
                                                    $delay = ($rowIndex * 40) + ($slotIndex * 60);
                                                    ?>
                                                    <div class="time-chip<?= $isHighlight ? ' is-highlight' : '' ?>" style="animation-delay: <?= (int) $delay ?>ms;">
                                                        <span><?= e($slot[0]) ?> – <?= e($slot[1]) ?></span>
                                                        <small><?= e($schedule_days_full[$day]) ?></small>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="schedule-notes">
            <article class="note" data-reveal>
                <div class="note-icon" aria-hidden="true">ADR</div>
                <div>
                    <strong>Адрес занятий</strong>
                    <p>Занятия проходят по адресу: ул. Горького, 44, Чита</p>
                </div>
            </article>
            <article class="note" data-reveal>
                <div class="note-icon" aria-hidden="true">INFO</div>
                <div>
                    <strong>Важно</strong>
                    <p>Расписание может быть изменено. Актуальную информацию уточняйте у администратора.</p>
                </div>
            </article>
            <article class="note" data-reveal>
                <div class="note-icon" aria-hidden="true">GO</div>
                <div>
                    <strong>Слоган центра</strong>
                    <p>Создаём будущее вместе!</p>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="section" style="padding-top:0;">
    <div class="container">
        <div class="cta-band" data-reveal>
            <div>
                <h2>Хотите попасть в группу?</h2>
                <p>Оставьте заявку или позвоните — поможем подобрать направление и время.</p>
            </div>
            <div class="hero-actions">
                <a class="btn btn-primary" href="<?= e($config['base']) ?>/contacts.php#apply">Оставить заявку</a>
                <a class="btn btn-ghost" href="<?= e($config['phone_href']) ?>"><?= e($config['phone']) ?></a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
