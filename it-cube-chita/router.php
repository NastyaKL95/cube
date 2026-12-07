<?php
declare(strict_types=1);

// Router for the built-in dev server (php -S localhost:8080 router.php),
// which ignores .htaccess rules.
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

if (preg_match('#^/(includes|data)(/|$)|^/admin/_|/\.|\.(sqlite3?|db|sql|md)$|^/uploads/(?!.*\.(jpe?g|png|webp)$)#i', $path)) {
    http_response_code(403);
    exit('Forbidden');
}

$rewrites = ['/sitemap.xml' => 'sitemap.php', '/robots.txt' => 'robots.php'];
if (isset($rewrites[$path])) {
    require __DIR__ . '/' . $rewrites[$path];
    return true;
}

if ($path === '/admin' || $path === '/admin/') {
    require __DIR__ . '/admin/index.php';
    return true;
}

if (!is_file(__DIR__ . $path) && !is_file(__DIR__ . rtrim($path, '/') . '/index.php')) {
    require __DIR__ . '/404.php';
    return true;
}

return false;
