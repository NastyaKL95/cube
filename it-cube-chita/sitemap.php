<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/xml; charset=UTF-8');

$urls = [
    ['', '1.0', 'weekly'],
    ['about.php', '0.8', 'monthly'],
    ['programs.php', '0.9', 'monthly'],
    ['schedule.php', '0.9', 'weekly'],
    ['news.php', '0.7', 'weekly'],
    ['gallery.php', '0.5', 'monthly'],
    ['contacts.php', '0.8', 'monthly'],
    ['privacy.php', '0.2', 'yearly'],
];
if (db_value('SELECT COUNT(*) FROM teachers WHERE is_active = 1')) {
    $urls[] = ['teachers.php', '0.6', 'monthly'];
}

echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as [$path, $priority, $freq]): ?>
    <url><loc><?= e(site_url($path)) ?></loc><changefreq><?= $freq ?></changefreq><priority><?= $priority ?></priority></url>
<?php endforeach; ?>
<?php foreach (get_news() as $n): ?>
    <url><loc><?= e(site_url('news.php?id=' . (int) $n['id'])) ?></loc><lastmod><?= e($n['published_at']) ?></lastmod><priority>0.5</priority></url>
<?php endforeach; ?>
</urlset>
