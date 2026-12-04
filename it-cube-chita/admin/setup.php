<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_layout.php';

if (admin_count() > 0) {
    redirect('login.php');
}

$error = '';
$login = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $login = post_str('login', 64);
    $password = (string) ($_POST['password'] ?? '');
    $repeat = (string) ($_POST['password_repeat'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_.-]{3,64}$/', $login)) {
        $error = 'Логин: от 3 символов, латиница, цифры, точка, дефис или подчёркивание.';
    } elseif (text_length($password) < 8) {
        $error = 'Пароль должен быть не короче 8 символов.';
    } elseif ($password !== $repeat) {
        $error = 'Пароли не совпадают.';
    } elseif (admin_count() > 0) {
        redirect('login.php');
    } else {
        $id = db_insert('admins', [
            'login' => $login,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'created_at' => now(),
        ]);
        login_admin($id);
        flash('Администратор создан. Добро пожаловать!');
        redirect('index.php');
    }
}

admin_header('Первичная настройка', '', true);
?>
<div class="auth-card card">
    <?= logo_mark() ?>
    <h1>Создайте администратора</h1>
    <p class="muted">Это первый запуск админ-панели. Учётная запись понадобится для входа.</p>
    <?php if ($error): ?><div class="form-alert is-error"><?= icon('info') ?><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="admin-form">
        <?= csrf_field() ?>
        <?= field('Логин', 'login', $login, ['required' => true, 'placeholder' => 'admin']) ?>
        <?= field('Пароль', 'password', '', ['type' => 'password', 'required' => true, 'hint' => 'Минимум 8 символов']) ?>
        <?= field('Повторите пароль', 'password_repeat', '', ['type' => 'password', 'required' => true]) ?>
        <button class="btn btn-gradient" type="submit">Создать и войти</button>
    </form>
</div>
<?php admin_footer(); ?>
