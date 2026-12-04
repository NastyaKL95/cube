<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/uploads.php';

session_name('itcube_admin');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

const APP_STATUSES = [
    'new' => 'Новая',
    'in_progress' => 'В работе',
    'done' => 'Записан',
    'rejected' => 'Отказ',
];

const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_WINDOW_SECONDS = 900;

function admin_url(string $path = ''): string
{
    global $config;
    return $config['base'] . '/admin/' . $path;
}

function redirect(string $path): never
{
    header('Location: ' . admin_url($path), true, 303);
    exit;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function require_post_csrf(): void
{
    // PHP drops the whole body (including the token) when it exceeds post_max_size.
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('Файлы слишком большие для сервера (лимит ' . ini_get('post_max_size') . '). Загрузите меньше фото за раз.', 'error');
        header('Location: ' . ($_SERVER['REQUEST_URI'] ?? admin_url()), true, 303);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), (string) ($_POST['_csrf'] ?? ''))) {
        http_response_code(400);
        exit('Неверный запрос. Обновите страницу и попробуйте снова.');
    }
}

function admin_count(): int
{
    return (int) db_value('SELECT COUNT(*) FROM admins');
}

function current_admin(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    static $admin = null;
    return $admin ??= db_one('SELECT id, login FROM admins WHERE id = ?', [$_SESSION['admin_id']]);
}

function require_admin(): array
{
    if (admin_count() === 0) {
        redirect('setup.php');
    }
    $admin = current_admin();
    if ($admin === null) {
        redirect('login.php');
    }
    return $admin;
}

function login_admin(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $id;
    db_exec('UPDATE admins SET last_login_at = ? WHERE id = ?', [now(), $id]);
}

function login_blocked(string $ip): bool
{
    $since = date('Y-m-d H:i:s', time() - LOGIN_WINDOW_SECONDS);
    db_exec('DELETE FROM login_attempts WHERE created_at < ?', [$since]);
    return (int) db_value('SELECT COUNT(*) FROM login_attempts WHERE ip = ?', [$ip]) >= LOGIN_MAX_ATTEMPTS;
}

function post_str(string $key, int $max = 255): string
{
    return text_limit(trim((string) ($_POST[$key] ?? '')), $max);
}

function post_nullable(string $key, int $max = 255): ?string
{
    $value = post_str($key, $max);
    return $value === '' ? null : $value;
}

function post_color(string $key, string $default = '#a78bfa'): string
{
    $value = strtolower(post_str($key, 7));
    return preg_match('/^#[0-9a-f]{6}$/', $value) ? $value : $default;
}

function post_icon(string $key): string
{
    $value = post_str($key, 32);
    return array_key_exists($value, ICON_NAMES) ? $value : 'algo';
}

function field(string $label, string $name, ?string $value, array $opts = []): string
{
    $type = $opts['type'] ?? 'text';
    $attrs = ($opts['required'] ?? false) ? ' required' : '';
    $attrs .= isset($opts['placeholder']) ? ' placeholder="' . e($opts['placeholder']) . '"' : '';
    $hint = isset($opts['hint']) ? '<small class="field-hint">' . e($opts['hint']) . '</small>' : '';
    if ($type === 'textarea') {
        $rows = (int) ($opts['rows'] ?? 4);
        $input = '<textarea name="' . e($name) . '" rows="' . $rows . '"' . $attrs . '>' . e($value) . '</textarea>';
    } else {
        $input = '<input type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '"' . $attrs . '>';
    }
    return '<label class="field"><span>' . e($label) . '</span>' . $input . $hint . '</label>';
}

function select_field(string $label, string $name, array $options, ?string $value): string
{
    $html = '<label class="field"><span>' . e($label) . '</span><select name="' . e($name) . '">';
    foreach ($options as $key => $text) {
        $html .= '<option value="' . e((string) $key) . '"' . ((string) $key === (string) $value ? ' selected' : '') . '>' . e($text) . '</option>';
    }
    return $html . '</select></label>';
}

function icon_field(string $name, ?string $value): string
{
    $html = '<fieldset class="field icon-picker"><legend>Иконка</legend><div class="icon-grid">';
    foreach (ICON_NAMES as $key => $title) {
        $checked = $key === $value ? ' checked' : '';
        $html .= '<label title="' . e($title) . '"><input type="radio" name="' . e($name) . '" value="' . e($key) . '"' . $checked . '>' . icon($key) . '</label>';
    }
    return $html . '</div></fieldset>';
}

function checkbox_field(string $label, string $name, bool $checked): string
{
    return '<label class="check"><input type="checkbox" name="' . e($name) . '" value="1"' . ($checked ? ' checked' : '') . '><span>' . e($label) . '</span></label>';
}

function format_dt(?string $value): string
{
    if (!$value) {
        return '—';
    }
    $ts = strtotime($value);
    return $ts ? date('d.m.Y H:i', $ts) : $value;
}

function image_field(string $label, string $name, ?string $current, string $hint = 'JPG, PNG или WebP до 10 МБ. Изображение будет уменьшено и сжато автоматически.'): string
{
    $html = '<div class="field image-field"><span>' . e($label) . '</span><div class="image-field-row">';
    if ($current) {
        $html .= '<img class="image-preview" src="' . e(upload_url($current)) . '" alt="">';
    } else {
        $html .= '<span class="image-preview is-empty">' . icon('image') . '</span>';
    }
    $html .= '<div class="image-field-controls"><input type="file" name="' . e($name) . '" accept="image/jpeg,image/png,image/webp">';
    if ($current) {
        $html .= checkbox_field('Удалить изображение', $name . '_remove', false);
    }
    return $html . '<small class="field-hint">' . e($hint) . '</small></div></div></div>';
}

/**
 * Applies an image_field() submission and saves the record via $save(?string $image).
 * The replaced file is deleted only after a successful save; a new file is discarded if saving fails.
 *
 * @throws UploadException on an invalid upload
 */
function save_with_image(string $name, ?string $current, callable $save, int $maxSide = 1600): void
{
    $new = $current;
    $files = uploaded_files($name);
    if ($files) {
        $new = store_image($files[0], $maxSide);
    } elseif ($current && isset($_POST[$name . '_remove'])) {
        $new = null;
    }
    try {
        $save($new);
    } catch (Throwable $ex) {
        if ($new !== $current) {
            delete_upload($new);
        }
        throw $ex;
    }
    if ($new !== $current) {
        delete_upload($current);
    }
}
