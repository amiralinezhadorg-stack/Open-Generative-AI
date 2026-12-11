<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
header('X-Robots-Tag: noindex, nofollow');
if (is_admin()) redirect(url('admin/index.php'));

$error = '';
// failed-attempt counter per IP, stored server-side so clearing cookies does not reset it
$ipKey = 'login_fail_' . substr(md5($_SERVER['REMOTE_ADDR'] ?? ''), 0, 16);
[$fails, $lockUntil] = array_map('intval', explode('|', s($ipKey, '0|0')) + [0, 0]);
if (is_post()) {
    csrf_check();
    if ($lockUntil > time()) {
        $error = 'به دلیل تلاش‌های ناموفق، ورود تا چند دقیقه بسته است.';
    } else {
        $user = post('username');
        $pass = $_POST['password'] ?? '';
        $hash = s('admin_pass');
        if ($hash !== '' && hash_equals(s('admin_user'), $user) && password_verify($pass, $hash)) {
            session_regenerate_id(true);
            $_SESSION['admin'] = $user;
            $_SESSION['admin_ua'] = md5($_SERVER['HTTP_USER_AGENT'] ?? '');
            q('DELETE FROM settings WHERE k = ?', [$ipKey]);
            if (password_needs_rehash($hash, PASSWORD_DEFAULT)) set_setting('admin_pass', password_hash($pass, PASSWORD_DEFAULT));
            redirect(url('admin/index.php'));
        }
        usleep(400000);
        $fails++;
        if ($fails >= 5) {
            $lockUntil = time() + 600;
            $fails = 0;
        }
        set_setting($ipKey, $fails . '|' . $lockUntil);
        $error = 'نام کاربری یا رمز عبور درست نیست.';
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>ورود به پنل مدیریت</title>
<link rel="icon" href="<?= e(url('assets/img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body class="auth">
<main class="auth-box">
  <img src="<?= e(url('assets/img/logo-light.png')) ?>" alt="<?= e(s('site_name')) ?>" class="auth-logo">
  <h1>ورود به پنل مدیریت</h1>
  <?php if ($error): ?><div class="alert alert-err" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="field"><label for="u">نام کاربری</label><input id="u" name="username" dir="ltr" autocomplete="username" required autofocus></div>
    <div class="field"><label for="p">رمز عبور</label><input id="p" name="password" type="password" dir="ltr" autocomplete="current-password" required></div>
    <button class="btn btn-yellow btn-block" type="submit">ورود</button>
  </form>
  <a class="muted back" href="<?= e(url('')) ?>">بازگشت به سایت</a>
</main>
</body>
</html>
