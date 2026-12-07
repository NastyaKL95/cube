<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_layout.php';

if (admin_count() === 0) {
    redirect('setup.php');
}
if (current_admin()) {
    redirect('index.php');
}

$error = '';
$login = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $login = post_str('login', 64);
    $password = (string) ($_POST['password'] ?? '');

    if (login_blocked($ip)) {
        $error = 'Слишком много попыток входа. Попробуйте через 15 минут.';
    } else {
        $admin = db_one('SELECT id, password_hash FROM admins WHERE login = ?', [$login]);
        if ($admin && password_verify($password, $admin['password_hash'])) {
            if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
                db_exec('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
            }
            db_exec('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
            login_admin((int) $admin['id']);
            redirect('index.php');
        }
        db_insert('login_attempts', ['ip' => $ip, 'created_at' => now()]);
        $error = 'Неверный логин или пароль.';
    }
}

admin_header('Вход', '', true);
?>
<div class="auth-card card">
    <?= logo_mark() ?>
    <h1>Вход в админ-панель</h1>
    <p class="muted">IT-Куб Чита — управление сайтом и заявками.</p>
    <?php if ($error): ?><div class="form-alert is-error"><?= icon('info') ?><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="admin-form">
        <?= csrf_field() ?>
        <?= field('Логин', 'login', $login, ['required' => true]) ?>
        <?= field('Пароль', 'password', '', ['type' => 'password', 'required' => true]) ?>
        <button class="btn btn-gradient" type="submit">Войти</button>
    </form>
    <a class="auth-back" href="<?= e($config['base']) ?>/index.php">← Вернуться на сайт</a>
</div>
<?php admin_footer(); ?>
