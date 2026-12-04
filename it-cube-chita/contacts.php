<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$sent = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $program = trim((string) ($_POST['program'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    if ($name === '' || $phone === '') {
        $error = 'Укажите имя и телефон, чтобы мы могли связаться с вами.';
    } else {
        $sent = true;
    }
}

$current = 'contacts';
$page_title = 'Контакты и запись — ИТ-Куб Чита';
$page_description = 'Контакты ИТ-Куб Чита: адрес, телефон, email и форма записи на занятия.';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container" data-reveal>
        <span class="eyebrow">Контакты</span>
        <h1>Свяжитесь с нами</h1>
        <p class="lede">Администраторы центра помогут выбрать направление, рассказать о свободных местах и записать ребёнка на занятия.</p>
    </div>
</section>

<section class="section" style="padding-top:1rem;" id="apply">
    <div class="container contact-grid">
        <article class="mission-copy" data-reveal>
            <h2 class="block-title">ИТ-Куб Чита</h2>
            <p><?= e($config['site_tagline']) ?></p>
            <ul class="contact-list">
                <li><strong>Адрес:</strong> <?= e($config['address']) ?></li>
                <li><strong>Телефон:</strong> <a href="<?= e($config['phone_href']) ?>"><?= e($config['phone']) ?></a></li>
                <li><strong>Email:</strong> <a href="mailto:<?= e($config['email']) ?>"><?= e($config['email']) ?></a></li>
                <li><strong>Доп. email:</strong> <a href="mailto:<?= e($config['email_alt']) ?>"><?= e($config['email_alt']) ?></a></li>
            </ul>
            <p style="margin-top:1.4rem;color:var(--ink-soft);">Группы формируются сейчас — не откладывайте заявку, если хотите начать обучение в ближайшее время.</p>
        </article>

        <article class="form-shell" data-reveal>
            <h2 class="block-title">Заявка на обучение</h2>
            <?php if ($sent): ?>
                <div class="form-success">Спасибо! Заявка принята. Мы свяжемся с вами по указанному телефону.</div>
            <?php elseif ($error !== ''): ?>
                <div class="form-success" style="background:rgba(239,68,68,0.12);color:#991b1b;"><?= e($error) ?></div>
            <?php endif; ?>
            <form class="form-grid" method="post" action="<?= e($config['base']) ?>/contacts.php#apply">
                <div class="form-row">
                    <label>
                        Имя родителя / ученика
                        <input type="text" name="name" required value="<?= e($_POST['name'] ?? '') ?>" placeholder="Как к вам обращаться">
                    </label>
                    <label>
                        Телефон
                        <input type="tel" name="phone" required value="<?= e($_POST['phone'] ?? '') ?>" placeholder="+7 (___) ___-__-__">
                    </label>
                </div>
                <label>
                    Интересующее направление
                    <select name="program">
                        <option value="">Выберите направление</option>
                        <?php foreach ($programs as $program): ?>
                            <option value="<?= e($program['title']) ?>" <?= (($_POST['program'] ?? '') === $program['title']) ? 'selected' : '' ?>><?= e($program['title']) ?></option>
                        <?php endforeach; ?>
                        <option value="Другое / не определились">Другое / не определились</option>
                    </select>
                </label>
                <label>
                    Комментарий
                    <textarea name="message" rows="4" placeholder="Возраст ребёнка, удобные дни или вопросы"><?= e($_POST['message'] ?? '') ?></textarea>
                </label>
                <button class="btn btn-primary" type="submit">Отправить заявку</button>
            </form>
        </article>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
