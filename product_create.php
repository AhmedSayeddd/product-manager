<?php
/**
 * إضافة منتج جديد (Create)
 * - فاليديشن لكل الحقول على السيرفر
 * - رفع صورة اختيارية للمنتج
 */
require_once __DIR__ . '/includes/functions.php';
require_login();

$errors = [];
$values = ['name' => '', 'description' => '', 'price' => '', 'quantity' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    // قراءة القيم
    $values['name']        = trim($_POST['name'] ?? '');
    $values['description'] = trim($_POST['description'] ?? '');
    $values['price']       = trim($_POST['price'] ?? '');
    $values['quantity']    = trim($_POST['quantity'] ?? '');

    // فاليديشن الاسم
    if ($values['name'] === '') {
        $errors['name'] = 'اسم المنتج مطلوب.';
    } elseif (mb_strlen($values['name']) < 3 || mb_strlen($values['name']) > 150) {
        $errors['name'] = 'اسم المنتج لازم يكون بين 3 و 150 حرف.';
    }

    // فاليديشن الوصف (اختياري)
    if (mb_strlen($values['description']) > 1000) {
        $errors['description'] = 'الوصف طويل جدًا، الحد الأقصى 1000 حرف.';
    }

    // فاليديشن السعر
    if ($values['price'] === '') {
        $errors['price'] = 'السعر مطلوب.';
    } elseif (!is_numeric($values['price']) || (float) $values['price'] < 0) {
        $errors['price'] = 'السعر لازم يكون رقم أكبر من أو يساوي صفر.';
    } elseif ((float) $values['price'] > 99999999) {
        $errors['price'] = 'السعر أكبر من الحد المسموح.';
    }

    // فاليديشن الكمية
    if ($values['quantity'] === '') {
        $errors['quantity'] = 'الكمية مطلوبة.';
    } elseif (filter_var($values['quantity'], FILTER_VALIDATE_INT) === false || (int) $values['quantity'] < 0) {
        $errors['quantity'] = 'الكمية لازم تكون رقم صحيح من صفر أو أكبر.';
    }

    // رفع الصورة بعد ما نتأكد إن باقي البيانات سليمة
    $imageName = null;
    if (!$errors) {
        $imageName = upload_product_image($_FILES['image'] ?? [], $uploadError);
        if ($uploadError !== null) {
            $errors['image'] = $uploadError;
        }
    }

    // الحفظ في قاعدة البيانات
    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO products (name, description, price, quantity, image, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([
            $values['name'],
            $values['description'] !== '' ? $values['description'] : null,
            (float) $values['price'],
            (int) $values['quantity'],
            $imageName,
        ]);

        flash('success', 'تم إضافة المنتج بنجاح.');
        redirect('products.php');
    }
}

$pageTitle = 'إضافة منتج';
include __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div>
        <h1>إضافة منتج جديد</h1>
        <p class="muted">املأ بيانات المنتج ثم اضغط حفظ.</p>
    </div>
    <a class="btn btn-ghost" href="products.php">رجوع للمنتجات</a>
</section>

<div class="card form-card">
    <!-- enctype ضروري عشان رفع الملفات -->
    <form method="post" action="product_create.php" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="name">اسم المنتج *</label>
            <input type="text" id="name" name="name" value="<?= e($values['name']) ?>">
            <?php if (isset($errors['name'])): ?><span class="error"><?= e($errors['name']) ?></span><?php endif; ?>
        </div>

        <div class="field">
            <label for="description">الوصف</label>
            <textarea id="description" name="description" rows="4"><?= e($values['description']) ?></textarea>
            <?php if (isset($errors['description'])): ?><span class="error"><?= e($errors['description']) ?></span><?php endif; ?>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="price">السعر (ج.م) *</label>
                <input type="number" id="price" name="price" step="0.01" min="0" value="<?= e($values['price']) ?>" dir="ltr">
                <?php if (isset($errors['price'])): ?><span class="error"><?= e($errors['price']) ?></span><?php endif; ?>
            </div>

            <div class="field">
                <label for="quantity">الكمية *</label>
                <input type="number" id="quantity" name="quantity" step="1" min="0" value="<?= e($values['quantity']) ?>" dir="ltr">
                <?php if (isset($errors['quantity'])): ?><span class="error"><?= e($errors['quantity']) ?></span><?php endif; ?>
            </div>
        </div>

        <div class="field">
            <label for="image">صورة المنتج (اختياري)</label>
            <input type="file" id="image" name="image" accept="image/*">
            <span class="hint">JPG أو PNG أو GIF أو WEBP — بحد أقصى 2 ميجابايت.</span>
            <?php if (isset($errors['image'])): ?><span class="error"><?= e($errors['image']) ?></span><?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn">حفظ المنتج</button>
            <a class="btn btn-ghost" href="products.php">إلغاء</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
