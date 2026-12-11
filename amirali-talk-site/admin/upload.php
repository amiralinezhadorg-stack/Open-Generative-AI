<?php
// Image upload for the blog editor. Returns JSON {url} or {error}.
require dirname(__DIR__) . '/inc/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if (!is_admin()) {
    http_response_code(403);
    exit(json_encode(['error' => 'ابتدا وارد شوید.']));
}
csrf_check();
try {
    $path = save_image_upload('file');
    if (!$path) throw new RuntimeException('فایلی انتخاب نشده است.');
    echo json_encode(['url' => url($path), 'path' => $path], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (RuntimeException $e) {
    http_response_code(422);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
