<?php
require __DIR__ . '/_layout.php';

$edit = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (is_post()) {
    csrf_check();
    $pid = (int)post('id');
    if (post('action') === 'delete') {
        q('DELETE FROM posts WHERE id = ?', [$pid]);
        flash('مقاله حذف شد.');
        redirect('posts.php');
    }
    $cur = $pid ? row('SELECT * FROM posts WHERE id = ?', [$pid]) : null;
    $title = post('title');
    try {
        if ($title === '') throw new RuntimeException('عنوان مقاله را بنویس.');
        $slug = slugify(post('slug') !== '' ? post('slug') : $title);
        if (row('SELECT id FROM posts WHERE slug = ? AND id <> ?', [$slug, $pid])) $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        $body = clean_html($_POST['body'] ?? '');
        $plain = trim(preg_replace('~\s+~u', ' ', strip_tags($body)));
        $excerpt = post('excerpt') !== '' ? post('excerpt') : mb_substr($plain, 0, 180) . (mb_strlen($plain) > 180 ? '…' : '');
        $reading = max(1, (int)ceil(count(preg_split('~\s+~u', $plain)) / 200));
        $cover = handle_image('cover', $cur['cover'] ?? '');
        $date = $cur['created_at'] ?? now();
        if (post('date') !== '' && ($ymd = jalali_to_ymd(post('date')))) $date = $ymd . ' ' . substr($date, 11);
        $data = [$title, $slug, $excerpt, $body, $cover, post('category'), $reading, post('published') ? 1 : 0, $date, now()];
        if ($cur) {
            q('UPDATE posts SET title=?, slug=?, excerpt=?, body=?, cover=?, category=?, reading_time=?, published=?, created_at=?, updated_at=? WHERE id=?', [...$data, $pid]);
        } else {
            q('INSERT INTO posts (title, slug, excerpt, body, cover, category, reading_time, published, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)', $data);
            $pid = (int)db()->lastInsertId();
        }
        flash('مقاله ذخیره شد.');
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
    }
    redirect('posts.php?id=' . $pid);
}

if ($edit !== null) {
    $p = $edit ? row('SELECT * FROM posts WHERE id = ?', [$edit]) : null;
    $p = $p ?: ['id' => 0, 'title' => '', 'slug' => '', 'excerpt' => '', 'body' => '', 'cover' => '', 'category' => '', 'published' => 1, 'created_at' => now()];
    $cats = array_column(rows("SELECT DISTINCT category FROM posts WHERE category <> '' ORDER BY category"), 'category');
    [$jy, $jm, $jd] = g2j((int)date('Y', strtotime($p['created_at'])), (int)date('n', strtotime($p['created_at'])), (int)date('j', strtotime($p['created_at'])));
    admin_header($p['id'] ? 'ویرایش مقاله' : 'مقاله‌ی جدید', 'posts');
    ?>
    <a class="link back-link" href="posts.php"><?= icon('chev-r', 16) ?> بازگشت به مقاله‌ها</a>
    <form method="post" enctype="multipart/form-data" class="post-form" id="post-form">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
      <div class="panel form">
        <div class="field"><label for="title">عنوان</label><input id="title" name="title" class="big-input" required value="<?= e($p['title']) ?>"></div>
        <div class="field">
          <label>متن مقاله</label>
          <div class="editor">
            <div class="ed-bar" role="toolbar" aria-label="ابزار ویرایش">
              <button type="button" data-cmd="formatBlock" data-val="h2" title="تیتر">H2</button>
              <button type="button" data-cmd="formatBlock" data-val="h3" title="زیرتیتر">H3</button>
              <button type="button" data-cmd="formatBlock" data-val="p" title="پاراگراف">P</button>
              <span class="sep"></span>
              <button type="button" data-cmd="bold" title="پررنگ"><b>B</b></button>
              <button type="button" data-cmd="italic" title="کج"><i>I</i></button>
              <button type="button" data-cmd="insertUnorderedList" title="فهرست">• فهرست</button>
              <button type="button" data-cmd="insertOrderedList" title="فهرست شماره‌دار">۱. فهرست</button>
              <button type="button" data-cmd="formatBlock" data-val="blockquote" title="نقل‌قول">❝</button>
              <span class="sep"></span>
              <button type="button" data-cmd="link" title="لینک"><?= icon('link', 16) ?></button>
              <button type="button" data-cmd="image" title="تصویر"><?= icon('upload', 16) ?> تصویر</button>
              <button type="button" data-cmd="removeFormat" title="پاک کردن قالب">پاک‌سازی</button>
              <button type="button" data-cmd="html" title="ویرایش HTML">HTML</button>
            </div>
            <div class="ed-area prose" contenteditable="true" id="ed-area"><?= $p['body'] ?></div>
            <textarea name="body" id="ed-html" class="ed-html" hidden><?= e($p['body']) ?></textarea>
            <input type="file" id="ed-file" accept="image/jpeg,image/png,image/webp" hidden>
          </div>
        </div>
        <div class="field"><label for="excerpt">خلاصه (برای کارت و گوگل)</label><textarea id="excerpt" name="excerpt" rows="2" maxlength="300"><?= e($p['excerpt']) ?></textarea><small>خالی بگذاری، از ابتدای متن ساخته می‌شود.</small></div>
      </div>
      <aside class="panel form">
        <label class="check big"><input type="checkbox" name="published" value="1" <?= $p['published'] ? 'checked' : '' ?>> منتشر شود</label>
        <div class="field"><label for="category">دسته‌بندی</label><input id="category" name="category" list="cats" value="<?= e($p['category']) ?>"><datalist id="cats"><?php foreach ($cats as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist></div>
        <div class="field"><label for="date">تاریخ انتشار (شمسی)</label><input id="date" name="date" dir="ltr" value="<?= e(sprintf('%04d/%02d/%02d', $jy, $jm, $jd)) ?>"></div>
        <div class="field"><label for="slug">نامک (آدرس)</label><input id="slug" name="slug" dir="ltr" value="<?= e($p['slug']) ?>"></div>
        <?= image_field('cover', $p['cover'], 'تصویر شاخص', 'نسبت ۱۶ به ۹ پیشنهاد می‌شود.') ?>
        <button class="btn btn-yellow btn-block" type="submit">ذخیره‌ی مقاله</button>
        <?php if ($p['id']): ?>
          <a class="btn btn-ghost btn-block" style="margin-top:10px" href="<?= e(url('post.php?slug=' . rawurlencode($p['slug']))) ?>" target="_blank"><?= icon('eye', 18) ?> مشاهده</a>
          <button class="btn-text danger" type="submit" name="action" value="delete" formnovalidate data-confirm="این مقاله حذف شود؟"><?= icon('trash', 16) ?> حذف مقاله</button>
        <?php endif; ?>
      </aside>
    </form>
    <?php
    admin_footer();
    exit;
}

$list = rows('SELECT id, title, slug, category, published, views, created_at FROM posts ORDER BY created_at DESC');
admin_header('وبلاگ', 'posts');
?>
<div class="panel-head"><span></span><a class="btn btn-yellow btn-sm" href="posts.php?id=0"><?= icon('plus', 18) ?> مقاله‌ی جدید</a></div>
<section class="panel">
  <?php if ($list): ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>عنوان</th><th>دسته</th><th>بازدید</th><th>تاریخ</th><th>وضعیت</th></tr></thead>
    <tbody>
    <?php foreach ($list as $p): ?>
      <tr onclick="location.href='posts.php?id=<?= (int)$p['id'] ?>'">
        <td><a href="posts.php?id=<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a></td>
        <td><?= e($p['category']) ?></td>
        <td><?= fa((int)$p['views']) ?></td>
        <td><?= jdate_str($p['created_at']) ?></td>
        <td><?= $p['published'] ? '<span class="status st-approved">منتشر شده</span>' : '<span class="status st-unpaid">پیش‌نویس</span>' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php else: ?><p class="muted">هنوز مقاله‌ای ننوشته‌ای.</p><?php endif; ?>
</section>
<?php admin_footer();
