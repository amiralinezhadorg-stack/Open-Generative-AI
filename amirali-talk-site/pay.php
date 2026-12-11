<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/booking.php';

$code = strtoupper(trim((string)($_GET['code'] ?? '')));
$o = $code ? row('SELECT * FROM orders WHERE code = ?', [$code]) : null;
if (!$o) redirect(url('track.php'));
if ($o['status'] === 'approved') redirect(url('track.php?code=' . rawurlencode($code) . '&phone=' . rawurlencode($o['phone'])));

$errors = [];
$canUpload = in_array($o['status'], ['unpaid', 'rejected'], true);

// an unpaid consultation whose hold expired: make sure the time is still free
$slotLost = false;
if ($o['kind'] === 'consult' && $o['status'] !== 'pending') {
    $holdMin = max(10, (int)s('consult_hold_minutes', '60'));
    $expired = $o['status'] === 'rejected' || strtotime($o['created_at']) < time() - $holdMin * 60;
    if ($expired && !slot_is_free($o['slot_date'], $o['slot_time'])) $slotLost = true;
}

if (is_post() && $canUpload) {
    csrf_check();
    $payerCard = preg_replace('~\D~', '', en_digits(post('payer_card')));
    if ($slotLost) $errors[] = 'زمان این جلسه توسط شخص دیگری رزرو شده است. لطفاً یک زمان جدید رزرو کن.';
    if (!$errors) {
        try {
            $file = save_receipt_upload('receipt');
            q("UPDATE orders SET receipt = ?, payer_card = ?, paid_at = ?, status = 'pending', updated_at = ? WHERE id = ?", [
                $file, substr($payerCard, -4), now(), now(), (int)$o['id'],
            ]);
            redirect(url('track.php?code=' . rawurlencode($code) . '&phone=' . rawurlencode($o['phone']) . '&sent=1'));
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }
}

$card = preg_replace('~\D~', '', en_digits(s('card_number')));
$cardPretty = trim(chunk_split($card, 4, ' '));
page_header(['title' => 'پرداخت سفارش', 'noindex' => true]);
?>
<section class="page-hero">
  <div class="wrap">
    <h1>پرداخت کارت‌به‌کارت</h1>
    <p>مبلغ را به کارت زیر واریز کن و تصویر فیش را همین‌جا بارگذاری کن.</p>
  </div>
</section>

<div class="page-body">
  <div class="wrap booking">
    <div>
      <div class="card">
        <h2><?= icon('orders', 22) ?> خلاصه‌ی سفارش</h2>
        <dl class="sum">
          <div><dt>کد پیگیری</dt><dd dir="ltr"><?= e($o['code']) ?></dd></div>
          <div><dt><?= $o['kind'] === 'course' ? 'دوره' : 'مشاوره' ?></dt><dd><?= e($o['item_title']) ?></dd></div>
          <?php if ($o['kind'] === 'consult'): ?>
            <div><dt>زمان جلسه</dt><dd><?= jdate_str($o['slot_date'], true) ?>، ساعت <?= fa($o['slot_time']) ?></dd></div>
          <?php endif; ?>
          <div><dt>به نام</dt><dd><?= e($o['name']) ?></dd></div>
          <div><dt>وضعیت</dt><dd><span class="status st-<?= e($o['status']) ?>"><?= e(ORDER_STATUS[$o['status']] ?? $o['status']) ?></span></dd></div>
          <div class="total"><dt>مبلغ</dt><dd><?= money($o['amount']) ?></dd></div>
        </dl>
        <p class="hint" style="margin-top:14px">کد پیگیری را نگه دار. با همین کد و شماره موبایلت می‌توانی وضعیت سفارش را در صفحه‌ی «پیگیری سفارش» ببینی.</p>
        <div class="code-box"><code><?= e($o['code']) ?></code><button type="button" class="copy-btn" data-copy="<?= e($o['code']) ?>"><?= icon('copy', 16) ?> <span>کپی کد</span></button></div>
      </div>
    </div>

    <div>
      <?php if ($o['status'] === 'pending'): ?>
        <div class="card">
          <h2><?= icon('clock', 22) ?> فیش در حال بررسی است</h2>
          <p class="hint">فیش تو دریافت شده و بعد از بررسی، نتیجه در صفحه‌ی پیگیری نمایش داده می‌شود.</p>
          <a class="btn btn-yellow" href="<?= e(url('track.php?code=' . rawurlencode($o['code']) . '&phone=' . rawurlencode($o['phone']))) ?>">رفتن به صفحه‌ی پیگیری</a>
        </div>
      <?php else: ?>
        <div class="pay-card">
          <div class="bank"><?= e(s('bank_name')) ?></div>
          <div class="pay-num"><code><?= e(fa($cardPretty)) ?></code>
            <button type="button" class="copy-btn" data-copy="<?= e($card) ?>"><?= icon('copy', 16) ?> <span>کپی</span></button>
          </div>
          <div class="pay-meta"><span>به نام <?= e(s('card_holder')) ?></span><strong><?= money($o['amount']) ?></strong></div>
          <?php if (s('sheba')): ?><div class="pay-meta" style="margin-top:8px"><span dir="ltr"><?= e(s('sheba')) ?></span></div><?php endif; ?>
        </div>

        <form method="post" enctype="multipart/form-data" class="card" novalidate>
          <?= csrf_field() ?>
          <h2><?= icon('upload', 22) ?> بارگذاری فیش واریزی</h2>
          <?php if ($o['status'] === 'rejected'): ?>
            <div class="alert alert-err" role="alert"><div>فیش قبلی تأیید نشد.<?php if ($o['admin_note']): ?> دلیل: <?= e($o['admin_note']) ?><?php endif; ?> لطفاً فیش درست را دوباره بارگذاری کن.</div></div>
          <?php endif; ?>
          <?php if ($slotLost): ?>
            <div class="alert alert-err" role="alert"><div>مهلت نگه‌داشتن این زمان تمام شده و زمان توسط شخص دیگری رزرو شده است. <a href="<?= e(url('booking.php')) ?>" style="text-decoration:underline">یک زمان جدید رزرو کن</a>.</div></div>
          <?php endif; ?>
          <?php foreach ($errors as $er): ?><div class="alert alert-err" role="alert"><div><?= e($er) ?></div></div><?php endforeach; ?>
          <p class="hint"><?= e(s('payment_note')) ?></p>
          <label class="drop" style="position:relative">
            <input type="file" name="receipt" accept="image/jpeg,image/png,image/webp,application/pdf" required>
            <?= icon('upload', 32) ?>
            <strong data-drop-label>انتخاب تصویر فیش</strong>
            <span class="hint">JPG، PNG یا PDF تا ۶ مگابایت. می‌توانی فایل را اینجا رها کنی.</span>
            <img class="drop-preview" alt="پیش‌نمایش فیش" hidden>
          </label>
          <div class="field" style="margin-top:18px">
            <label for="payer_card">۴ رقم آخر کارت پرداخت‌کننده</label>
            <input id="payer_card" name="payer_card" inputmode="numeric" maxlength="19" dir="ltr" placeholder="1234">
            <small>اختیاری است، ولی بررسی فیش را سریع‌تر می‌کند.</small>
          </div>
          <button class="btn btn-yellow btn-block btn-lg" type="submit" <?= $slotLost ? 'disabled' : '' ?>>ارسال فیش</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php page_footer();
