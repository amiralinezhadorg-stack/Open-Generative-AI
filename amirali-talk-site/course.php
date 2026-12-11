<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$slug = (string)($_GET['slug'] ?? '');
$c = row('SELECT * FROM courses WHERE slug = ? AND active = 1', [$slug]);
if (!$c) {
    http_response_code(404);
    page_header(['title' => 'دوره پیدا نشد']);
    echo '<section class="page-hero"><div class="wrap"><h1>این دوره پیدا نشد</h1><p>ممکن است آدرس اشتباه باشد یا دوره غیرفعال شده باشد.</p></div></section><div class="page-body"><div class="wrap"><a class="btn btn-yellow" href="' . e(url('') . '#courses') . '">دیدن دوره‌ها</a></div></div>';
    page_footer();
    exit;
}

$price = ($c['sale_price'] > 0 && $c['sale_price'] < $c['price']) ? (int)$c['sale_price'] : (int)$c['price'];
$errors = [];
$old = ['name' => '', 'phone' => '', 'email' => ''];

if (is_post()) {
    csrf_check();
    foreach ($old as $k => $_) $old[$k] = post($k);
    $phone = normalize_phone($old['phone']);
    if (mb_strlen($old['name']) < 3) $errors[] = 'نام و نام خانوادگی را کامل بنویس.';
    if (!$phone) $errors[] = 'شماره موبایل را به شکل ۰۹۱۲۳۴۵۶۷۸۹ وارد کن.';
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'ایمیل معتبر نیست.';
    if (!$errors) {
        $code = order_code();
        q('INSERT INTO orders (code, kind, item_id, item_title, amount, name, phone, email, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)', [
            $code, 'course', (int)$c['id'], $c['title'], $price, mb_substr($old['name'], 0, 200), $phone, mb_substr($old['email'], 0, 200), 'unpaid', now(), now(),
        ]);
        $_SESSION['my_orders'][$code] = true;
        redirect(url('pay.php?code=' . rawurlencode($code)));
    }
}

$canonical = base_url() . '/course.php?slug=' . rawurlencode($c['slug']);
page_header([
    'title' => $c['title'],
    'description' => $c['summary'],
    'canonical' => $canonical,
    'image' => $c['image'] ? base_url() . '/' . $c['image'] : null,
    'jsonld' => [
        '@context' => 'https://schema.org',
        '@type' => 'Course',
        'name' => $c['title'],
        'description' => $c['summary'],
        'provider' => ['@type' => 'Person', 'name' => s('site_name'), 'url' => base_url() . '/'],
        'offers' => ['@type' => 'Offer', 'price' => $price * 10, 'priceCurrency' => 'IRR', 'url' => $canonical],
    ],
]);
?>
<section class="page-hero">
  <div class="wrap">
    <nav class="crumbs" aria-label="مسیر"><a href="<?= e(url('')) ?>">خانه</a><span>/</span><a href="<?= e(url('') . '#courses') ?>">دوره‌ها</a><span>/</span><span><?= e($c['title']) ?></span></nav>
    <h1><?= e($c['title']) ?></h1>
    <p><?= e($c['summary']) ?></p>
  </div>
</section>

<div class="page-body">
  <div class="wrap course-page">
    <div>
      <div class="cover"><?= $c['image'] ? '<img src="' . e(media($c['image'])) . '" alt="' . e($c['title']) . '">' : cover_placeholder($c['title'], (int)$c['id']) ?></div>
      <div class="prose"><?= nl2p((string)$c['description']) ?></div>
      <?php if ($f = lines((string)$c['features'])): ?>
        <div class="card" style="margin-top:28px">
          <h2><?= icon('book', 22) ?> در این دوره</h2>
          <ul class="ticks"><?php foreach ($f as $x): ?><li><?= icon('check', 18) ?><?= e($x) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>
    </div>

    <form method="post" class="card sticky-card" novalidate>
      <?= csrf_field() ?>
      <h2><?= icon('card', 22) ?> خرید دوره</h2>
      <dl class="sum">
        <?php if ($price !== (int)$c['price']): ?><div><dt>قیمت اصلی</dt><dd><del><?= money($c['price']) ?></del></dd></div><?php endif; ?>
        <div class="total"><dt>مبلغ قابل پرداخت</dt><dd><?= $price > 0 ? money($price) : 'رایگان' ?></dd></div>
      </dl>
      <?php if ($errors): ?>
        <div class="alert alert-err" role="alert" style="margin-top:14px"><div><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div></div>
      <?php endif; ?>
      <div class="field" style="margin-top:16px">
        <label for="name">نام و نام خانوادگی <span class="req">*</span></label>
        <input id="name" name="name" required autocomplete="name" value="<?= e($old['name']) ?>">
      </div>
      <div class="field">
        <label for="phone">موبایل <span class="req">*</span></label>
        <input id="phone" name="phone" required inputmode="tel" dir="ltr" autocomplete="tel" placeholder="09xxxxxxxxx" value="<?= e($old['phone']) ?>">
        <small>برای پیگیری سفارش به این شماره نیاز داری.</small>
      </div>
      <div class="field">
        <label for="email">ایمیل</label>
        <input id="email" name="email" type="email" dir="ltr" autocomplete="email" value="<?= e($old['email']) ?>">
      </div>
      <button class="btn btn-yellow btn-block btn-lg" type="submit">ثبت سفارش و رفتن به پرداخت</button>
      <p class="hint" style="margin:12px 0 0">پرداخت به صورت کارت‌به‌کارت است. بعد از تأیید فیش، لینک دوره در صفحه‌ی پیگیری سفارش نمایش داده می‌شود.</p>
    </form>
  </div>
</div>
<?php page_footer();
