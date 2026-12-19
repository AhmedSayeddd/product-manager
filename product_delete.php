<?php
/**
 * حذف منتج (Delete)
 * - الحذف بيتم بـ POST فقط + توكن CSRF
 * - بنحذف صورة المنتج من المجلد كمان
 */
require_once __DIR__ . '/includes/functions.php';
require_login();

// لو حد فتح الرابط مباشرة (GET) نرجعه للمنتجات
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('products.php');
}

csrf_verify();

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    flash('error', 'رقم المنتج غير صحيح.');
    redirect('products.php');
}

// بنجيب المنتج الأول عشان نعرف اسمه وصورته
$stmt = db()->prepare('SELECT id, name, image FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    flash('error', 'المنتج غير موجود أو تم حذفه بالفعل.');
    redirect('products.php');
}

// الحذف
$stmt = db()->prepare('DELETE FROM products WHERE id = ?');
$stmt->execute([$id]);

// حذف الصورة من المجلد
delete_product_image($product['image']);

flash('success', 'تم حذف المنتج "' . $product['name'] . '".');
redirect('products.php');
