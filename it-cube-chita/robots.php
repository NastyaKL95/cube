<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';

header('Content-Type: text/plain; charset=UTF-8');

echo "User-agent: *\n";
echo "Disallow: /admin/\n";
echo "Disallow: /contacts.php?sent=\n";
echo "\n";
echo 'Sitemap: ' . site_url('sitemap.xml') . "\n";
