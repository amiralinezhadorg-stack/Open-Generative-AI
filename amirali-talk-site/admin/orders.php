<?php
require __DIR__ . '/_layout.php';

$id = (int)($_GET['id'] ?? 0);

if (is_post()) {
    csrf_check();
    $oid = (int)post('id');
    $o = row('SELECT * FROM orders WHERE id = ?', [$oid]);
    if (!$o) redirect('orders.php');
    $act = post('action');
    if ($act === 'approve') {
        $link = post('delivery_link');
        if ($link !== '' && !preg_match('~^https?://~i', $link)) {
            flash('لینک باید با http:// یا https:// شروع شود.', 'err');
            redirect('orders.php?id=' . $oid);
        }
        q("UPDATE orders SET status = 'approved', delivery_link = ?, admin_note = ?, updated_at = ? WHERE id = ?", [$link, post('admin_note'), now(), $oid]);
        flash('سفارش تأیید شد. مشتری حالا لینک را در صفحه‌ی پیگیری می‌بیند.');
    } elseif ($act === 'reject') {
        q("UPDATE orders SET status = 'rejected', admin_note = ?, updated_at = ? WHERE id = ?", [post('admin_note'), now(), $oid]);
        flash('فیش رد شد. مشتری می‌تواند فیش جدید بفرستد.');
    } elseif ($act === 'pending') {
        q("UPDATE orders SET status = 'pending', updated_at = ? WHERE id = ?", [now(), $oid]);
        flash('سفارش به حالت «در حال بررسی» برگشت.');
    } elseif ($act === 'delete') {
        if ($o['receipt'] && is_file(ROOT . '/' . $o['receipt'])) @unlink(ROOT . '/' . $o['receipt']);
        q('DELETE FROM orders WHERE id = ?', [$oid]);
        flash('سفارش حذف شد.');
        redirect('orders.php');
    }
    redirect('orders.php?id=' . $oid);
}

if ($id) {
    $o = row('SELECT * FROM orders WHERE id = ?', [$id]);
    if (!$o) redirect('orders.php');
    $defaultLink = $o['delivery_link'];
    if (!$defaultLink) {
        $defaultLink = $o['kind'] === 'course'
            ? (string)(row('SELECT access_link FROM courses WHERE id = ?', [(int)$o['item_id']])['access_link'] ?? '')
            : s('consult_meeting_link');
    }
    $trackUrl = base_url() . '/track.php?code=' . rawurlencode($o['code']) . '&phone=' . rawurlencode($o['phone']);
    $msg = 'سلام ' . $o['name'] . "\n" . ($o['kind'] === 'course'
            ? 'پرداخت شما برای «' . $o['item_title'] . '» تأیید شد.'
            : 'جلسه‌ی مشاوره‌ی شما برای ' . jdate_str($o['slot_date'], true) . ' ساعت ' . fa($o['slot_time']) . ' تأیید شد.')
        . "\n" . ($o['delivery_link'] ? 'لینک: ' . $o['delivery_link'] . "\n" : '') . 'پیگیری سفارش: ' . $trackUrl;
    $isPdf = $o['receipt'] && str_ends_with($o['receipt'], '.pdf');

    admin_header('سفارش ' . $o['code'], 'orders');
    ?>
    <a class="link back-link" href="orders.php"><?= icon('chev-r', 16) ?> بازگشت به فهرست</a>
    <div class="grid2 order-view">
      <section class="panel">
        <div class="panel-head"><h2><?= $o['kind'] === 'course' ? 'خرید دوره' : 'رزرو مشاوره' ?></h2><span class="status st-<?= e($o['status']) ?>"><?= e(ORDER_STATUS[$o['status']]) ?></span></div>
        <dl class="dl">
          <dt>کد پیگیری</dt><dd dir="ltr"><?= e($o['code']) ?></dd>
          <dt>مورد</dt><dd><?= e($o['item_title']) ?></dd>
          <dt>مبلغ</dt><dd><strong><?= money($o['amount']) ?></strong></dd>
          <?php if ($o['kind'] === 'consult'): ?><dt>زمان جلسه</dt><dd><strong><?= jdate_str($o['slot_date'], true) ?>، ساعت <?= fa($o['slot_time']) ?></strong></dd><?php endif; ?>
          <dt>نام</dt><dd><?= e($o['name']) ?></dd>
          <dt>موبایل</dt><dd><a href="tel:<?= e($o['phone']) ?>" dir="ltr"><?= e($o['phone']) ?></a></dd>
          <?php if ($o['email']): ?><dt>ایمیل</dt><dd><a href="mailto:<?= e($o['email']) ?>"><?= e($o['email']) ?></a></dd><?php endif; ?>
          <?php if ($o['extra']): ?><dt><?= e(s('consult_extra_field', 'توضیح')) ?></dt><dd><?= e($o['extra']) ?></dd><?php endif; ?>
          <dt>ثبت سفارش</dt><dd><?= jdate_str($o['created_at'], false, true) ?></dd>
          <?php if ($o['paid_at']): ?><dt>ارسال فیش</dt><dd><?= jdate_str($o['paid_at'], false, true) ?></dd><?php endif; ?>
          <?php if ($o['payer_card']): ?><dt>۴ رقم آخر کارت</dt><dd dir="ltr"><?= e(fa($o['payer_card'])) ?></dd><?php endif; ?>
        </dl>
        <?php if ($o['problem']): ?>
          <h3 class="sub">شرح مشکل</h3>
          <div class="note"><?= nl2br(e($o['problem'])) ?></div>
        <?php endif; ?>
        <div class="actions-row">
          <a class="btn btn-ghost btn-sm" href="<?= e(whatsapp_link_for($o['phone'], $msg)) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 18) ?> پیام در واتساپ</a>
          <button class="btn btn-ghost btn-sm" type="button" data-copy="<?= e($trackUrl) ?>"><?= icon('copy', 18) ?> <span>کپی لینک پیگیری</span></button>
        </div>
      </section>

      <section class="panel">
        <h2>فیش واریزی</h2>
        <?php if ($o['receipt']): ?>
          <?php if ($isPdf): ?>
            <a class="btn btn-ghost" href="file.php?id=<?= (int)$o['id'] ?>" target="_blank"><?= icon('eye', 18) ?> باز کردن فایل PDF</a>
          <?php else: ?>
            <a href="file.php?id=<?= (int)$o['id'] ?>" target="_blank" class="receipt"><img src="file.php?id=<?= (int)$o['id'] ?>" alt="فیش واریزی"></a>
          <?php endif; ?>
        <?php else: ?>
          <p class="muted">مشتری هنوز فیش ارسال نکرده است.</p>
        <?php endif; ?>

        <form method="post" class="decide">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
          <div class="field">
            <label for="delivery_link"><?= $o['kind'] === 'course' ? 'لینک دسترسی به دوره' : 'لینک جلسه (گوگل‌میت، اسکای‌روم و...)' ?></label>
            <input id="delivery_link" name="delivery_link" dir="ltr" value="<?= e($defaultLink) ?>" placeholder="https://">
            <small>مشتری بعد از تأیید، این لینک را در صفحه‌ی پیگیری می‌بیند. پیش‌فرض از تنظیمات <?= $o['kind'] === 'course' ? 'دوره' : 'مشاوره' ?> پر می‌شود.</small>
          </div>
          <div class="field">
            <label for="admin_note">پیام برای مشتری</label>
            <textarea id="admin_note" name="admin_note" rows="3" placeholder="مثلاً رمز ورود، توضیح، یا دلیل رد فیش"><?= e($o['admin_note']) ?></textarea>
          </div>
          <div class="actions-row">
            <button class="btn btn-yellow" name="action" value="approve" type="submit"><?= icon('check', 18) ?> <?= $o['status'] === 'approved' ? 'ذخیره‌ی تغییرات' : 'تأیید و ارسال لینک' ?></button>
            <?php if ($o['status'] !== 'rejected'): ?><button class="btn btn-danger" name="action" value="reject" type="submit" data-confirm="فیش رد شود؟ مشتری پیام شما را می‌بیند و می‌تواند فیش جدید بفرستد.">رد فیش</button><?php endif; ?>
            <?php if ($o['status'] === 'approved' || $o['status'] === 'rejected'): ?><button class="btn btn-ghost" name="action" value="pending" type="submit">برگرداندن به بررسی</button><?php endif; ?>
          </div>
          <button class="btn-text danger" name="action" value="delete" type="submit" data-confirm="این سفارش برای همیشه حذف شود؟"><?= icon('trash', 16) ?> حذف سفارش</button>
        </form>
      </section>
    </div>
    <?php
    admin_footer();
    exit;
}

// ---------------------------------------------------------------- list
$status = (string)($_GET['status'] ?? '');
$kind = (string)($_GET['kind'] ?? '');
$search = trim((string)($_GET['q'] ?? ''));
$where = '1=1';
$params = [];
if (isset(ORDER_STATUS[$status])) { $where .= ' AND status = ?'; $params[] = $status; }
if (in_array($kind, ['course', 'consult'], true)) { $where .= ' AND kind = ?'; $params[] = $kind; }
if ($search !== '') {
    $where .= ' AND (code LIKE ? OR name LIKE ? OR phone LIKE ?)';
    $like = '%' . en_digits($search) . '%';
    array_push($params, $like, '%' . $search . '%', $like);
}
$page = max(1, (int)($_GET['page'] ?? 1));
$per = 30;
$total = (int)q("SELECT COUNT(*) FROM orders WHERE $where", $params)->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$off = ($page - 1) * $per;
$list = rows("SELECT * FROM orders WHERE $where ORDER BY CASE status WHEN 'pending' THEN 0 ELSE 1 END, updated_at DESC LIMIT $per OFFSET $off", $params);
$counts = [];
foreach (rows('SELECT status, COUNT(*) n FROM orders GROUP BY status') as $r) $counts[$r['status']] = (int)$r['n'];

admin_header('سفارش‌ها و رزروها', 'orders');
?>
<div class="tabs">
  <a href="orders.php" class="<?= $status === '' ? 'on' : '' ?>">همه</a>
  <?php foreach (ORDER_STATUS as $k => $label): ?>
    <a href="orders.php?status=<?= $k ?>" class="<?= $status === $k ? 'on' : '' ?>"><?= e($label) ?> <b><?= fa($counts[$k] ?? 0) ?></b></a>
  <?php endforeach; ?>
</div>
<form class="filters" method="get">
  <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
  <select name="kind" onchange="this.form.submit()">
    <option value="">دوره و مشاوره</option>
    <option value="course" <?= $kind === 'course' ? 'selected' : '' ?>>فقط دوره‌ها</option>
    <option value="consult" <?= $kind === 'consult' ? 'selected' : '' ?>>فقط مشاوره‌ها</option>
  </select>
  <input name="q" value="<?= e($search) ?>" placeholder="جستجو با کد، نام یا موبایل">
  <button class="btn btn-ghost btn-sm" type="submit"><?= icon('search', 16) ?> جستجو</button>
</form>

<section class="panel">
  <?php if ($list): ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>کد</th><th>نام</th><th>موبایل</th><th>مورد</th><th>زمان جلسه</th><th>مبلغ</th><th>وضعیت</th><th>ثبت</th></tr></thead>
    <tbody>
    <?php foreach ($list as $o): ?>
      <tr onclick="location.href='orders.php?id=<?= (int)$o['id'] ?>'">
        <td dir="ltr"><a href="orders.php?id=<?= (int)$o['id'] ?>"><?= e($o['code']) ?></a></td>
        <td><?= e($o['name']) ?></td>
        <td dir="ltr"><?= e($o['phone']) ?></td>
        <td><?= $o['kind'] === 'course' ? 'دوره' : 'مشاوره' ?>: <?= e($o['item_title']) ?></td>
        <td><?= $o['kind'] === 'consult' ? jdate_str($o['slot_date']) . '، ' . fa($o['slot_time']) : '-' ?></td>
        <td><?= money($o['amount']) ?></td>
        <td><span class="status st-<?= e($o['status']) ?>"><?= e(ORDER_STATUS[$o['status']] ?? $o['status']) ?></span></td>
        <td><?= jdate_str($o['created_at']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if ($pages > 1): ?>
    <nav class="pager"><?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="?<?= e(http_build_query(array_merge($_GET, ['page' => $i]))) ?>"><?= fa($i) ?></a><?php endfor; ?></nav>
  <?php endif; ?>
  <?php else: ?>
    <p class="muted">سفارشی با این فیلتر پیدا نشد.</p>
  <?php endif; ?>
</section>
<?php admin_footer();
