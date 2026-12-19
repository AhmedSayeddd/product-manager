<?php
/**
 * تعديل منتج موجود (Update)
 * - بنجيب المنتج بالـ id الأول (Prepared Statement)
 * - لو المستخدم رفع صورة جديدة بنمسح القديمة
 */
require_once __DIR__ . '/includes/functions.php';
require_login();

// 1) تحديد المنتج المطلوب
$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);

if ($id <= 0) {
    flash('error', 'رقم المنتج غير صحيح.');
    redirect('products.php');
}

// 2) قراءة المنتج من قاعدة البيانات
$stmt = db()->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'المنتج غير موجود';
    include __DIR__ . '/includes/header.php';
    echo '<div class="card"><p class="empty">المنتج المطلوب غير موجود أو تم حذفه.</p></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$errors = [];
$values = [
    'name'        => $product['name'],
    'description' => $product['description'] ?? '',
    'price'       => $product['price'],
    'quantity'    => $product['quantity'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $values['name']        = trim($_POST['name'] ?? '');
    $values['description'] = trim($_POST['description'] ?? '');
    $values['price']       = trim($_POST['price'] ?? '');
    $values['quantity']    = trim($_POST['quantity'] ?? '');

    if ($values['name'] === '') {
        $errors['name'] = 'اسم المنتج مطلوب.';
    } elseif (mb_strlen($values['name']) < 3 || mb_strlen($values['name']) > 150) {
        $errors['name'] = 'اسم المنتج لازم يكون بين 3 و 150 حرف.';
    }

    if (mb_strlen($values['description']) > 1000) {
        $errors['description'] = 'الوصف طويل جدًا، الحد الأقصى 1000 حرف.';
    }

    if ($values['price'] === '') {
        $errors['price'] = 'السعر مطلوب.';
    } elseif (!is_numeric($values['price']) || (float) $values['price'] < 0) {
        $errors['price'] = 'السعر لازم يكون رقم أكبر من أو يساوي صفر.';
    } elseif ((float) $values['price'] > 99999999) {
        $errors['price'] = 'السعر أكبر من الحد المسموح.';
    }

    if ($values['quantity'] === '') {
        $errors['quantity'] = 'الكمية مطلوبة.';
    } elseif (filter_var($values['quantity'], FILTER_VALIDATE_INT) === false || (int) $values['quantity'] < 0) {
        $errors['quantity'] = 'الكمية لازم تكون رقم صحيح من صفر أو أكبر.';
    }

    // صورة جديدة؟ (اختياري في التعديل)
    $newImage = null;
    if (!$errors) {
        $newImage = upload_product_image($_FILES['image'] ?? [], $uploadError);
        if ($uploadError !== null) {
            $errors['image'] = $uploadError;
        }
    }

    if (!$errors) {
        // لو في صورة جديدة نستخدمها، لو مفيش نفضل على القديمة
        $imageName = $newImage ?? $product['image'];

        $stmt = db()->prepare(
            'UPDATE products
             SET name = ?, description = ?, price = ?, quantity = ?, image = ?, updated_at = NOW()
             WHERE id = ?'
        );
        $stmt->execute([
            $values['name'],
            $values['description'] !== '' ? $values['description'] : null,
            (float) $values['price'],
            (int) $values['quantity'],
            $imageName,
            $id,
        ]);

        // بنمسح الصورة القديمة من المجلد بعد نجاح التحديث
        if ($newImage !== null && $product['image']) {
            delete_product_image($product['image']);
        }

        flash('success', 'تم تعديل المنتج بنجاح.');
        redirect('products.php');
    }
}

$pageTitle = 'تعديل منتج';
include __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div>
        <h1>تعديل المنتج</h1>
        <p class="muted"><?= e($product['name']) ?> — رقم <?= (int) $product['id'] ?></p>
    </div>
    <a class="btn btn-ghost" href="products.php">رجوع للمنتجات</a>
</section>

<div class="card form-card">
    <form method="post" action="product_edit.php" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $id ?>">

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
                <input type="number" id="price" name="price" step="0.01" min="0" value="<?= e((string) $values['price']) ?>" dir="ltr">
                <?php if (isset($errors['price'])): ?><span class="error"><?= e($errors['price']) ?></span><?php endif; ?>
            </div>

            <div class="field">
                <label for="quantity">الكمية *</label>
                <input type="number" id="quantity" name="quantity" step="1" min="0" value="<?= e((string) $values['quantity']) ?>" dir="ltr">
                <?php if (isset($errors['quantity'])): ?><span class="error"><?= e($errors['quantity']) ?></span><?php endif; ?>
            </div>
        </div>

        <div class="field">
            <label for="image">صورة المنتج</label>
            <?php if ($product['image']): ?>
                <img class="preview" src="<?= e(UPLOAD_URL . $product['image']) ?>" alt="<?= e($product['name']) ?>">
            <?php endif; ?>
            <input type="file" id="image" name="image" accept="image/*">
            <span class="hint">سيبها فاضية لو مش عايز تغيّر الصورة الحالية.</span>
            <?php if (isset($errors['image'])): ?><span class="error"><?= e($errors['image']) ?></span><?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn">حفظ التعديلات</button>
            <a class="btn btn-ghost" href="products.php">إلغاء</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
