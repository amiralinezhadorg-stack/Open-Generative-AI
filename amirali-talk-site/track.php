<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/booking.php';

$code = strtoupper(trim(en_digits((string)($_REQUEST['code'] ?? ''))));
if ($code !== '' && !str_starts_with($code, 'AT-')) $code = 'AT-' . $code;
$phoneRaw = (string)($_REQUEST['phone'] ?? '');
$o = null;
$error = '';

if ($code !== '' || $phoneRaw !== '') {
    // basic throttle against guessing
    $_SESSION['track_tries'] = ($_SESSION['track_tries'] ?? 0) + 1;
    if ($_SESSION['track_tries'] > 30) {
        $error = 'تعداد تلاش‌ها زیاد بود. چند دقیقه بعد دوباره امتحان کن.';
    } else {
        $phone = normalize_phone($phoneRaw);
        $o = ($phone && $code) ? row('SELECT * FROM orders WHERE code = ? AND phone = ?', [$code, $phone]) : null;
        if (!$o) $error = 'سفارشی با این کد پیگیری و شماره موبایل پیدا نشد. هر دو را دوباره بررسی کن.';
        else $_SESSION['track_tries'] = 0;
    }
}

$recent = array_keys($_SESSION['my_orders'] ?? []);
page_header(['title' => 'پیگیری سفارش', 'description' => 'وضعیت خرید دوره یا رزرو مشاوره را با کد پیگیری ببین.', 'noindex' => (bool)$o]);
?>
<section class="page-hero">
  <div class="wrap">
    <h1>پیگیری سفارش</h1>
    <p>کد پیگیری و شماره موبایلی که موقع ثبت سفارش وارد کردی را بنویس.</p>
  </div>
</section>

<div class="page-body">
  <div class="narrow">
    <?php if (!empty($_GET['sent']) && $o): ?>
      <div class="alert alert-ok" role="status"><?= icon('check', 20) ?><div>فیش دریافت شد. بعد از بررسی، نتیجه همین‌جا نمایش داده می‌شود. کد پیگیری را نگه دار.</div></div>
    <?php endif; ?>

    <form method="get" class="card" action="<?= e(url('track.php')) ?>">
      <div class="row2">
        <div class="field">
          <label for="code">کد پیگیری</label>
          <input id="code" name="code" dir="ltr" required placeholder="AT-XXXXXXXX" value="<?= e($code) ?>" autocapitalize="characters">
        </div>
        <div class="field">
          <label for="phone">شماره موبایل</label>
          <input id="phone" name="phone" dir="ltr" required inputmode="tel" placeholder="09xxxxxxxxx" value="<?= e($phoneRaw) ?>">
        </div>
      </div>
      <button class="btn btn-yellow" type="submit"><?= icon('search', 18) ?> نمایش وضعیت</button>
      <?php if ($error): ?><div class="alert alert-err" role="alert" style="margin:18px 0 0"><div><?= e($error) ?></div></div><?php endif; ?>
      <?php if (!$o && $recent): ?>
        <p class="hint" style="margin:18px 0 0">سفارش‌های اخیر تو در این مرورگر: <?php foreach ($recent as $rc): ?><a href="<?= e(url('pay.php?code=' . rawurlencode($rc))) ?>" style="color:var(--yellow);margin-inline-end:10px" dir="ltr"><?= e($rc) ?></a><?php endforeach; ?></p>
      <?php endif; ?>
    </form>

    <?php if ($o):
        $st = $o['status'];
        $steps = [
            ['ثبت سفارش', true],
            ['ارسال فیش', in_array($st, ['pending', 'approved', 'rejected'], true)],
            [$st === 'rejected' ? 'فیش تأیید نشد' : 'تأیید پرداخت', $st === 'approved'],
            [$o['kind'] === 'course' ? 'دسترسی به دوره' : 'دریافت لینک جلسه', $st === 'approved' && $o['delivery_link']],
        ];
    ?>
      <div class="card">
        <h2><?= icon('orders', 22) ?> سفارش <span dir="ltr"><?= e($o['code']) ?></span></h2>
        <dl class="sum">
          <div><dt><?= $o['kind'] === 'course' ? 'دوره' : 'مشاوره' ?></dt><dd><?= e($o['item_title']) ?></dd></div>
          <?php if ($o['kind'] === 'consult'): ?><div><dt>زمان جلسه</dt><dd><?= jdate_str($o['slot_date'], true) ?>، ساعت <?= fa($o['slot_time']) ?></dd></div><?php endif; ?>
          <div><dt>تاریخ ثبت</dt><dd><?= jdate_str($o['created_at'], false, true) ?></dd></div>
          <div><dt>مبلغ</dt><dd><?= money($o['amount']) ?></dd></div>
          <div><dt>وضعیت</dt><dd><span class="status st-<?= e($st) ?>"><?= e(ORDER_STATUS[$st] ?? $st) ?></span></dd></div>
        </dl>

        <ol class="timeline">
          <?php foreach ($steps as [$label, $done]): ?><li class="<?= $done ? 'done' : '' ?>"><?= e($label) ?></li><?php endforeach; ?>
        </ol>

        <?php if ($st === 'unpaid' || $st === 'rejected'): ?>
          <?php if ($st === 'rejected' && $o['admin_note']): ?><div class="alert alert-err"><div>دلیل: <?= e($o['admin_note']) ?></div></div><?php endif; ?>
          <a class="btn btn-yellow" href="<?= e(url('pay.php?code=' . rawurlencode($o['code']))) ?>"><?= icon('upload', 18) ?> <?= $st === 'rejected' ? 'ارسال دوباره‌ی فیش' : 'پرداخت و ارسال فیش' ?></a>
        <?php elseif ($st === 'pending'): ?>
          <p class="hint">فیش تو در صف بررسی است. معمولاً کمتر از ۲۴ ساعت طول می‌کشد.</p>
        <?php elseif ($st === 'approved'): ?>
          <div class="deliver">
            <h3><?= $o['kind'] === 'course' ? 'دسترسی به دوره فعال شد' : 'جلسه‌ی مشاوره تأیید شد' ?></h3>
            <?php if ($o['admin_note']): ?><p style="margin:0"><?= nl2br(e($o['admin_note'])) ?></p><?php endif; ?>
            <?php if ($o['delivery_link']): ?>
              <a class="btn btn-black" href="<?= e($o['delivery_link']) ?>" target="_blank" rel="noopener"><?= icon('link', 18) ?> <?= $o['kind'] === 'course' ? 'ورود به دوره' : 'ورود به جلسه' ?></a>
            <?php else: ?>
              <p style="margin:0">لینک به‌زودی همین‌جا قرار می‌گیرد.</p>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php page_footer();
