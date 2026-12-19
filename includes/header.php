<?php
/**
 * الهيدر المشترك: بيفتح وسم <html> ويعرض القائمة العلوية ورسائل التنبيه.
 * أي صفحة بتحدد $pageTitle قبل ما تعمل include للهيدر.
 */
require_once __DIR__ . '/functions.php';

// بنجهز بيانات الصفحة قبل أي طباعة HTML
start_session();

// بنستخدم اسم متغير خاص بالهيدر عشان ما نلغيش $user اللي في الصفحة
$navUser   = current_user();
$flashes   = flash_messages();
$pageTitle = $pageTitle ?? 'إدارة المنتجات';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | إدارة المنتجات</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="index.php">لوحة المنتجات</a>

        <nav class="nav">
            <?php if ($navUser): ?>
                <a href="index.php">الرئيسية</a>
                <a href="products.php">المنتجات</a>
                <a href="product_create.php">إضافة منتج</a>
                <span class="nav-user">مرحبًا، <?= e($navUser['name']) ?></span>
                <a class="btn btn-outline btn-sm" href="logout.php">خروج</a>
            <?php else: ?>
                <a href="login.php">تسجيل الدخول</a>
                <a class="btn btn-sm" href="register.php">حساب جديد</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container main">
    <?php foreach ($flashes as $msg): ?>
        <div class="alert alert-<?= $msg['type'] === 'success' ? 'success' : 'error' ?>">
            <?= e($msg['message']) ?>
        </div>
    <?php endforeach; ?>
