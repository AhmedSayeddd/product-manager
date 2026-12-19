<?php
/**
 * تسجيل الخروج: بنمسح الجلسة والكوكي وبنرجع المستخدم لصفحة الدخول.
 */
require_once __DIR__ . '/includes/functions.php';

start_session();

// تفريغ بيانات الجلسة
$_SESSION = [];

// مسح كوكي الجلسة من المتصفح
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}

// تدمير الجلسة على السيرفر
session_destroy();

start_session();
flash('success', 'تم تسجيل الخروج بنجاح.');
redirect('login.php');
