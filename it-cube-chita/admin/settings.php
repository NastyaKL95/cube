<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_layout.php';
require_once dirname(__DIR__) . '/includes/notify.php';

$admin = require_admin();

$fields = [
    'site_name' => 'Название сайта',
    'site_tagline' => 'Подзаголовок',
    'network' => 'Сеть центров',
    'address' => 'Адрес',
    'phone' => 'Телефон',
    'email' => 'Email',
    'email_alt' => 'Дополнительный email',
];
$extraFields = [
    'vk_url' => ['Сообщество ВКонтакте', 'https://vk.ru/itcubechita'],
    'site_url' => ['Адрес сайта', 'https://itcube-chita.ru — для превью ссылок и sitemap. Пусто — определяется автоматически.'],
    'map_query' => ['Точка на карте', 'Что искать на Яндекс.Картах. Пусто — используется адрес.'],
    'org_name' => ['Оператор персональных данных', 'Юр. лицо для политики конфиденциальности'],
    'org_address' => ['Адрес оператора', ''],
    'privacy_email' => ['Email для обращений по ПДн', ''],
];
$urlFields = ['vk_url', 'site_url'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'contacts') {
        foreach ($urlFields as $name) {
            $value = post_str($name);
            if ($value !== '' && !preg_match('#^https?://[^\s<>"]+$#i', $value)) {
                $errors[] = $extraFields[$name][0] . ': ссылка должна начинаться с http:// или https://';
            }
        }
    }
    if ($action === 'contacts' && !$errors) {
        foreach ($fields as $name => $label) {
            setting_set($name, post_str($name));
        }
        foreach ($extraFields as $name => $meta) {
            $value = post_str($name);
            setting_set($name, in_array($name, $urlFields, true) ? rtrim($value, '/') : $value);
        }
        $partners = array_filter(array_map('trim', explode("\n", post_str('partners', 3000))));
        setting_set('partners', implode("\n", $partners));
        flash('Настройки сохранены.');
        redirect('settings.php');
    }

    if ($action === 'notify') {
        $chat = post_str('telegram_chat_id', 500);
        $emails = post_str('notify_email', 500);
        $token = post_str('telegram_bot_token', 200);
        if ($token !== '' && !preg_match('/^\d+:[A-Za-z0-9_-]{20,}$/', $token)) {
            $errors[] = 'Токен бота выглядит неверно. Формат: 123456789:AA…';
        }
        foreach (preg_split('/[\s,;]+/', $emails, -1, PREG_SPLIT_NO_EMPTY) as $addr) {
            if (!filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Неверный email для уведомлений: ' . $addr;
            }
        }
        if (!$errors) {
            if ($token !== '') {
                setting_set('telegram_bot_token', $token);
            } elseif (isset($_POST['telegram_bot_token_clear'])) {
                setting_set('telegram_bot_token', '');
            }
            setting_set('telegram_chat_id', $chat);
            setting_set('notify_email', $emails);
            flash('Настройки уведомлений сохранены.');
            redirect('settings.php#notify');
        }
    }

    if ($action === 'notify_test') {
        $result = notify_send("✅ Тестовое уведомление с сайта IT-Куб Чита.\nЕсли вы это видите — уведомления о заявках настроены.", 'Тестовое уведомление — IT-Куб Чита');
        if (!$result['sent'] && !$result['errors']) {
            flash('Не настроен ни один канал: укажите Telegram или email.', 'error');
        }
        foreach ($result['sent'] as $channel) {
            flash('Отправлено: ' . $channel . '.');
        }
        foreach ($result['errors'] as $err) {
            flash($err, 'error');
        }
        redirect('settings.php#notify');
    }

    if ($action === 'password') {
        $hash = (string) db_value('SELECT password_hash FROM admins WHERE id = ?', [$admin['id']]);
        $new = (string) ($_POST['new_password'] ?? '');
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $hash)) {
            $errors[] = 'Текущий пароль указан неверно.';
        } elseif (text_length($new) < 8) {
            $errors[] = 'Новый пароль должен быть не короче 8 символов.';
        } elseif ($new !== (string) ($_POST['new_password_repeat'] ?? '')) {
            $errors[] = 'Новые пароли не совпадают.';
        } else {
            db_exec('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
            session_regenerate_id(true);
            flash('Пароль изменён.');
            redirect('settings.php');
        }
    }

    if ($action === 'add_admin') {
        $login = post_str('login', 64);
        $password = (string) ($_POST['password'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_.-]{3,64}$/', $login)) {
            $errors[] = 'Логин: от 3 символов, латиница, цифры, точка, дефис или подчёркивание.';
        } elseif (db_value('SELECT COUNT(*) FROM admins WHERE login = ?', [$login])) {
            $errors[] = 'Такой логин уже существует.';
        } elseif (text_length($password) < 8) {
            $errors[] = 'Пароль должен быть не короче 8 символов.';
        } else {
            db_insert('admins', ['login' => $login, 'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'created_at' => now()]);
            flash('Администратор «' . $login . '» добавлен.');
            redirect('settings.php');
        }
    }

    if ($action === 'delete_admin') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) $admin['id']) {
            $errors[] = 'Нельзя удалить собственную учётную запись.';
        } else {
            db_exec('DELETE FROM admins WHERE id = ?', [$id]);
            flash('Администратор удалён.');
            redirect('settings.php');
        }
    }
}

$admins = db_all('SELECT id, login, created_at, last_login_at FROM admins ORDER BY id');

admin_header('Настройки', 'settings');
?>
<div class="admin-head">
    <div>
        <span class="eyebrow">Сайт и доступ</span>
        <h1>Настройки</h1>
    </div>
</div>
<?php foreach ($errors as $err): ?><div class="form-alert is-error"><?= icon('info') ?><?= e($err) ?></div><?php endforeach; ?>

<form class="card admin-panel admin-form" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="contacts">
    <h2>Контакты и общие данные</h2>
    <div class="form-cols">
        <?php foreach ($fields as $name => $label): ?>
            <?= field($label, $name, setting($name, ''), ['type' => str_starts_with($name, 'email') ? 'email' : 'text']) ?>
        <?php endforeach; ?>
    </div>
    <h3 class="form-subhead">Ссылки, карта и документы</h3>
    <div class="form-cols">
        <?php foreach ($extraFields as $name => [$label, $hint]): ?>
            <?= field($label, $name, setting($name, ''), ['type' => in_array($name, $urlFields, true) ? 'url' : ($name === 'privacy_email' ? 'email' : 'text'), 'hint' => $hint ?: null]) ?>
        <?php endforeach; ?>
    </div>
    <?= field('Партнёры (по одному в строке)', 'partners', setting('partners', ''), ['type' => 'textarea', 'rows' => 5, 'hint' => 'Показываются в бегущей строке на главной и на странице «О проекте»']) ?>
    <div class="row-actions"><button class="btn btn-gradient" type="submit">Сохранить</button></div>
</form>

<?php $hasToken = setting('telegram_bot_token', '') !== ''; ?>
<section class="card admin-panel admin-form" id="notify">
    <h2>Уведомления о новых заявках</h2>
    <p class="muted">Каждая новая заявка будет приходить в Telegram и/или на почту. Как подключить Telegram: создайте бота у <a href="https://t.me/BotFather" target="_blank" rel="noopener">@BotFather</a>, вставьте его токен, напишите боту любое сообщение (или добавьте его в рабочий чат) и укажите chat_id — его можно узнать у <a href="https://t.me/userinfobot" target="_blank" rel="noopener">@userinfobot</a>.</p>
    <form class="admin-form" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="notify">
        <div class="form-cols">
            <?= field('Токен Telegram-бота', 'telegram_bot_token', '', ['type' => 'password', 'placeholder' => $hasToken ? '•••••••• (сохранён — оставьте пустым)' : '123456789:AA…', 'hint' => $hasToken ? 'Токен сохранён. Введите новый, чтобы заменить.' : null]) ?>
            <?= field('Chat ID (можно несколько через запятую)', 'telegram_chat_id', setting('telegram_chat_id', ''), ['placeholder' => '123456789, -100…']) ?>
        </div>
        <?= field('Email для уведомлений (через запятую)', 'notify_email', setting('notify_email', ''), ['placeholder' => 'admin@example.ru', 'hint' => 'Отправляется функцией mail() — на хостинге должна быть настроена отправка почты.']) ?>
        <?php if ($hasToken): ?><?= checkbox_field('Удалить сохранённый токен', 'telegram_bot_token_clear', false) ?><?php endif; ?>
        <div class="row-actions"><button class="btn btn-gradient" type="submit">Сохранить</button></div>
    </form>
    <form method="post" class="notify-test">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="notify_test">
        <button class="btn btn-outline btn-sm" type="submit"><?= icon('send') ?>Отправить тестовое уведомление</button>
    </form>
</section>

<div class="admin-columns">
    <form class="card admin-panel admin-form" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <h2>Смена пароля</h2>
        <?= field('Текущий пароль', 'current_password', '', ['type' => 'password', 'required' => true]) ?>
        <?= field('Новый пароль', 'new_password', '', ['type' => 'password', 'required' => true, 'hint' => 'Минимум 8 символов']) ?>
        <?= field('Повторите новый пароль', 'new_password_repeat', '', ['type' => 'password', 'required' => true]) ?>
        <div class="row-actions"><button class="btn btn-light btn-sm" type="submit">Изменить пароль</button></div>
    </form>

    <section class="card admin-panel">
        <h2>Администраторы</h2>
        <ul class="mini-list">
            <?php foreach ($admins as $a): ?>
                <li>
                    <div>
                        <strong><?= e($a['login']) ?><?= (int) $a['id'] === (int) $admin['id'] ? ' <small class="muted">(вы)</small>' : '' ?></strong>
                        <span class="muted">Последний вход: <?= e(format_dt($a['last_login_at'])) ?></span>
                    </div>
                    <?php if ((int) $a['id'] !== (int) $admin['id']): ?>
                        <form method="post" data-confirm="Удалить администратора «<?= e($a['login']) ?>»?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_admin">
                            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                            <button class="btn-link danger" type="submit">Удалить</button>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <form class="admin-form add-admin" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_admin">
            <div class="form-cols">
                <?= field('Логин', 'login', '', ['required' => true]) ?>
                <?= field('Пароль', 'password', '', ['type' => 'password', 'required' => true]) ?>
            </div>
            <div class="row-actions"><button class="btn btn-outline btn-sm" type="submit">+ Добавить администратора</button></div>
        </form>
    </section>
</div>
<?php admin_footer(); ?>
