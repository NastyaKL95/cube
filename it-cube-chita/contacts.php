<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/notify.php';

$sent = isset($_GET['sent']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = text_limit(trim((string) ($_POST['name'] ?? '')), 255);
    $phone = text_limit(trim((string) ($_POST['phone'] ?? '')), 64);
    $program = text_limit(trim((string) ($_POST['program'] ?? '')), 255);
    $message = text_limit(trim((string) ($_POST['message'] ?? '')), 3000);
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $isBot = trim((string) ($_POST['website'] ?? '')) !== '';
    $consent = ($_POST['consent'] ?? '') === '1';

    if ($name === '' || $phone === '') {
        $error = 'Укажите имя и телефон, чтобы мы могли связаться с вами.';
    } elseif (strlen(preg_replace('/\D/', '', $phone)) < 6) {
        $error = 'Проверьте номер телефона — в нём слишком мало цифр.';
    } elseif (!$consent) {
        $error = 'Чтобы отправить заявку, подтвердите согласие на обработку персональных данных.';
    } elseif ((int) db_value('SELECT COUNT(*) FROM applications WHERE ip = ? AND created_at > ?', [$ip, date('Y-m-d H:i:s', time() - 3600)]) >= 5) {
        $error = 'Слишком много заявок с вашего адреса. Пожалуйста, позвоните нам.';
    } else {
        $application = null;
        if (!$isBot) {
            $application = [
                'name' => $name,
                'phone' => $phone,
                'program' => $program !== '' ? $program : null,
                'message' => $message !== '' ? $message : null,
                'status' => 'new',
                'ip' => $ip,
                'created_at' => now(),
                'consent_at' => now(),
            ];
            db_insert('applications', $application);
        }
        header('Location: ' . $config['base'] . '/contacts.php?sent=1#apply', true, 303);
        if ($application !== null) {
            // Let the visitor go before talking to Telegram/mail when running under PHP-FPM.
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }
            notify_new_application($application);
        }
        exit;
    }
}

$current = 'contacts';
$page_title = 'Контакты и запись — IT-Куб Чита';
$page_description = 'Контакты IT-Куб Чита: адрес, телефон, email и форма записи на занятия.';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <div class="page-hero-panel" data-reveal>
            <span class="eyebrow">Контакты</span>
            <h1>Свяжитесь <span class="text-gradient">с нами</span></h1>
            <p class="lede">Поможем выбрать направление, расскажем о свободных местах и запишем ребёнка на занятия.</p>
        </div>
    </div>
</section>

<section class="section section-tight" id="apply">
    <div class="container contact-grid">
        <div class="contact-cards">
            <a class="card contact-card" href="<?= e($config['phone_href']) ?>" data-reveal>
                <span class="note-icon"><?= icon('phone') ?></span>
                <span><small>Телефон</small><?= e($config['phone']) ?></span>
            </a>
            <a class="card contact-card" href="mailto:<?= e($config['email']) ?>" data-reveal>
                <span class="note-icon"><?= icon('mail') ?></span>
                <span><small>Email</small><?= e($config['email']) ?></span>
            </a>
            <a class="card contact-card" href="mailto:<?= e($config['email_alt']) ?>" data-reveal>
                <span class="note-icon"><?= icon('mail') ?></span>
                <span><small>Доп. email</small><?= e($config['email_alt']) ?></span>
            </a>
            <div class="card contact-card" data-reveal>
                <span class="note-icon"><?= icon('pin') ?></span>
                <span><small>Адрес</small><?= e($config['address']) ?></span>
            </div>
            <?php if (!empty($config['vk_url'])): ?>
                <a class="card contact-card contact-card-vk" href="<?= e($config['vk_url']) ?>" target="_blank" rel="noopener" data-reveal>
                    <span class="note-icon"><?= icon('vk') ?></span>
                    <span><small>Новости и фото</small>Сообщество ВКонтакте</span>
                    <?= icon('external', 'icon contact-card-ext') ?>
                </a>
            <?php endif; ?>
            <p class="contact-hint" data-reveal>Группы формируются сейчас — не откладывайте заявку, если хотите начать обучение в ближайшее время.</p>
        </div>

        <div class="card form-shell" data-reveal>
            <h2>Заявка на обучение</h2>
            <?php if ($sent): ?>
                <div class="form-alert is-success"><?= icon('check') ?>Спасибо! Заявка принята. Мы свяжемся с вами по указанному телефону.</div>
            <?php elseif ($error !== ''): ?>
                <div class="form-alert is-error"><?= icon('info') ?><?= e($error) ?></div>
            <?php endif; ?>
            <form class="form-grid" method="post" action="<?= e($config['base']) ?>/contacts.php#apply">
                <label class="hp-field" aria-hidden="true">Сайт <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                <div class="form-row">
                    <label>
                        <span>Имя родителя / ученика</span>
                        <input type="text" name="name" required value="<?= e($_POST['name'] ?? '') ?>" placeholder="Как к вам обращаться">
                    </label>
                    <label>
                        <span>Телефон</span>
                        <input type="tel" name="phone" required value="<?= e($_POST['phone'] ?? '') ?>" placeholder="+7 (___) ___-__-__">
                    </label>
                </div>
                <label>
                    <span>Интересующее направление</span>
                    <select name="program">
                        <option value="">Выберите направление</option>
                        <?php foreach ($programs as $program): ?>
                            <option value="<?= e($program['title']) ?>" <?= (($_POST['program'] ?? '') === $program['title']) ? 'selected' : '' ?>><?= e($program['title']) ?></option>
                        <?php endforeach; ?>
                        <option value="Другое / не определились">Другое / не определились</option>
                    </select>
                </label>
                <label>
                    <span>Комментарий</span>
                    <textarea name="message" rows="4" placeholder="Возраст ребёнка, удобные дни или вопросы"><?= e($_POST['message'] ?? '') ?></textarea>
                </label>
                <label class="consent">
                    <input type="checkbox" name="consent" value="1" required<?= ($_POST['consent'] ?? '') === '1' ? ' checked' : '' ?>>
                    <span>Я согласен(на) на обработку персональных данных в соответствии с <a href="<?= e($config['base']) ?>/privacy.php" target="_blank">политикой конфиденциальности</a></span>
                </label>
                <button class="btn btn-gradient" type="submit">Отправить заявку</button>
            </form>
        </div>
    </div>
</section>

<?php $mapQuery = trim((string) ($config['map_query'] ?? '')) ?: $config['address']; ?>
<section class="section">
    <div class="container">
        <div class="section-head section-head-row" data-reveal>
            <div>
                <span class="eyebrow">Как добраться</span>
                <h2>Мы на карте</h2>
            </div>
            <a class="btn btn-outline btn-sm" href="https://yandex.ru/maps/?text=<?= e(rawurlencode($mapQuery)) ?>" target="_blank" rel="noopener">Открыть в Яндекс.Картах <?= icon('external') ?></a>
        </div>
        <div class="map-shell" data-reveal>
            <iframe
                src="https://yandex.ru/map-widget/v1/?mode=search&amp;text=<?= e(rawurlencode($mapQuery)) ?>&amp;z=16"
                title="Карта: <?= e($mapQuery) ?>"
                loading="lazy"
                allowfullscreen
                referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
