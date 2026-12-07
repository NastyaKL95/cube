<?php
declare(strict_types=1);
$current = 'schedule';
$page_title = 'Расписание занятий — IT-Куб Чита';
$page_description = 'Актуальное расписание занятий IT-Куб Чита: робототехника, алгоритмика, графика, анимация, веб, 3D и VR.';
require __DIR__ . '/includes/header.php';

$by_day = [];
foreach ($schedule_days as $day) {
    $by_day[$day] = [];
}
foreach ($schedule as $row) {
    foreach ($row['slots'] as $day => $slots) {
        foreach ($slots as $slot) {
            $by_day[$day][] = ['row' => $row, 'slot' => $slot];
        }
    }
}
foreach ($by_day as &$items) {
    usort($items, static fn(array $a, array $b): int => strcmp($a['slot'][0], $b['slot'][0]));
}
unset($items);
?>

<section class="page-hero">
    <div class="container">
        <div class="page-hero-panel" data-reveal>
            <span class="eyebrow">Расписание</span>
            <h1>Расписание <span class="text-gradient">занятий</span></h1>
            <p class="lede">Группы уже формируются. Подавайте заявку и уточняйте свободные места у администратора.</p>
        </div>
    </div>
</section>

<section class="section section-tight">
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
                    <?php foreach ($schedule as $row): ?>
                        <tr class="schedule-row" style="--subject: <?= e($row['color']) ?>;">
                            <th scope="row">
                                <div class="subject-cell">
                                    <span class="subject-icon"><?= icon($row['icon']) ?></span>
                                    <span><?= e($row['name']) ?></span>
                                </div>
                            </th>
                            <?php if (!empty($row['status'])): ?>
                                <td colspan="<?= count($schedule_days) ?>">
                                    <div class="status-span"><?= e($row['status']) ?></div>
                                </td>
                            <?php else: ?>
                                <?php foreach ($schedule_days as $day): ?>
                                    <td>
                                        <?php foreach ($row['slots'][$day] ?? [] as $slot): ?>
                                            <div class="time-chip"><?= e($slot[0]) ?>–<?= e($slot[1]) ?></div>
                                        <?php endforeach; ?>
                                    </td>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="schedule-mobile" data-tabs>
            <div class="day-tabs" role="tablist" aria-label="День недели">
                <?php foreach ($schedule_days as $i => $day): ?>
                    <button class="day-tab<?= $i === 0 ? ' is-active' : '' ?>" type="button" role="tab" id="tab-<?= $i ?>" aria-controls="day-<?= $i ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= e($day) ?></button>
                <?php endforeach; ?>
            </div>
            <?php $i = 0; foreach ($by_day as $day => $items): ?>
                <div class="day-panel<?= $i === 0 ? ' is-active' : '' ?>" id="day-<?= $i ?>" role="tabpanel" aria-labelledby="tab-<?= $i ?>">
                    <h3 class="day-title"><?= e($schedule_days_full[$day]) ?></h3>
                    <?php foreach ($items as $item): ?>
                        <div class="day-item" style="--subject: <?= e($item['row']['color']) ?>;">
                            <span class="subject-icon"><?= icon($item['row']['icon']) ?></span>
                            <span class="day-item-name"><?= e($item['row']['name']) ?></span>
                            <span class="day-item-time"><?= e($item['slot'][0]) ?>–<?= e($item['slot'][1]) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php $i++; endforeach; ?>
        </div>

        <div class="notes">
            <article class="card note" data-reveal>
                <span class="note-icon"><?= icon('pin') ?></span>
                <div>
                    <strong>Адрес занятий</strong>
                    <p><?= e($config['address']) ?></p>
                </div>
            </article>
            <article class="card note" data-reveal>
                <span class="note-icon"><?= icon('info') ?></span>
                <div>
                    <strong>Важно</strong>
                    <p>Расписание может меняться — уточняйте у администратора.</p>
                </div>
            </article>
            <article class="card note" data-reveal>
                <span class="note-icon"><?= icon('rocket') ?></span>
                <div>
                    <strong>Python</strong>
                    <p>Направление в разработке — следите за новостями.</p>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cta-band" data-reveal>
            <div class="cta-copy">
                <h2>Хотите попасть в группу?</h2>
                <p>Оставьте заявку или позвоните — поможем подобрать направление и время.</p>
            </div>
            <div class="hero-actions">
                <a class="btn btn-light" href="<?= e($config['base']) ?>/contacts.php#apply">Оставить заявку</a>
                <a class="btn btn-outline" href="<?= e($config['phone_href']) ?>"><?= icon('phone') ?><?= e($config['phone']) ?></a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
