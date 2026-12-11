<?php
require __DIR__ . '/_layout.php';

if (is_post()) {
    csrf_check();
    $tid = (int)post('id');
    if (post('action') === 'delete') {
        q('DELETE FROM testimonials WHERE id = ?', [$tid]);
        flash('نظر حذف شد.');
        redirect('testimonials.php');
    }
    $cur = $tid ? row('SELECT * FROM testimonials WHERE id = ?', [$tid]) : null;
    try {
        if (post('name') === '' || post('text') === '') throw new RuntimeException('نام و متن نظر را بنویس.');
        $avatar = handle_image('avatar_' . $tid, $cur['avatar'] ?? '');
        $data = [post('name'), post('role'), post('text'), $avatar, (int)post('sort'), post('active') ? 1 : 0];
        if ($cur) q('UPDATE testimonials SET name=?, role=?, text=?, avatar=?, sort=?, active=? WHERE id=?', [...$data, $tid]);
        else q('INSERT INTO testimonials (name, role, text, avatar, sort, active) VALUES (?,?,?,?,?,?)', $data);
        flash('نظر ذخیره شد.');
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
    }
    redirect('testimonials.php');
}

$list = rows('SELECT * FROM testimonials ORDER BY sort, id');
admin_header('نظرات همراهان', 'testi');
?>
<p class="muted">این بخش فقط وقتی در صفحه‌ی اول نمایش داده می‌شود که حداقل یک نظر فعال داشته باشد. فقط نظرهای واقعی را با اجازه‌ی صاحبشان منتشر کن.</p>
<?php foreach (array_merge($list, [['id' => 0, 'name' => '', 'role' => '', 'text' => '', 'avatar' => '', 'sort' => count($list) + 1, 'active' => 1]]) as $t): ?>
  <form method="post" enctype="multipart/form-data" class="panel form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
    <?php if (!$t['id']): ?><h2><?= icon('plus', 18) ?> افزودن نظر جدید</h2><?php endif; ?>
    <div class="grid3">
      <div class="field"><label>نام</label><input name="name" value="<?= e($t['name']) ?>"></div>
      <div class="field"><label>سمت یا توضیح</label><input name="role" value="<?= e($t['role']) ?>" placeholder="مثلاً شرکت‌کننده‌ی دوره‌ی اول"></div>
      <div class="field"><label>ترتیب</label><input name="sort" type="number" value="<?= (int)$t['sort'] ?>"></div>
    </div>
    <div class="field"><label>متن نظر</label><textarea name="text" rows="3"><?= e($t['text']) ?></textarea></div>
    <?= image_field('avatar_' . (int)$t['id'], $t['avatar'], 'عکس (اختیاری)') ?>
    <div class="actions-row">
      <label class="check"><input type="checkbox" name="active" value="1" <?= $t['active'] ? 'checked' : '' ?>> نمایش در سایت</label>
      <button class="btn btn-yellow btn-sm" type="submit"><?= $t['id'] ? 'ذخیره' : 'افزودن' ?></button>
      <?php if ($t['id']): ?><button class="btn-text danger" type="submit" name="action" value="delete" data-confirm="این نظر حذف شود؟"><?= icon('trash', 16) ?> حذف</button><?php endif; ?>
    </div>
  </form>
<?php endforeach; ?>
<?php admin_footer();
