<?php
require __DIR__ . '/_layout.php';

$edit = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (is_post()) {
    csrf_check();
    $act = post('action', 'save');
    $cid = (int)post('id');
    if ($act === 'delete') {
        q('DELETE FROM courses WHERE id = ?', [$cid]);
        flash('دوره حذف شد.');
        redirect('courses.php');
    }
    $cur = $cid ? row('SELECT * FROM courses WHERE id = ?', [$cid]) : null;
    $title = post('title');
    $slug = slugify(post('slug') !== '' ? post('slug') : $title);
    $dupe = row('SELECT id FROM courses WHERE slug = ? AND id <> ?', [$slug, $cid]);
    if ($dupe) $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
    $link = post('access_link');
    try {
        if ($title === '') throw new RuntimeException('عنوان دوره را بنویس.');
        if ($link !== '' && !preg_match('~^https?://~i', $link)) throw new RuntimeException('لینک دسترسی باید با https:// شروع شود.');
        $image = handle_image('image', $cur['image'] ?? '');
        $data = [
            $title, $slug, post('summary'), post('description'), post('features'),
            (int)en_digits(str_replace([',', '٬'], '', post('price'))), (int)en_digits(str_replace([',', '٬'], '', post('sale_price'))),
            $image, post('badge'), $link, (int)post('sort'), post('active') ? 1 : 0,
        ];
        if ($cur) {
            q('UPDATE courses SET title=?, slug=?, summary=?, description=?, features=?, price=?, sale_price=?, image=?, badge=?, access_link=?, sort=?, active=? WHERE id=?', [...$data, $cid]);
        } else {
            q('INSERT INTO courses (title, slug, summary, description, features, price, sale_price, image, badge, access_link, sort, active, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', [...$data, now()]);
            $cid = (int)db()->lastInsertId();
        }
        flash('دوره ذخیره شد.');
        redirect('courses.php?id=' . $cid);
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
        redirect('courses.php?id=' . ($cid ?: 0));
    }
}

if ($edit !== null) {
    $c = $edit ? row('SELECT * FROM courses WHERE id = ?', [$edit]) : null;
    $c = $c ?: ['id' => 0, 'title' => '', 'slug' => '', 'summary' => '', 'description' => '', 'features' => '', 'price' => 0, 'sale_price' => 0, 'image' => '', 'badge' => '', 'access_link' => '', 'sort' => 0, 'active' => 1];
    admin_header($c['id'] ? 'ویرایش دوره' : 'دوره‌ی جدید', 'courses');
    ?>
    <a class="link back-link" href="courses.php"><?= icon('chev-r', 16) ?> بازگشت به دوره‌ها</a>
    <form method="post" enctype="multipart/form-data" class="panel form">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
      <div class="grid2">
        <div class="field"><label for="title">عنوان دوره</label><input id="title" name="title" required value="<?= e($c['title']) ?>"></div>
        <div class="field"><label for="slug">نامک (آدرس)</label><input id="slug" name="slug" dir="ltr" value="<?= e($c['slug']) ?>"><small>خالی بگذاری، از روی عنوان ساخته می‌شود.</small></div>
      </div>
      <div class="field"><label for="summary">توضیح کوتاه (روی کارت)</label><textarea id="summary" name="summary" rows="2"><?= e($c['summary']) ?></textarea></div>
      <div class="field"><label for="description">توضیح کامل (صفحه‌ی دوره)</label><textarea id="description" name="description" rows="8"><?= e($c['description']) ?></textarea><small>برای پاراگراف جدید یک خط خالی بگذار.</small></div>
      <div class="field"><label for="features">ویژگی‌ها (هر خط یک مورد)</label><textarea id="features" name="features" rows="4"><?= e($c['features']) ?></textarea></div>
      <div class="grid3">
        <div class="field"><label for="price">قیمت (تومان)</label><input id="price" name="price" dir="ltr" inputmode="numeric" value="<?= e($c['price']) ?>"></div>
        <div class="field"><label for="sale_price">قیمت با تخفیف (تومان)</label><input id="sale_price" name="sale_price" dir="ltr" inputmode="numeric" value="<?= e($c['sale_price'] ?: '') ?>"><small>خالی یعنی بدون تخفیف.</small></div>
        <div class="field"><label for="badge">برچسب روی کارت</label><input id="badge" name="badge" value="<?= e($c['badge']) ?>" placeholder="مثلاً پرفروش"></div>
      </div>
      <div class="field"><label for="access_link">لینک دسترسی به دوره (بعد از تأیید پرداخت)</label><input id="access_link" name="access_link" dir="ltr" value="<?= e($c['access_link']) ?>" placeholder="https://"><small>اسپات‌پلیر، کانال خصوصی، گوگل‌درایو یا هر لینک دیگر. موقع تأیید هر سفارش می‌توانی لینک اختصاصی هم بدهی.</small></div>
      <?= image_field('image', $c['image'], 'تصویر کاور', 'نسبت ۱۶ به ۹، حداقل ۱۲۰۰ پیکسل عرض.') ?>
      <div class="grid2">
        <div class="field"><label for="sort">ترتیب نمایش</label><input id="sort" name="sort" type="number" value="<?= (int)$c['sort'] ?>"><small>عدد کمتر، اول نمایش داده می‌شود. در صفحه‌ی اول دو دوره‌ی اول نمایش داده می‌شوند.</small></div>
        <label class="check big"><input type="checkbox" name="active" value="1" <?= $c['active'] ? 'checked' : '' ?>> دوره فعال است و در سایت دیده می‌شود</label>
      </div>
      <div class="actions-row">
        <button class="btn btn-yellow" type="submit">ذخیره‌ی دوره</button>
        <?php if ($c['id']): ?>
          <a class="btn btn-ghost" href="<?= e(url('course.php?slug=' . rawurlencode($c['slug']))) ?>" target="_blank"><?= icon('eye', 18) ?> مشاهده</a>
          <button class="btn-text danger" type="submit" name="action" value="delete" data-confirm="این دوره حذف شود؟ سفارش‌های قبلی حفظ می‌شوند." formnovalidate><?= icon('trash', 16) ?> حذف دوره</button>
        <?php endif; ?>
      </div>
    </form>
    <?php
    admin_footer();
    exit;
}

$list = rows('SELECT c.*, (SELECT COUNT(*) FROM orders o WHERE o.kind = \'course\' AND o.item_id = c.id AND o.status = \'approved\') sold FROM courses c ORDER BY sort, id');
admin_header('دوره‌ها', 'courses');
?>
<div class="panel-head"><p class="muted">دو دوره‌ی اول (بر اساس ترتیب) روی صفحه‌ی اول نمایش داده می‌شوند.</p><a class="btn btn-yellow btn-sm" href="courses.php?id=0"><?= icon('plus', 18) ?> دوره‌ی جدید</a></div>
<section class="panel">
  <div class="table-wrap"><table class="table">
    <thead><tr><th>عنوان</th><th>قیمت</th><th>فروش تأییدشده</th><th>ترتیب</th><th>وضعیت</th></tr></thead>
    <tbody>
    <?php foreach ($list as $c): ?>
      <tr onclick="location.href='courses.php?id=<?= (int)$c['id'] ?>'">
        <td><a href="courses.php?id=<?= (int)$c['id'] ?>"><?= e($c['title']) ?></a></td>
        <td><?= $c['sale_price'] > 0 ? '<del class="muted">' . money($c['price']) . '</del> ' . money($c['sale_price']) : money($c['price']) ?></td>
        <td><?= fa((int)$c['sold']) ?></td>
        <td><?= fa((int)$c['sort']) ?></td>
        <td><?= $c['active'] ? '<span class="status st-approved">فعال</span>' : '<span class="status st-unpaid">غیرفعال</span>' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php admin_footer();
