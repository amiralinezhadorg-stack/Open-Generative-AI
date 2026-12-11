<?php
require __DIR__ . '/_layout.php';

if (is_post()) {
    csrf_check();
    $current = $_POST['current'] ?? '';
    $user = post('username');
    $new = $_POST['new'] ?? '';
    if (!password_verify($current, s('admin_pass'))) {
        flash('رمز فعلی درست نیست.', 'err');
    } elseif (mb_strlen($user) < 3) {
        flash('نام کاربری حداقل ۳ حرف باشد.', 'err');
    } elseif ($new !== '' && strlen($new) < 8) {
        flash('رمز جدید حداقل ۸ کاراکتر باشد.', 'err');
    } elseif ($new !== ($_POST['new2'] ?? '')) {
        flash('تکرار رمز جدید یکسان نیست.', 'err');
    } else {
        set_setting('admin_user', $user);
        if ($new !== '') set_setting('admin_pass', password_hash($new, PASSWORD_DEFAULT));
        $_SESSION['admin'] = $user;
        session_regenerate_id(true);
        flash('حساب کاربری به‌روز شد.');
    }
    redirect('account.php');
}

admin_header('حساب کاربری', 'account');
?>
<form method="post" class="panel form narrow-form">
  <?= csrf_field() ?>
  <div class="field"><label for="username">نام کاربری</label><input id="username" name="username" dir="ltr" value="<?= e(s('admin_user')) ?>" autocomplete="username"></div>
  <div class="field"><label for="new">رمز جدید</label><input id="new" name="new" type="password" dir="ltr" autocomplete="new-password"><small>اگر نمی‌خواهی رمز عوض شود، خالی بگذار.</small></div>
  <div class="field"><label for="new2">تکرار رمز جدید</label><input id="new2" name="new2" type="password" dir="ltr" autocomplete="new-password"></div>
  <div class="field"><label for="current">رمز فعلی (برای تأیید)</label><input id="current" name="current" type="password" dir="ltr" required autocomplete="current-password"></div>
  <button class="btn btn-yellow" type="submit">ذخیره</button>
</form>
<?php admin_footer();
