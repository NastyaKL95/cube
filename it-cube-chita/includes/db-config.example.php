<?php
// Copy to db-config.php to override database settings.
// Without this file the site uses SQLite at data/itcube.sqlite.
// The same keys can be set via environment variables: DB_DRIVER, DB_PATH, DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS.

return [
    'driver' => 'mysql',
    'host' => 'localhost',
    'port' => '3306',
    'name' => 'itcube',
    'user' => 'itcube',
    'pass' => 'change-me',
];
