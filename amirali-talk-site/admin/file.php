<?php
// Streams a receipt file to the logged-in admin only.
require dirname(__DIR__) . '/inc/bootstrap.php';
require_admin();
$o = row('SELECT receipt FROM orders WHERE id = ?', [(int)($_GET['id'] ?? 0)]);
$path = $o ? realpath(ROOT . '/' . $o['receipt']) : false;
$base = realpath(ROOT . '/uploads/receipts');
if (!$path || !$base || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) {
    http_response_code(404);
    exit('فایل پیدا نشد.');
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="receipt-' . (int)$_GET['id'] . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
readfile($path);
