<?php
require __DIR__ . '/inc/bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\nDisallow: /admin/\nDisallow: /pay.php\nDisallow: /track.php\nDisallow: /install.php\n\nSitemap: " . base_url() . "/sitemap.php\n";
