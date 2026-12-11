<?php
require_once dirname(__DIR__) . '/inc/bootstrap.php';
require_once dirname(__DIR__) . '/inc/booking.php';
require_admin();
header('X-Robots-Tag: noindex, nofollow');

function admin_header(string $title, string $active = ''): void
{
    $pending = (int)q("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
    $menu = [
        ['index.php', 'home', 'داشبورد', 'dash'],
        ['orders.php', 'orders', 'سفارش‌ها و رزروها', 'orders'],
        ['courses.php', 'book', 'دوره‌ها', 'courses'],
        ['consult.php', 'calendar', 'مشاوره و زمان‌بندی', 'consult'],
        ['posts.php', 'pen', 'وبلاگ', 'posts'],
        ['testimonials.php', 'chat', 'نظرات', 'testi'],
        ['settings.php', 'settings', 'محتوا و تنظیمات سایت', 'settings'],
        ['settings.php?tab=social', 'link', 'لینک شبکه‌های اجتماعی', 'social'],
        ['settings.php?tab=payment', 'card', 'اطلاعات کارت', 'payment'],
        ['account.php', 'user', 'حساب کاربری', 'account'],
    ];
    ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> | پنل مدیریت</title>
<link rel="icon" href="<?= e(url('assets/img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body>
<div class="shell">
  <aside class="side" id="side">
    <a class="side-brand" href="<?= e(url('admin/index.php')) ?>"><img src="<?= e(url('assets/img/mark-light.png')) ?>" alt="<?= e(s('site_name')) ?>"></a>
    <nav>
      <?php foreach ($menu as [$href, $ic, $label, $key]): ?>
        <a href="<?= e(url('admin/' . $href)) ?>" class="<?= $active === $key ? 'on' : '' ?>">
          <?= icon($ic, 20) ?><span><?= e($label) ?></span>
          <?php if ($key === 'orders' && $pending): ?><b class="badge"><?= fa($pending) ?></b><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">
      <a href="<?= e(url('')) ?>" target="_blank"><?= icon('eye', 20) ?><span>مشاهده‌ی سایت</span></a>
      <form method="post" action="<?= e(url('admin/logout.php')) ?>"><?= csrf_field() ?><button type="submit"><?= icon('logout', 20) ?><span>خروج</span></button></form>
    </div>
  </aside>
  <div class="main">
    <header class="top">
      <button class="menu-btn" type="button" onclick="document.getElementById('side').classList.toggle('open')" aria-label="منو"><?= icon('menu', 22) ?></button>
      <h1><?= e($title) ?></h1>
    </header>
    <div class="content">
      <?php foreach (flash() as [$type, $msg]): ?>
        <div class="alert alert-<?= $type === 'ok' ? 'ok' : 'err' ?>" role="status"><?= e($msg) ?></div>
      <?php endforeach; ?>
<?php
}

function admin_footer(): void
{
    ?>
    </div>
  </div>
</div>
<script src="<?= e(asset('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
<?php
}

/** Image field: preview + file input + remove checkbox. */
function image_field(string $name, ?string $current, string $label, string $help = ''): string
{
    $h = '<div class="field img-field"><label>' . e($label) . '</label><div class="img-row">';
    $h .= '<div class="img-prev">' . ($current ? '<img src="' . e(media($current)) . '" alt="">' : '<span>بدون تصویر</span>') . '</div>';
    $h .= '<div><input type="file" name="' . e($name) . '" accept="image/jpeg,image/png,image/webp">';
    if ($current) $h .= '<label class="check"><input type="checkbox" name="remove_' . e($name) . '" value="1"> حذف تصویر فعلی</label>';
    if ($help) $h .= '<small>' . e($help) . '</small>';
    return $h . '</div></div></div>';
}

/** Handle an image_field on POST. Returns new value (path, '' when removed, or unchanged). */
function handle_image(string $name, ?string $current): string
{
    if (!empty($_POST['remove_' . $name])) return '';
    $new = save_image_upload($name);
    return $new ?? (string)$current;
}
