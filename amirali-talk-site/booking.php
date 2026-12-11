<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/booking.php';

$types = rows('SELECT * FROM consult_types WHERE active = 1 ORDER BY sort, id');
$errors = [];
$old = [
    'type_id' => (string)(int)($_GET['type'] ?? ($types[0]['id'] ?? 0)),
    'slot_date' => '', 'slot_time' => '', 'name' => '', 'phone' => '', 'email' => '', 'extra' => '', 'problem' => '',
];

if (is_post()) {
    csrf_check();
    foreach ($old as $k => $_) $old[$k] = post($k);
    $type = row('SELECT * FROM consult_types WHERE id = ? AND active = 1', [(int)$old['type_id']]);
    $phone = normalize_phone($old['phone']);

    if (!$type) $errors[] = 'نوع مشاوره را انتخاب کن.';
    if (!preg_match('~^\d{4}-\d{2}-\d{2}$~', $old['slot_date']) || !preg_match('~^\d{2}:\d{2}$~', $old['slot_time'])) {
        $errors[] = 'روز و ساعت جلسه را از تقویم انتخاب کن.';
    } elseif (!slot_is_free($old['slot_date'], $old['slot_time'])) {
        $errors[] = 'این زمان همین الان رزرو شد یا دیگر در دسترس نیست. یک زمان دیگر انتخاب کن.';
        $old['slot_time'] = '';
    }
    if (mb_strlen($old['name']) < 3) $errors[] = 'نام و نام خانوادگی را کامل بنویس.';
    if (!$phone) $errors[] = 'شماره موبایل را به شکل ۰۹۱۲۳۴۵۶۷۸۹ وارد کن.';
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'ایمیل معتبر نیست.';
    if (mb_strlen($old['problem']) < 10) $errors[] = 'مشکل یا سؤالت را در چند جمله توضیح بده تا جلسه دقیق‌تر پیش برود.';

    if (!$errors) {
        $code = order_code();
        q('INSERT INTO orders (code, kind, item_id, item_title, amount, name, phone, email, slot_date, slot_time, problem, extra, status, created_at, updated_at)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
            $code, 'consult', (int)$type['id'], $type['title'] . ' (' . $type['duration'] . ' دقیقه)', (int)$type['price'],
            mb_substr($old['name'], 0, 200), $phone, mb_substr($old['email'], 0, 200), $old['slot_date'], $old['slot_time'],
            mb_substr($old['problem'], 0, 4000), mb_substr($old['extra'], 0, 250), 'unpaid', now(), now(),
        ]);
        $_SESSION['my_orders'][$code] = true;
        redirect(url('pay.php?code=' . rawurlencode($code)));
    }
}

$days = available_days();
page_header(['title' => s('consult_title'), 'description' => s('consult_text'), 'canonical' => base_url() . '/booking.php']);
?>
<section class="page-hero">
  <div class="wrap">
    <nav class="crumbs" aria-label="مسیر"><a href="<?= e(url('')) ?>">خانه</a><span>/</span><span><?= e(s('consult_title')) ?></span></nav>
    <h1><?= e(s('consult_title')) ?></h1>
    <p><?= e(s('consult_text')) ?></p>
  </div>
</section>

<div class="page-body">
  <div class="wrap">
    <?php if (!$types): ?>
      <div class="card empty">فعلاً نوع مشاوره‌ای برای رزرو فعال نیست.</div>
    <?php else: ?>
    <?php if ($errors): ?>
      <div class="alert alert-err" role="alert"><div><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div></div>
    <?php endif; ?>
    <form method="post" class="booking" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="slot_date" id="slot_date" value="<?= e($old['slot_date']) ?>">
      <input type="hidden" name="slot_time" id="slot_time" value="<?= e($old['slot_time']) ?>">

      <div>
        <div class="card">
          <h2><?= icon('chat', 22) ?> نوع جلسه</h2>
          <div class="type-pick" role="radiogroup" aria-label="نوع مشاوره">
            <?php foreach ($types as $t): ?>
              <label class="type-opt">
                <input type="radio" name="type_id" value="<?= (int)$t['id'] ?>" data-price="<?= e(money($t['price'])) ?>" <?= (string)$t['id'] === $old['type_id'] ? 'checked' : '' ?>>
                <span>
                  <span><b><?= e($t['title']) ?></b><small><?= fa((int)$t['duration']) ?> دقیقه، <?= e($t["description"]) ?></small></span>
                  <em><?= money($t['price']) ?></em>
                </span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="card">
          <h2><?= icon('calendar', 22) ?> روز و ساعت</h2>
          <div class="cal-head">
            <button type="button" class="round-btn" id="cal-prev" aria-label="ماه قبل"><?= icon('chev-r', 20) ?></button>
            <strong id="cal-title" aria-live="polite"></strong>
            <button type="button" class="round-btn" id="cal-next" aria-label="ماه بعد"><?= icon('chev-l', 20) ?></button>
          </div>
          <div class="cal-grid" id="calendar"></div>
          <h3 class="hint" style="margin:20px 0 4px">ساعت‌های خالی</h3>
          <div class="times" id="times" aria-live="polite"></div>
          <div class="picked" id="picked" aria-live="polite"></div>
          <noscript><p class="alert alert-err">برای انتخاب زمان، جاوااسکریپت مرورگر را فعال کن.</p></noscript>
        </div>
      </div>

      <div class="card sticky-card">
        <h2><?= icon('user', 22) ?> مشخصات و شرح مشکل</h2>
        <div class="field">
          <label for="name">نام و نام خانوادگی <span class="req">*</span></label>
          <input id="name" name="name" required autocomplete="name" value="<?= e($old['name']) ?>">
        </div>
        <div class="row2">
          <div class="field">
            <label for="phone">موبایل <span class="req">*</span></label>
            <input id="phone" name="phone" required inputmode="tel" dir="ltr" autocomplete="tel" placeholder="09xxxxxxxxx" value="<?= e($old['phone']) ?>">
          </div>
          <div class="field">
            <label for="email">ایمیل</label>
            <input id="email" name="email" type="email" dir="ltr" autocomplete="email" value="<?= e($old['email']) ?>">
          </div>
        </div>
        <?php if (s('consult_extra_field')): ?>
        <div class="field">
          <label for="extra"><?= e(s('consult_extra_field')) ?></label>
          <input id="extra" name="extra" value="<?= e($old['extra']) ?>">
        </div>
        <?php endif; ?>
        <div class="field">
          <label for="problem">مشکل یا سؤالت را بنویس <span class="req">*</span></label>
          <textarea id="problem" name="problem" required placeholder="وضعیت فعلی، کارهایی که تا الان انجام داده‌ای و نتیجه‌ای که از جلسه می‌خواهی"><?= e($old['problem']) ?></textarea>
        </div>
        <dl class="sum">
          <div class="total"><dt>مبلغ قابل پرداخت</dt><dd id="type-price"><?php foreach ($types as $t) if ((string)$t['id'] === $old['type_id']) echo money($t['price']); ?></dd></div>
        </dl>
        <button class="btn btn-yellow btn-block btn-lg" id="book-submit" type="submit" disabled style="margin-top:14px">ثبت رزرو و رفتن به پرداخت</button>
        <p class="hint" style="margin:12px 0 0">زمان انتخابی تا <?= fa(s('consult_hold_minutes', '60')) ?> دقیقه برایت نگه داشته می‌شود تا فیش را بارگذاری کنی.</p>
      </div>
    </form>
    <script type="application/json" id="days-data"><?= json_encode($days, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
    <?php endif; ?>
  </div>
</div>
<?php page_footer();
