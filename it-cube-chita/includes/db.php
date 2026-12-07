<?php
declare(strict_types=1);

const SCHEMA_VERSION = 3;

function db_config(): array
{
    static $cfg = null;
    if ($cfg !== null) {
        return $cfg;
    }
    $file = __DIR__ . '/db-config.php';
    $cfg = is_file($file) ? (array) require $file : [];
    $cfg += [
        'driver' => getenv('DB_DRIVER') ?: 'sqlite',
        'path' => getenv('DB_PATH') ?: dirname(__DIR__) . '/data/itcube.sqlite',
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: 'itcube',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') ?: '',
    ];
    return $cfg;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = db_config();
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        if ($cfg['driver'] === 'mysql') {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $cfg['host'], $cfg['port'], $cfg['name']);
            $conn = new PDO($dsn, $cfg['user'], $cfg['pass'], $options);
        } else {
            $dir = dirname($cfg['path']);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $conn = new PDO('sqlite:' . $cfg['path'], null, null, $options);
            $conn->exec('PRAGMA foreign_keys = ON');
            try {
                // WAL needs shared memory, which some shared hostings (network filesystems) lack.
                $conn->exec('PRAGMA journal_mode = WAL');
            } catch (PDOException $e) {
            }
        }
        db_migrate($conn, $cfg['driver']);
    } catch (Throwable $e) {
        db_unavailable($e, $cfg);
    }
    return $pdo = $conn;
}

function db_unavailable(Throwable $e, array $cfg): void
{
    error_log('IT-Cube: database unavailable: ' . $e->getMessage());

    $problems = [];
    if (!class_exists('PDO')) {
        $problems[] = 'На хостинге не включено расширение PHP <b>PDO</b>.';
    } elseif ($cfg['driver'] === 'mysql') {
        if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
            $problems[] = 'Не включено расширение PHP <b>pdo_mysql</b>.';
        } else {
            $problems[] = 'Не удалось подключиться к MySQL. Проверьте адрес, имя базы, логин и пароль в <code>includes/db-config.php</code>.';
        }
    } else {
        $dir = dirname($cfg['path']);
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $problems[] = 'Не включено расширение PHP <b>pdo_sqlite</b>. Включите его в панели хостинга или подключите MySQL (см. README).';
        }
        if (!is_dir($dir)) {
            $problems[] = 'Нет папки <code>data/</code> рядом с <code>index.php</code>, и PHP не смог её создать. Создайте её вручную.';
        } elseif (!is_writable($dir)) {
            $problems[] = 'Папка <code>data/</code> недоступна PHP для записи. Выставьте на неё права 775 (если не поможет — 777).';
        }
        if (is_file($cfg['path']) && !is_writable($cfg['path'])) {
            $problems[] = 'Файл <code>data/itcube.sqlite</code> недоступен для записи. Выставьте на него права 664 (или 666).';
        }
    }
    if (!$problems) {
        $problems[] = 'Не удалось открыть базу данных. Подробности записаны в журнал ошибок PHP на хостинге.';
    }

    if (!headers_sent()) {
        http_response_code(503);
        header('Content-Type: text/html; charset=UTF-8');
        header('Retry-After: 300');
    }
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Сайт настраивается — IT-Куб</title>',
        '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#070a1e;color:#f5f3fc;font:16px/1.6 system-ui,sans-serif}main{max-width:560px;padding:2rem}h1{font-size:1.5rem;margin:0 0 1rem}li{margin:.4rem 0}code{background:rgba(255,255,255,.1);padding:0 .3em;border-radius:4px}p{color:#a7a2bd}</style></head>',
        '<body><main><h1>Сайт временно недоступен</h1><ul><li>', implode('</li><li>', $problems), '</li></ul>',
        '<p>После исправления просто обновите страницу.</p></main></body></html>';
    exit;
}

function db_all(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function db_one(string $sql, array $params = []): ?array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

/** @return mixed */
function db_value(string $sql, array $params = [])
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $value = $stmt->fetchColumn();
    return $value === false ? null : $value;
}

function db_exec(string $sql, array $params = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

function db_insert(string $table, array $data): int
{
    $cols = array_keys($data);
    $sql = sprintf(
        'INSERT INTO %s (%s) VALUES (%s)',
        $table,
        implode(', ', $cols),
        implode(', ', array_map(static fn(string $c): string => ':' . $c, $cols))
    );
    db_exec($sql, $data);
    return (int) db()->lastInsertId();
}

function db_update(string $table, int $id, array $data): void
{
    $set = implode(', ', array_map(static fn(string $c): string => "$c = :$c", array_keys($data)));
    db_exec("UPDATE $table SET $set WHERE id = :id", $data + ['id' => $id]);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function setting(string $name, ?string $default = null): ?string
{
    $value = db_value('SELECT value FROM settings WHERE name = ?', [$name]);
    return $value === null ? $default : (string) $value;
}

function setting_set(string $name, string $value): void
{
    if (db_value('SELECT COUNT(*) FROM settings WHERE name = ?', [$name])) {
        db_exec('UPDATE settings SET value = ? WHERE name = ?', [$value, $name]);
    } else {
        db_exec('INSERT INTO settings (name, value) VALUES (?, ?)', [$name, $value]);
    }
}

function db_migrate(PDO $pdo, string $driver): void
{
    $version = 0;
    try {
        $version = (int) $pdo->query("SELECT value FROM settings WHERE name = 'schema_version'")->fetchColumn();
    } catch (PDOException $e) {
        // Tables do not exist yet.
    }
    if ($version >= SCHEMA_VERSION) {
        return;
    }

    $mysql = $driver === 'mysql';
    $types = [
        'pk' => $mysql ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT',
        'fk' => $mysql ? 'INT UNSIGNED' : 'INTEGER',
        'tail' => $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '',
    ];

    for ($step = $version + 1; $step <= SCHEMA_VERSION; $step++) {
        ('db_migration_' . $step)($pdo, $types);
        $pdo->prepare('DELETE FROM settings WHERE name = ?')->execute(['schema_version']);
        $pdo->prepare('INSERT INTO settings (name, value) VALUES (?, ?)')->execute(['schema_version', (string) $step]);
    }
}

function db_migration_1(PDO $pdo, array $types): void
{
    ['pk' => $pk, 'fk' => $fk, 'tail' => $tail] = $types;
    $tables = [
        "CREATE TABLE IF NOT EXISTS settings (
            name VARCHAR(64) NOT NULL PRIMARY KEY,
            value TEXT NOT NULL
        )",
        "CREATE TABLE IF NOT EXISTS admins (
            id $pk,
            login VARCHAR(64) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at VARCHAR(19) NOT NULL,
            last_login_at VARCHAR(19) NULL
        )",
        "CREATE TABLE IF NOT EXISTS programs (
            id $pk,
            slug VARCHAR(64) NOT NULL UNIQUE,
            title VARCHAR(255) NOT NULL,
            partner VARCHAR(255) NULL,
            accent VARCHAR(16) NOT NULL DEFAULT '#a78bfa',
            icon VARCHAR(32) NOT NULL DEFAULT 'algo',
            short_text VARCHAR(255) NOT NULL DEFAULT '',
            description TEXT NOT NULL,
            age VARCHAR(64) NULL,
            duration VARCHAR(64) NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active SMALLINT NOT NULL DEFAULT 1
        )",
        "CREATE TABLE IF NOT EXISTS schedule_items (
            id $pk,
            name VARCHAR(255) NOT NULL,
            color VARCHAR(16) NOT NULL DEFAULT '#a78bfa',
            icon VARCHAR(32) NOT NULL DEFAULT 'algo',
            status VARCHAR(255) NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active SMALLINT NOT NULL DEFAULT 1
        )",
        "CREATE TABLE IF NOT EXISTS schedule_slots (
            id $pk,
            item_id $fk NOT NULL,
            day VARCHAR(4) NOT NULL,
            time_start VARCHAR(5) NOT NULL,
            time_end VARCHAR(5) NOT NULL,
            FOREIGN KEY (item_id) REFERENCES schedule_items(id) ON DELETE CASCADE
        )",
        "CREATE TABLE IF NOT EXISTS events (
            id $pk,
            title VARCHAR(255) NOT NULL,
            icon VARCHAR(32) NOT NULL DEFAULT 'zap',
            body TEXT NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active SMALLINT NOT NULL DEFAULT 1
        )",
        "CREATE TABLE IF NOT EXISTS applications (
            id $pk,
            name VARCHAR(255) NOT NULL,
            phone VARCHAR(64) NOT NULL,
            program VARCHAR(255) NULL,
            message TEXT NULL,
            status VARCHAR(16) NOT NULL DEFAULT 'new',
            admin_note TEXT NULL,
            ip VARCHAR(45) NULL,
            created_at VARCHAR(19) NOT NULL
        )",
        "CREATE TABLE IF NOT EXISTS login_attempts (
            id $pk,
            ip VARCHAR(45) NOT NULL,
            created_at VARCHAR(19) NOT NULL
        )",
    ];
    foreach ($tables as $sql) {
        $pdo->exec($sql . $tail);
    }

    $pdo->beginTransaction();
    try {
        db_seed($pdo);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function db_migration_2(PDO $pdo, array $types): void
{
    ['pk' => $pk, 'tail' => $tail] = $types;

    $tables = [
        "CREATE TABLE IF NOT EXISTS news (
            id $pk,
            title VARCHAR(255) NOT NULL,
            excerpt VARCHAR(500) NOT NULL DEFAULT '',
            body TEXT NOT NULL,
            image VARCHAR(255) NULL,
            published_at VARCHAR(10) NOT NULL,
            is_active SMALLINT NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0
        )",
        "CREATE TABLE IF NOT EXISTS teachers (
            id $pk,
            name VARCHAR(255) NOT NULL,
            role VARCHAR(255) NOT NULL DEFAULT '',
            bio TEXT NOT NULL,
            photo VARCHAR(255) NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active SMALLINT NOT NULL DEFAULT 1
        )",
        "CREATE TABLE IF NOT EXISTS faq (
            id $pk,
            question VARCHAR(500) NOT NULL,
            answer TEXT NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active SMALLINT NOT NULL DEFAULT 1
        )",
        "CREATE TABLE IF NOT EXISTS gallery (
            id $pk,
            image VARCHAR(255) NOT NULL,
            caption VARCHAR(255) NOT NULL DEFAULT '',
            sort_order INT NOT NULL DEFAULT 0,
            is_active SMALLINT NOT NULL DEFAULT 1,
            created_at VARCHAR(19) NOT NULL
        )",
    ];
    foreach ($tables as $sql) {
        $pdo->exec($sql . $tail);
    }
    $pdo->exec('ALTER TABLE applications ADD COLUMN consent_at VARCHAR(19) NULL');

    $seed = require __DIR__ . '/seed.php';
    $pdo->beginTransaction();
    try {
        $exists = $pdo->prepare('SELECT COUNT(*) FROM settings WHERE name = ?');
        $insert = $pdo->prepare('INSERT INTO settings (name, value) VALUES (?, ?)');
        foreach ($seed['settings_v2'] as $name => $value) {
            $exists->execute([$name]);
            if (!(int) $exists->fetchColumn()) {
                $insert->execute([$name, (string) $value]);
            }
        }
        $stmt = $pdo->prepare('INSERT INTO faq (question, answer, sort_order) VALUES (?, ?, ?)');
        foreach ($seed['faq'] as $i => [$q, $a]) {
            $stmt->execute([$q, $a, ($i + 1) * 10]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function db_migration_3(PDO $pdo, array $types): void
{
    $columns = [
        'settings' => ['value'],
        'programs' => ['title', 'short_text', 'description'],
        'events' => ['title', 'body'],
        'news' => ['title', 'excerpt', 'body'],
        'teachers' => ['role', 'bio'],
        'faq' => ['question', 'answer'],
        'gallery' => ['caption'],
    ];
    foreach ($columns as $table => $fields) {
        $set = implode(', ', array_map(static fn(string $c): string => "$c = REPLACE(REPLACE($c, ?, ?), ?, ?)", $fields));
        $params = array_merge(...array_fill(0, count($fields), ['ИТ-Куб', 'IT-Куб', 'ИТ-КУБ', 'IT-КУБ']));
        $pdo->prepare("UPDATE $table SET $set")->execute($params);
    }
}

function db_seed(PDO $pdo): void
{
    $seed = require __DIR__ . '/seed.php';

    $stmt = $pdo->prepare('INSERT INTO settings (name, value) VALUES (?, ?)');
    foreach ($seed['settings'] as $name => $value) {
        $stmt->execute([$name, (string) $value]);
    }
    $stmt->execute(['partners', implode("\n", $seed['partners'])]);

    $stmt = $pdo->prepare('INSERT INTO programs (slug, title, partner, accent, icon, short_text, description, age, duration, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($seed['programs'] as $i => $p) {
        $stmt->execute([$p['id'], $p['title'], $p['partner'], $p['accent'], $p['icon'], $p['short'], $p['description'], $p['age'] ?? null, $p['duration'] ?? null, ($i + 1) * 10]);
    }

    $item = $pdo->prepare('INSERT INTO schedule_items (name, color, icon, status, sort_order) VALUES (?, ?, ?, ?, ?)');
    $slot = $pdo->prepare('INSERT INTO schedule_slots (item_id, day, time_start, time_end) VALUES (?, ?, ?, ?)');
    foreach ($seed['schedule'] as $i => $row) {
        $item->execute([$row['name'], $row['color'], $row['icon'], $row['status'] ?? null, ($i + 1) * 10]);
        $itemId = (int) $pdo->lastInsertId();
        foreach ($row['slots'] as $day => $slots) {
            foreach ($slots as [$from, $to]) {
                $slot->execute([$itemId, $day, $from, $to]);
            }
        }
    }

    $stmt = $pdo->prepare('INSERT INTO events (title, icon, body, sort_order) VALUES (?, ?, ?, ?)');
    foreach ($seed['events'] as $i => $ev) {
        $stmt->execute([$ev['title'], $ev['icon'], $ev['text'], ($i + 1) * 10]);
    }
}
