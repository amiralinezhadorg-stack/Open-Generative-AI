<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
if (is_post()) {
    csrf_check();
    $_SESSION = [];
    session_regenerate_id(true);
}
redirect(url('admin/login.php'));
