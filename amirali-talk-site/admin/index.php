<?php
require __DIR__ . '/_layout.php';

$count = fn(string $where, array $p = []) => (int)q("SELECT COUNT(*) FROM orders WHERE $where", $p)->fetchColumn();
$pending = $count("status = 'pending'");
$today = date('Y-m-d');
$upcoming = rows("SELECT * FROM orders WHERE kind = 'consult' AND status IN ('approved','pending') AND slot_date >= ? ORDER BY slot_date, slot_time LIMIT 6", [$today]);
$monthStart = date('Y-m-d', strtotime('-30 days'));
$revenue30 = (int)q("SELECT COALESCE(SUM(amount),0) FROM orders WHERE status = 'approved' AND updated_at >= ?", [$monthStart])->fetchColumn();
$revenueAll = (int)q("SELECT COALESCE(SUM(amount),0) FROM orders WHERE status = 'approved'")->fetchColumn();
$coursesSold = $count("status = 'approved' AND kind = 'course'");
$consults = $count("status = 'approved' AND kind = 'consult'");
$recent = rows("SELECT * FROM orders WHERE status <> 'unpaid' ORDER BY updated_at DESC LIMIT 8");

$missing = [];
if (preg_match('~^6037000000000000$~', preg_replace('~\D~', '', s('card_number')))) $missing[] = ['settings.php?tab=payment', 'شماره کارت واقعی را وارد کن'];
$hasSocial = false;
foreach (array_keys(social_networks()) as $n) if (s('social_' . $n)) $hasSocial = true;
if (!$hasSocial) $missing[] = ['settings.php?tab=social', 'لینک شبکه‌های اجتماعی را وارد کن'];
if (!s('hero_image')) $missing[] = ['settings.php?tab=home', 'عکس پرتره‌ی صفحه‌ی اول را بارگذاری کن'];
if (str_contains(s('about_text'), 'متن نمونه')) $missing[] = ['settings.php?tab=about', 'متن «درباره من» را بنویس'];
if (row("SELECT id FROM courses WHERE title LIKE '%(نمونه)%'")) $missing[] = ['courses.php', 'اطلاعات واقعی دوره‌ها را وارد کن'];
if (!s('consult_meeting_link')) $missing[] = ['consult.php', 'لینک پیش‌فرض جلسه‌ی آنلاین را وارد کن'];

admin_header('داشبورد', 'dash');
?>
<?php if (!empty($_GET['welcome'])): ?>
  <div class="alert alert-ok">نصب کامل شد. از فهرست زیر شروع کن تا اطلاعات واقعی جای متن‌های نمونه بنشیند.</div>
<?php endif; ?>

<div class="kpis">
  <a class="kpi <?= $pending ? 'hot' : '' ?>" href="orders.php?status=pending"><span>فیش‌های منتظر بررسی</span><strong><?= fa($pending) ?></strong></a>
  <div class="kpi"><span>درآمد ۳۰ روز اخیر</span><strong><?= money($revenue30) ?></strong></div>
  <div class="kpi"><span>دوره‌های فروخته‌شده</span><strong><?= fa($coursesSold) ?></strong></div>
  <div class="kpi"><span>جلسه‌های تأییدشده</span><strong><?= fa($consults) ?></strong></div>
</div>

<div class="grid2">
  <?php if ($missing): ?>
  <section class="panel">
    <h2>کارهای باقی‌مانده برای راه‌اندازی</h2>
    <ul class="todo">
      <?php foreach ($missing as [$href, $label]): ?><li><a href="<?= e($href) ?>"><?= icon('chev-l', 16) ?> <?= e($label) ?></a></li><?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>

  <section class="panel">
    <h2>جلسه‌های پیش رو</h2>
    <?php if ($upcoming): ?>
      <ul class="list">
        <?php foreach ($upcoming as $o): ?>
          <li><a href="orders.php?id=<?= (int)$o['id'] ?>">
            <strong><?= jdate_str($o['slot_date'], true) ?>، <?= fa($o['slot_time']) ?></strong>
            <span><?= e($o['name']) ?> - <?= e($o['item_title']) ?></span>
            <em class="status st-<?= e($o['status']) ?>"><?= e(ORDER_STATUS[$o['status']]) ?></em>
          </a></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?><p class="muted">جلسه‌ای در پیش نیست.</p><?php endif; ?>
  </section>
</div>

<section class="panel">
  <div class="panel-head"><h2>آخرین فعالیت‌ها</h2><a href="orders.php" class="link">همه‌ی سفارش‌ها</a></div>
  <?php if ($recent): ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>کد</th><th>نام</th><th>مورد</th><th>مبلغ</th><th>وضعیت</th><th>به‌روزرسانی</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $o): ?>
      <tr onclick="location.href='orders.php?id=<?= (int)$o['id'] ?>'">
        <td dir="ltr"><a href="orders.php?id=<?= (int)$o['id'] ?>"><?= e($o['code']) ?></a></td>
        <td><?= e($o['name']) ?></td>
        <td><?= $o['kind'] === 'course' ? 'دوره' : 'مشاوره' ?>: <?= e($o['item_title']) ?></td>
        <td><?= money($o['amount']) ?></td>
        <td><span class="status st-<?= e($o['status']) ?>"><?= e(ORDER_STATUS[$o['status']]) ?></span></td>
        <td><?= jdate_str($o['updated_at'], false, true) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php else: ?><p class="muted">هنوز سفارشی با فیش ثبت نشده است.</p><?php endif; ?>
  <p class="muted" style="margin-top:12px">مجموع درآمد تأییدشده: <?= money($revenueAll) ?></p>
</section>
<?php admin_footer();
