<?php
require __DIR__ . '/_layout.php';

// PHP date('w') keys in Persian week order (Saturday first)
$weekOrder = [6, 0, 1, 2, 3, 4, 5];

if (is_post()) {
    csrf_check();
    $act = post('action');
    if ($act === 'schedule') {
        $sched = [];
        $bad = [];
        foreach ($weekOrder as $w) {
            $times = [];
            foreach (preg_split('~[\s,،؛;]+~u', en_digits(post('day_' . $w))) as $t) {
                if ($t === '') continue;
                if (preg_match('~^(\d{1,2})(?::(\d{2}))?$~', $t, $m) && (int)$m[1] < 24 && (int)($m[2] ?? 0) < 60) {
                    $times[] = sprintf('%02d:%02d', (int)$m[1], (int)($m[2] ?? 0));
                } else {
                    $bad[] = $t;
                }
            }
            $times = array_values(array_unique($times));
            sort($times);
            $sched[(string)$w] = $times;
        }
        set_setting('consult_schedule', json_encode($sched, JSON_UNESCAPED_UNICODE));
        $blocked = [];
        foreach (lines(post('consult_blocked')) as $l) {
            if (jalali_to_ymd($l)) $blocked[] = en_digits($l);
            else $bad[] = $l;
        }
        set_setting('consult_blocked', implode("\n", $blocked));
        foreach (['consult_window_days', 'consult_min_hours', 'consult_hold_minutes'] as $k) set_setting($k, (string)max(0, (int)en_digits(post($k))));
        $link = post('consult_meeting_link');
        set_setting('consult_meeting_link', preg_match('~^https?://~i', $link) ? $link : '');
        set_setting('consult_extra_field', post('consult_extra_field'));
        flash($bad ? 'ذخیره شد، ولی این موارد نامعتبر بودند و نادیده گرفته شدند: ' . implode('، ', $bad) : 'زمان‌بندی مشاوره ذخیره شد.', $bad ? 'err' : 'ok');
        redirect('consult.php');
    }
    if ($act === 'type_save') {
        $tid = (int)post('id');
        $title = post('title');
        if ($title === '') {
            flash('عنوان نوع مشاوره را بنویس.', 'err');
            redirect('consult.php');
        }
        $data = [$title, max(5, (int)en_digits(post('duration'))), (int)en_digits(str_replace([',', '٬'], '', post('price'))), post('description'), (int)post('sort'), post('active') ? 1 : 0];
        if ($tid) q('UPDATE consult_types SET title=?, duration=?, price=?, description=?, sort=?, active=? WHERE id=?', [...$data, $tid]);
        else q('INSERT INTO consult_types (title, duration, price, description, sort, active) VALUES (?,?,?,?,?,?)', $data);
        flash('نوع مشاوره ذخیره شد.');
        redirect('consult.php');
    }
    if ($act === 'type_delete') {
        q('DELETE FROM consult_types WHERE id = ?', [(int)post('id')]);
        flash('نوع مشاوره حذف شد.');
        redirect('consult.php');
    }
}

$types = rows('SELECT * FROM consult_types ORDER BY sort, id');
$sched = consult_schedule();
$dayNames = [6 => 'شنبه', 0 => 'یکشنبه', 1 => 'دوشنبه', 2 => 'سه‌شنبه', 3 => 'چهارشنبه', 4 => 'پنجشنبه', 5 => 'جمعه'];
[$jy, $jm, $jd] = g2j((int)date('Y'), (int)date('n'), (int)date('j'));

admin_header('مشاوره و زمان‌بندی', 'consult');
?>
<section class="panel">
  <h2>انواع مشاوره</h2>
  <p class="muted">هر نوع، مدت و قیمت جدا دارد. مخاطب در صفحه‌ی رزرو یکی را انتخاب می‌کند.</p>
  <div class="types-admin">
    <?php foreach (array_merge($types, [['id' => 0, 'title' => '', 'duration' => 30, 'price' => '', 'description' => '', 'sort' => count($types) + 1, 'active' => 1]]) as $t): ?>
      <form method="post" class="type-row <?= $t['id'] ? '' : 'new' ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
        <?php if (!$t['id']): ?><h3 class="sub"><?= icon('plus', 16) ?> افزودن نوع جدید</h3><?php endif; ?>
        <div class="grid4">
          <div class="field"><label>عنوان</label><input name="title" value="<?= e($t['title']) ?>" placeholder="مثلاً مشاوره‌ی ۴۵ دقیقه‌ای" <?= $t['id'] ? 'required' : '' ?>></div>
          <div class="field"><label>مدت (دقیقه)</label><input name="duration" type="number" min="5" value="<?= e($t['duration']) ?>"></div>
          <div class="field"><label>قیمت (تومان)</label><input name="price" dir="ltr" inputmode="numeric" value="<?= e($t['price']) ?>"></div>
          <div class="field"><label>ترتیب</label><input name="sort" type="number" value="<?= (int)$t['sort'] ?>"></div>
        </div>
        <div class="field"><label>توضیح کوتاه</label><input name="description" value="<?= e($t['description']) ?>"></div>
        <div class="actions-row">
          <label class="check"><input type="checkbox" name="active" value="1" <?= $t['active'] ? 'checked' : '' ?>> فعال</label>
          <button class="btn btn-yellow btn-sm" name="action" value="type_save" type="submit"><?= $t['id'] ? 'ذخیره' : 'افزودن' ?></button>
          <?php if ($t['id']): ?><button class="btn-text danger" name="action" value="type_delete" type="submit" formnovalidate data-confirm="این نوع مشاوره حذف شود؟"><?= icon('trash', 16) ?> حذف</button><?php endif; ?>
        </div>
      </form>
    <?php endforeach; ?>
  </div>
</section>

<form method="post" class="panel form">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="schedule">
  <h2>ساعت‌های آزاد هفتگی</h2>
  <p class="muted">برای هر روز، ساعت شروع جلسه‌ها را با ویرگول جدا کن؛ مثلاً <span dir="ltr">10:00, 11:00, 17:30</span>. روزی که خالی بماند، تعطیل است. هر ساعت فقط یک بار رزرو می‌شود.</p>
  <div class="week">
    <?php foreach ($weekOrder as $w): ?>
      <div class="field week-row">
        <label for="day_<?= $w ?>"><?= $dayNames[$w] ?></label>
        <input id="day_<?= $w ?>" name="day_<?= $w ?>" dir="ltr" value="<?= e(implode(', ', $sched[(string)$w] ?? [])) ?>" placeholder="تعطیل">
      </div>
    <?php endforeach; ?>
  </div>

  <div class="grid2" style="margin-top:20px">
    <div class="field">
      <label for="consult_blocked">روزهای تعطیل خاص (تاریخ شمسی، هر خط یک روز)</label>
      <textarea id="consult_blocked" name="consult_blocked" rows="5" dir="ltr" placeholder="<?= e(sprintf('%04d/%02d/%02d', $jy, $jm, $jd)) ?>"><?= e(s('consult_blocked')) ?></textarea>
      <small>مثلاً تعطیلات رسمی یا روزهایی که در دسترس نیستی. امروز: <?= fa(sprintf('%04d/%02d/%02d', $jy, $jm, $jd)) ?></small>
    </div>
    <div>
      <div class="field"><label for="consult_window_days">تا چند روز آینده قابل رزرو باشد؟</label><input id="consult_window_days" name="consult_window_days" type="number" min="1" max="120" value="<?= e(s('consult_window_days')) ?>"></div>
      <div class="field"><label for="consult_min_hours">حداقل فاصله‌ی رزرو تا جلسه (ساعت)</label><input id="consult_min_hours" name="consult_min_hours" type="number" min="0" value="<?= e(s('consult_min_hours')) ?>"></div>
      <div class="field"><label for="consult_hold_minutes">مدت نگه‌داشتن زمان تا ارسال فیش (دقیقه)</label><input id="consult_hold_minutes" name="consult_hold_minutes" type="number" min="10" value="<?= e(s('consult_hold_minutes')) ?>"></div>
    </div>
  </div>
  <div class="grid2">
    <div class="field"><label for="consult_meeting_link">لینک پیش‌فرض جلسه‌ی آنلاین</label><input id="consult_meeting_link" name="consult_meeting_link" dir="ltr" value="<?= e(s('consult_meeting_link')) ?>" placeholder="https://meet.google.com/..."><small>موقع تأیید هر رزرو، این لینک پیشنهاد می‌شود و می‌توانی عوضش کنی.</small></div>
    <div class="field"><label for="consult_extra_field">عنوان فیلد اضافه در فرم رزرو</label><input id="consult_extra_field" name="consult_extra_field" value="<?= e(s('consult_extra_field')) ?>"><small>مثلاً «حوزه‌ی کاری» یا «آیدی اینستاگرام». خالی بگذاری، فیلد نمایش داده نمی‌شود.</small></div>
  </div>
  <button class="btn btn-yellow" type="submit">ذخیره‌ی زمان‌بندی</button>
</form>
<?php admin_footer();
