<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('CONFIG_FILE', ROOT . '/config.php');

mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Tehran');

require_once __DIR__ . '/jalali.php';

if (!is_file(CONFIG_FILE)) {
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'install.php') {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        $base = preg_replace('~/(admin|api)$~', '', $base);
        header('Location: ' . $base . '/install.php');
        exit;
    }
    $CONFIG = null;
} else {
    $CONFIG = require CONFIG_FILE;
}

// ---------------------------------------------------------------- session
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    session_name('atk_sess');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

// ---------------------------------------------------------------- database
function db(): PDO
{
    static $pdo = null;
    global $CONFIG;
    if ($pdo) return $pdo;
    $pdo = make_pdo($CONFIG['db']);
    return $pdo;
}

function make_pdo(array $c): PDO
{
    $opts = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    if (($c['driver'] ?? 'mysql') === 'sqlite') {
        $path = $c['path'] ?? (ROOT . '/data/site.sqlite');
        $pdo = new PDO('sqlite:' . $path, null, null, $opts);
        $pdo->exec('PRAGMA journal_mode = WAL');
        return $pdo;
    }
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], (int)($c['port'] ?? 3306), $c['name']);
    $opts[PDO::ATTR_EMULATE_PREPARES] = false;
    return new PDO($dsn, $c['user'], $c['pass'], $opts);
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function row(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function rows(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

// ---------------------------------------------------------------- settings
function settings(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = default_settings();
        try {
            foreach (rows('SELECT k, v FROM settings') as $r) $cache[$r['k']] = $r['v'];
        } catch (Throwable $e) {
        }
    }
    return $cache;
}

function s(string $key, string $default = ''): string
{
    $all = settings();
    $v = $all[$key] ?? $default;
    return $v === null ? $default : (string)$v;
}

function set_setting(string $key, string $value): void
{
    q('REPLACE INTO settings (k, v) VALUES (?, ?)', [$key, $value]);
}

require_once __DIR__ . '/defaults.php';

// ---------------------------------------------------------------- output helpers
function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fa($s): string
{
    return strtr((string)$s, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
}

function en_digits($s): string
{
    return strtr((string)$s, [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ]);
}

function money($amount): string
{
    return fa(number_format((int)$amount, 0, '', '٬')) . ' تومان';
}

/** Paragraphs from plain text */
function nl2p(string $text): string
{
    $parts = preg_split('~\R{2,}~u', trim($text));
    $out = '';
    foreach ($parts as $p) {
        if (trim($p) === '') continue;
        $out .= '<p>' . nl2br(e(trim($p))) . '</p>';
    }
    return $out;
}

function lines(string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('~\R~u', $text)), fn($l) => $l !== ''));
}

function base_url(): string
{
    global $CONFIG;
    if (!empty($CONFIG['base_url'])) return rtrim($CONFIG['base_url'], '/');
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    $dir = preg_replace('~/(admin|api)$~', '', $dir);
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

/** Root-relative path for links and assets */
function url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        $base = preg_replace('~/(admin|api)$~', '', $dir);
    }
    return $base . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = ROOT . '/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 0;
    return url($path) . '?v=' . $v;
}

/** Uploaded media path stored in DB ("uploads/media/x.jpg") -> URL, or fallback */
function media(?string $path, string $fallback = ''): string
{
    if (!$path) return $fallback;
    if (preg_match('~^https?://~', $path)) return $path;
    return url($path);
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

function flash(?string $msg = null, string $type = 'ok')
{
    if ($msg !== null) {
        $_SESSION['flash'][] = [$type, $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ---------------------------------------------------------------- csrf
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        exit('نشست شما منقضی شده است. صفحه را دوباره بارگذاری کنید.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

// ---------------------------------------------------------------- validation
function normalize_phone(string $p): ?string
{
    $p = preg_replace('~[\s\-()]~', '', en_digits($p));
    if (preg_match('~^(\+98|0098|98)(9\d{9})$~', $p, $m)) $p = '0' . $m[2];
    if (preg_match('~^9\d{9}$~', $p)) $p = '0' . $p;
    return preg_match('~^09\d{9}$~', $p) ? $p : null;
}

function slugify(string $s): string
{
    $s = mb_strtolower(trim($s));
    $s = preg_replace('~[^\p{L}\p{N}]+~u', '-', $s);
    $s = trim($s, '-');
    return $s !== '' ? mb_substr($s, 0, 120) : 'post-' . time();
}

function order_code(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $c = '';
        for ($i = 0; $i < 8; $i++) $c .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        $c = 'AT-' . $c;
    } while (row('SELECT id FROM orders WHERE code = ?', [$c]));
    return $c;
}

// ---------------------------------------------------------------- social links
function social_networks(): array
{
    return [
        'instagram' => ['اینستاگرام', 'https://instagram.com/'],
        'youtube' => ['یوتیوب', 'https://youtube.com/@'],
        'linkedin' => ['لینکدین', 'https://linkedin.com/in/'],
        'whatsapp' => ['واتساپ', 'https://wa.me/'],
        'telegram' => ['تلگرام', 'https://t.me/'],
        'threads' => ['تردز', 'https://threads.net/@'],
    ];
}

/** Turn whatever the admin typed (URL, @handle, phone) into a working link. */
function social_url(string $net): string
{
    $v = trim(s('social_' . $net));
    if ($v === '') return '';
    if (preg_match('~^https?://~i', $v)) return $v;
    $nets = social_networks();
    if ($net === 'whatsapp') {
        $digits = preg_replace('~\D~', '', en_digits($v));
        if (str_starts_with($digits, '00')) $digits = substr($digits, 2);
        if (str_starts_with($digits, '09')) $digits = '98' . substr($digits, 1);
        return 'https://wa.me/' . $digits;
    }
    $v = ltrim($v, '@');
    return ($nets[$net][1] ?? '') . $v;
}

function whatsapp_link_for(string $phone, string $text): string
{
    $digits = preg_replace('~\D~', '', en_digits($phone));
    if (str_starts_with($digits, '0')) $digits = '98' . substr($digits, 1);
    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($text);
}

function icon(string $name, int $size = 20): string
{
    static $icons = null;
    if ($icons === null) $icons = require __DIR__ . '/icons.php';
    $p = $icons[$name] ?? '';
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $p . '</svg>';
}

// ---------------------------------------------------------------- uploads
/**
 * Save an uploaded image (re-encoded through GD so nothing executable survives).
 * Returns relative path like "uploads/media/abc.jpg", or null when no file. Throws on bad file.
 */
function save_image_upload(string $field, string $dir = 'uploads/media', int $maxW = 1800): ?string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('آپلود فایل ناموفق بود. حجم فایل را بررسی کنید.');
    if ($f['size'] > 8 * 1024 * 1024) throw new RuntimeException('حجم تصویر باید کمتر از ۸ مگابایت باشد.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!isset($map[$mime])) throw new RuntimeException('فقط تصویر JPG، PNG یا WEBP قابل قبول است.');
    $ext = $map[$mime];
    $img = match ($ext) {
        'jpg' => @imagecreatefromjpeg($f['tmp_name']),
        'png' => @imagecreatefrompng($f['tmp_name']),
        'webp' => @imagecreatefromwebp($f['tmp_name']),
        'gif' => @imagecreatefromgif($f['tmp_name']),
    };
    if (!$img) throw new RuntimeException('فایل تصویر معتبر نیست.');
    if ($ext === 'gif') $ext = 'png';
    $w = imagesx($img);
    $h = imagesy($img);
    if ($w > $maxW) {
        $nh = (int)round($h * $maxW / $w);
        $dst = imagecreatetruecolor($maxW, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $maxW, $nh, $w, $h);
        $img = $dst;
    } else {
        imagealphablending($img, false);
        imagesavealpha($img, true);
    }
    $name = date('Ym') . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
    $abs = ROOT . '/' . $dir;
    if (!is_dir($abs)) mkdir($abs, 0755, true);
    $ok = match ($ext) {
        'jpg' => imagejpeg($img, "$abs/$name", 86),
        'png' => imagepng($img, "$abs/$name", 8),
        'webp' => imagewebp($img, "$abs/$name", 86),
    };
    if (!$ok) throw new RuntimeException('ذخیره‌ی تصویر ممکن نشد. دسترسی پوشه‌ی uploads را بررسی کنید.');
    return $dir . '/' . $name;
}

/** Receipt: image (re-encoded) or PDF (kept, stored outside web access). */
function save_receipt_upload(string $field): string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) throw new RuntimeException('تصویر فیش واریزی را انتخاب کنید.');
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('آپلود فیش ناموفق بود. دوباره تلاش کنید.');
    if ($f['size'] > 6 * 1024 * 1024) throw new RuntimeException('حجم فیش باید کمتر از ۶ مگابایت باشد.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if ($mime === 'application/pdf') {
        $name = date('Ym') . '-' . bin2hex(random_bytes(10)) . '.pdf';
        if (!move_uploaded_file($f['tmp_name'], ROOT . '/uploads/receipts/' . $name)) throw new RuntimeException('ذخیره‌ی فیش ممکن نشد.');
        return 'uploads/receipts/' . $name;
    }
    return save_image_upload($field, 'uploads/receipts', 1600);
}

// ---------------------------------------------------------------- admin auth
function is_admin(): bool
{
    return !empty($_SESSION['admin']) && ($_SESSION['admin_ua'] ?? '') === md5($_SERVER['HTTP_USER_AGENT'] ?? '');
}

function require_admin(): void
{
    if (!is_admin()) redirect(url('admin/login.php'));
}

// ---------------------------------------------------------------- html sanitizer for blog posts
function clean_html(string $html): string
{
    $allowed = [
        'p' => [], 'br' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [],
        'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [], 'a' => ['href', 'target', 'rel'], 'img' => ['src', 'alt'],
        'figure' => [], 'figcaption' => [], 'code' => [], 'pre' => [], 'hr' => [],
    ];
    if (trim($html) === '') return '';
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $doc->getElementById('__root');
    if (!$root) return '';
    $walk = function (DOMNode $node) use (&$walk, $allowed, $doc) {
        for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
            $child = $node->childNodes->item($i);
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button'], true)) {
                    $node->removeChild($child);
                    continue;
                }
                $walk($child);
                if (!isset($allowed[$tag])) {
                    // unwrap: keep children, drop the element (div/span -> content)
                    $frag = $doc->createDocumentFragment();
                    while ($child->firstChild) $frag->appendChild($child->firstChild);
                    if (in_array($tag, ['div', 'section', 'article'], true)) {
                        $p = $doc->createElement('p');
                        $p->appendChild($frag);
                        $node->replaceChild($p, $child);
                    } else {
                        $node->replaceChild($frag, $child);
                    }
                    continue;
                }
                foreach (iterator_to_array($child->attributes) as $attr) {
                    $name = strtolower($attr->name);
                    if (!in_array($name, $allowed[$tag], true)) {
                        $child->removeAttribute($attr->name);
                        continue;
                    }
                    if (in_array($name, ['href', 'src'], true) && !preg_match('~^(https?://|/|uploads/|#|mailto:|tel:)~i', trim($attr->value))) {
                        $child->removeAttribute($attr->name);
                    }
                }
                if ($tag === 'a') {
                    $child->setAttribute('rel', 'noopener');
                }
            }
        }
    };
    $walk($root);
    $out = '';
    foreach ($root->childNodes as $c) $out .= $doc->saveHTML($c);
    return $out;
}
