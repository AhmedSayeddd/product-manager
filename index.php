<?php
/**
 * الصفحة الرئيسية (منطقة محمية)
 * بتعرض إحصائيات سريعة وآخر المنتجات المضافة.
 */
require_once __DIR__ . '/includes/functions.php';
$user = require_login();

// إحصائيات بسيطة
$totalProducts = (int) db()->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalValue    = (float) db()->query('SELECT COALESCE(SUM(price * quantity), 0) FROM products')->fetchColumn();
$totalStock    = (int) db()->query('SELECT COALESCE(SUM(quantity), 0) FROM products')->fetchColumn();

// آخر 5 منتجات
$recent = db()->query(
    'SELECT id, name, price, quantity, created_at
     FROM products
     ORDER BY created_at DESC, id DESC
     LIMIT 5'
)->fetchAll();

$pageTitle = 'الرئيسية';
include __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div>
        <h1>أهلاً <?= e($user['name']) ?></h1>
        <p class="muted">دي نظرة سريعة على المنتجات المسجلة عندك.</p>
    </div>
    <a class="btn" href="product_create.php">+ إضافة منتج</a>
</section>

<div class="stats">
    <div class="stat-card">
        <span class="stat-label">عدد المنتجات</span>
        <strong class="stat-value"><?= number_format($totalProducts) ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">إجمالي القطع في المخزن</span>
        <strong class="stat-value"><?= number_format($totalStock) ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">قيمة المخزن</span>
        <strong class="stat-value"><?= money($totalValue) ?></strong>
    </div>
</div>

<section class="card">
    <div class="card-head">
        <h2>آخر المنتجات المضافة</h2>
        <a href="products.php">كل المنتجات</a>
    </div>

    <?php if (!$recent): ?>
        <p class="empty">لسه مفيش منتجات. ابدأ بإضافة أول منتج.</p>
    <?php else: ?>
        <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>اسم المنتج</th>
                    <th>السعر</th>
                    <th>الكمية</th>
                    <th>تاريخ الإضافة</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent as $product): ?>
                    <tr>
                        <td data-label="رقم"><?= (int) $product['id'] ?></td>
                        <td data-label="المنتج"><a href="product_edit.php?id=<?= (int) $product['id'] ?>"><?= e($product['name']) ?></a></td>
                        <td data-label="السعر"><?= money((float) $product['price']) ?></td>
                        <td data-label="الكمية"><?= (int) $product['quantity'] ?></td>
                        <td data-label="تاريخ الإضافة"><?= e($product['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
