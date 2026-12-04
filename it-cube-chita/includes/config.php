<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$config = ['base' => ''];
foreach (db_all('SELECT name, value FROM settings') as $row) {
    $config[$row['name']] = $row['value'];
}
$config['phone_href'] = 'tel:' . preg_replace('/[^\d+]/', '', (string) ($config['phone'] ?? ''));

$partners = array_values(array_filter(array_map('trim', explode("\n", (string) ($config['partners'] ?? '')))));

$programs = array_map(static fn(array $p): array => [
    'id' => $p['slug'],
    'title' => $p['title'],
    'partner' => $p['partner'] ?: null,
    'accent' => $p['accent'],
    'icon' => $p['icon'],
    'short' => $p['short_text'],
    'description' => $p['description'],
    'age' => $p['age'],
    'duration' => $p['duration'],
], db_all('SELECT * FROM programs WHERE is_active = 1 ORDER BY sort_order, id'));

$schedule_days = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб'];
$schedule_days_full = [
    'Пн' => 'Понедельник',
    'Вт' => 'Вторник',
    'Ср' => 'Среда',
    'Чт' => 'Четверг',
    'Пт' => 'Пятница',
    'Сб' => 'Суббота',
];

$schedule = [];
$slots_by_item = [];
foreach (db_all('SELECT item_id, day, time_start, time_end FROM schedule_slots ORDER BY time_start') as $slot) {
    $slots_by_item[$slot['item_id']][$slot['day']][] = [$slot['time_start'], $slot['time_end']];
}
foreach (db_all('SELECT * FROM schedule_items WHERE is_active = 1 ORDER BY sort_order, id') as $item) {
    $schedule[] = [
        'name' => $item['name'],
        'color' => $item['color'],
        'icon' => $item['icon'],
        'status' => $item['status'] ?: null,
        'slots' => $slots_by_item[$item['id']] ?? [],
    ];
}

$events = array_map(static fn(array $ev): array => [
    'title' => $ev['title'],
    'icon' => $ev['icon'],
    'text' => $ev['body'],
], db_all('SELECT * FROM events WHERE is_active = 1 ORDER BY sort_order, id'));

const ICON_NAMES = [
    'mobile' => 'Смартфон', 'python' => 'Терминал', 'vr' => 'VR-очки', 'ai' => 'Процессор / ИИ',
    'robot' => 'Робот', 'algo' => 'Код', 'media' => 'Видео', 'graphics' => 'Графика',
    'anim' => 'Анимация', 'web' => 'Веб', 'model3d' => '3D-куб', 'zap' => 'Молния',
    'users' => 'Люди', 'layers' => 'Слои', 'shield' => 'Щит', 'rocket' => 'Ракета',
];

function icon(string $name, string $class = 'icon'): string
{
    static $paths = [
        'mobile' => '<rect x="5" y="2" width="14" height="20" rx="3"/><path d="M11 18h2"/>',
        'python' => '<path d="m4 17 6-5-6-5"/><path d="M12 19h8"/>',
        'vr' => '<path d="M3 8.5A2.5 2.5 0 0 1 5.5 6h13A2.5 2.5 0 0 1 21 8.5v6a2.5 2.5 0 0 1-2.5 2.5H15l-3-3-3 3H5.5A2.5 2.5 0 0 1 3 14.5z"/>',
        'ai' => '<rect x="6" y="6" width="12" height="12" rx="2"/><rect x="9.5" y="9.5" width="5" height="5" rx="1"/><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4"/>',
        'robot' => '<rect x="4" y="8" width="16" height="12" rx="3"/><path d="M12 8V4H9"/><path d="M9.5 13v2M14.5 13v2M2 14h2M20 14h2"/>',
        'algo' => '<path d="m16 18 6-6-6-6"/><path d="m8 6-6 6 6 6"/>',
        'media' => '<rect x="2" y="5" width="20" height="14" rx="3"/><path d="m10 9 5 3-5 3z"/>',
        'graphics' => '<path d="m12 19 7-7 3 3-7 7z"/><path d="m18 13-1.5-7.5L2 2l3.5 14.5L13 18z"/><path d="m2 2 7.6 7.6"/><circle cx="11" cy="11" r="2"/>',
        'anim' => '<rect x="2" y="2" width="20" height="20" rx="3"/><path d="M7 2v20M17 2v20M2 12h20M2 7h5M2 17h5M17 7h5M17 17h5"/>',
        'web' => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
        'model3d' => '<path d="M21 16V8a2 2 0 0 0-1-1.7l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.7l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.7z"/><path d="M3.3 7 12 12l8.7-5M12 22V12"/>',
        'zap' => '<path d="M13 2 3 14h9l-1 8 10-12h-9z"/>',
        'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'layers' => '<path d="m12 2 10 5-10 5L2 7z"/><path d="m2 17 10 5 10-5M2 12l10 5 10-5"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'pin' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'rocket' => '<path d="M4.5 16.5c-1.5 1.3-2 5-2 5s3.7-.5 5-2c.7-.8.7-2.1-.1-2.9a2.2 2.2 0 0 0-2.9-.1z"/><path d="m12 15-3-3a22 22 0 0 1 2-4A12.9 12.9 0 0 1 22 2c0 2.7-.8 7.5-6 11a22.4 22.4 0 0 1-4 2z"/><path d="M9 12H4s.6-3 2-4c1.6-1.1 5 0 5 0M12 15v5s3-.6 4-2c1.1-1.6 0-5 0-5"/>',
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="3"/><path d="m22 7-10 6L2 7"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'arrow' => '<path d="M7 17 17 7M8 7h9v9"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'moon' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
        'image' => '<rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'news' => '<path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-4 0v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8M15 18h-5M10 6h8v4h-8z"/>',
        'help' => '<circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01"/>',
        'send' => '<path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/>',
        'external' => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14 21 3"/>',
        'vk' => '<path fill="currentColor" stroke="none" d="M12.8 18.2C6.4 18.2 2.7 13.8 2.6 6.4h3.2c.1 5.4 2.5 7.7 4.4 8.2V6.4h3v4.7c1.9-.2 3.8-2.3 4.5-4.7h3c-.5 2.9-2.6 5-4.1 5.9 1.5.7 3.9 2.6 4.8 5.9h-3.3c-.7-2.2-2.5-3.9-4.9-4.2v4.2z"/>',
    ];
    $body = $paths[$name] ?? '<circle cx="12" cy="12" r="3"/>';
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}

function logo_mark(): string
{
    return '<svg class="logo-mark" viewBox="0 0 40 40" aria-hidden="true"><defs><linearGradient id="lg-a" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#8b5cf6"/><stop offset="1" stop-color="#ec4899"/></linearGradient><linearGradient id="lg-b" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#3b82f6"/><stop offset="1" stop-color="#8b5cf6"/></linearGradient></defs><path class="lm-top" d="M20 3 35 11.5 20 20 5 11.5z" fill="#fff"/><path d="M5 11.5 20 20v17L5 28.5z" fill="url(#lg-b)"/><path d="M35 11.5 20 20v17l15-8.5z" fill="url(#lg-a)"/></svg>';
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function theme_boot_script(): string
{
    return <<<'HTML'
<script>
(function () {
  var root = document.documentElement, key = 'itcube-theme';
  var media = window.matchMedia('(prefers-color-scheme: light)');
  function saved() { try { return localStorage.getItem(key); } catch (e) { return null; } }
  function apply(theme) {
    root.setAttribute('data-theme', theme);
    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', theme === 'light' ? '#f6f4fb' : '#07060d');
    document.querySelectorAll('[data-theme-toggle]').forEach(function (b) {
      b.setAttribute('aria-label', theme === 'light' ? 'Включить тёмную тему' : 'Включить светлую тему');
    });
  }
  apply(saved() || (media.matches ? 'light' : 'dark'));
  root.classList.add('js');
  if (media.addEventListener) media.addEventListener('change', function (e) { if (!saved()) apply(e.matches ? 'light' : 'dark'); });
  document.addEventListener('DOMContentLoaded', function () { apply(root.getAttribute('data-theme')); });
  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('[data-theme-toggle]');
    if (!btn) return;
    var next = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
    try { localStorage.setItem(key, next); } catch (err) {}
    if (document.startViewTransition && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      document.startViewTransition(function () { apply(next); });
    } else {
      apply(next);
    }
  });
})();
</script>
HTML;
}

function theme_toggle(): string
{
    return '<button class="theme-toggle" type="button" data-theme-toggle aria-label="Сменить тему">' . icon('sun', 'icon icon-sun') . icon('moon', 'icon icon-moon') . '</button>';
}

function text_limit(string $value, int $max): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $max, 'UTF-8');
    }
    return preg_match('/^.{0,' . $max . '}/su', $value, $m) ? $m[0] : substr($value, 0, $max);
}

function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : (int) preg_match_all('/./su', $value);
}

function site_url(string $path = ''): string
{
    global $config;
    $base = rtrim((string) ($config['site_url'] ?? ''), '/');
    if ($base === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $base = ($https ? 'https' : 'http') . '://' . $host . $config['base'];
    }
    return $base . '/' . ltrim($path, '/');
}

function upload_url(?string $path): string
{
    global $config;
    return $path ? $config['base'] . '/' . ltrim($path, '/') : '';
}

function get_news(int $limit = 0, int $offset = 0): array
{
    $sql = 'SELECT * FROM news WHERE is_active = 1 ORDER BY published_at DESC, id DESC';
    if ($limit > 0) {
        $sql .= ' LIMIT ' . $limit . ' OFFSET ' . max(0, $offset);
    }
    return db_all($sql);
}

function get_teachers(): array
{
    return db_all('SELECT * FROM teachers WHERE is_active = 1 ORDER BY sort_order, id');
}

function get_faq(): array
{
    return db_all('SELECT * FROM faq WHERE is_active = 1 ORDER BY sort_order, id');
}

function get_gallery(int $limit = 0): array
{
    $sql = 'SELECT * FROM gallery WHERE is_active = 1 ORDER BY sort_order DESC, id DESC';
    return db_all($limit > 0 ? $sql . ' LIMIT ' . $limit : $sql);
}

function format_date_ru(string $date): string
{
    static $months = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
    $ts = strtotime($date);
    return $ts ? (int) date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts) : $date;
}

/** Renders plain text as escaped paragraphs; blank lines separate paragraphs. */
function paragraphs(string $text): string
{
    $html = '';
    foreach (preg_split('/\R{2,}/', trim($text)) as $p) {
        $html .= '<p>' . nl2br(e(trim($p))) . '</p>';
    }
    return $html;
}

function initials(string $name): string
{
    $words = array_slice(preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 2);
    return implode('', array_map(static fn(string $w): string => text_limit($w, 1), $words));
}

function is_active(string $page, string $current): string
{
    return $page === $current ? ' is-active' : '';
}
