<?php
require __DIR__ . '/inc/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
$b = base_url();
$urls = [[$b . '/', date('Y-m-d')], [$b . '/booking.php', null], [$b . '/blog.php', null]];
foreach (rows('SELECT slug, created_at FROM courses WHERE active = 1') as $c) $urls[] = [$b . '/course.php?slug=' . rawurlencode($c['slug']), substr((string)$c['created_at'], 0, 10)];
foreach (rows('SELECT slug, updated_at FROM posts WHERE published = 1 ORDER BY created_at DESC') as $p) $urls[] = [$b . '/post.php?slug=' . rawurlencode($p['slug']), substr((string)$p['updated_at'], 0, 10)];
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as [$loc, $mod]) {
    echo '  <url><loc>' . htmlspecialchars($loc, ENT_XML1) . '</loc>' . ($mod ? '<lastmod>' . $mod . '</lastmod>' : '') . "</url>\n";
}
echo '</urlset>';
