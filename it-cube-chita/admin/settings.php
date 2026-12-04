<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_layout.php';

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
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'contacts') {
        foreach ($fields as $name => $label) {
            setting_set($name, post_str($name));
        }
        $partners = array_filter(array_map('trim', explode("\n", post_str('partners', 3000))));
        setting_set('partners', implode("\n", $partners));
        flash('Настройки сохранены.');
        redirect('settings.php');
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
    <?= field('Партнёры (по одному в строке)', 'partners', setting('partners', ''), ['type' => 'textarea', 'rows' => 5, 'hint' => 'Показываются в бегущей строке на главной и на странице «О проекте»']) ?>
    <div class="row-actions"><button class="btn btn-gradient" type="submit">Сохранить</button></div>
</form>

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
