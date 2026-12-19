<?php
/**
 * صفحة عرض المنتجات (Read)
 * - بحث بالاسم أو الوصف
 * - ترقيم صفحات (Pagination) 6 منتجات في الصفحة
 */
require_once __DIR__ . '/includes/functions.php';
require_login();

$perPage = 6;
$page    = max(1, (int) ($_GET['page'] ?? 1));
$search  = trim($_GET['q'] ?? '');

// بناء شرط البحث: لو المستخدم كتب حاجة نبحث في الاسم والوصف
$where  = '';
$params = [];

if ($search !== '') {
    $where  = 'WHERE name LIKE ? OR description LIKE ?';
    $like   = '%' . $search . '%';
    $params = [$like, $like];
}

// 1) عدد النتائج الكلي (عشان نعرف عدد الصفحات)
$countStmt = db()->prepare("SELECT COUNT(*) FROM products $where");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

// 2) المنتجات المطلوبة للصفحة الحالية
// LIMIT و OFFSET بيتحطوا كـ INT مش كنص، عشان كده bindValue مع PDO::PARAM_INT
$stmt = db()->prepare("SELECT * FROM products $where ORDER BY id DESC LIMIT ? OFFSET ?");

$position = 1;
foreach ($params as $value) {
    $stmt->bindValue($position++, $value, PDO::PARAM_STR);
}
$stmt->bindValue($position++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($position++, $offset, PDO::PARAM_INT);
$stmt->execute();

$products = $stmt->fetchAll();

// دالة صغيرة تبني رابط الصفحة مع الحفاظ على كلمة البحث
function page_url(int $targetPage, string $search): string
{
    $query = ['page' => $targetPage];
    if ($search !== '') {
        $query['q'] = $search;
    }
    return 'products.php?' . http_build_query($query);
}

$pageTitle = 'المنتجات';
include __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div>
        <h1>المنتجات</h1>
        <p class="muted">إجمالي النتائج: <?= number_format($total) ?></p>
    </div>
    <a class="btn" href="product_create.php">+ إضافة منتج</a>
</section>

<form class="search-bar" method="get" action="products.php">
    <input type="text" name="q" value="<?= e($search) ?>" placeholder="ابحث باسم المنتج أو الوصف...">
    <button type="submit" class="btn btn-outline">بحث</button>
    <?php if ($search !== ''): ?>
        <a class="btn btn-ghost" href="products.php">إلغاء البحث</a>
    <?php endif; ?>
</form>

<?php if (!$products): ?>
    <div class="card">
        <p class="empty">
            <?= $search !== '' ? 'مفيش نتائج مطابقة لبحثك.' : 'لسه مفيش منتجات. ابدأ بإضافة أول منتج.' ?>
        </p>
    </div>
<?php else: ?>
    <div class="card">
        <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th class="col-image">الصورة</th>
                    <th>اسم المنتج</th>
                    <th>الوصف</th>
                    <th>السعر</th>
                    <th>الكمية</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td class="col-image">
                            <?php if ($product['image']): ?>
                                <img class="thumb" src="<?= e(UPLOAD_URL . $product['image']) ?>" alt="<?= e($product['name']) ?>">
                            <?php else: ?>
                                <span class="thumb thumb-empty">لا يوجد</span>
                            <?php endif; ?>
                        </td>
                        <td class="cell-name" data-label="المنتج"><?= e($product['name']) ?></td>
                        <td class="cell-desc" data-label="الوصف"><?= e($product['description'] ?? '') ?></td>
                        <td data-label="السعر"><?= money((float) $product['price']) ?></td>
                        <td data-label="الكمية"><?= (int) $product['quantity'] ?></td>
                        <td class="actions" data-label="">
                            <a class="btn btn-sm btn-outline" href="product_edit.php?id=<?= (int) $product['id'] ?>">تعديل</a>

                            <!-- الحذف POST مش GET عشان ما ينفعش يتنفذ من رابط أو صورة -->
                            <form method="post" action="product_delete.php"
                                  onsubmit="return confirm('متأكد إنك عايز تحذف المنتج ده؟');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">حذف</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="pagination">
            <?php if ($page > 1): ?>
                <a href="<?= e(page_url($page - 1, $search)) ?>">السابق</a>
            <?php else: ?>
                <span class="disabled">السابق</span>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php if ($i === $page): ?>
                    <span class="current"><?= $i ?></span>
                <?php else: ?>
                    <a href="<?= e(page_url($i, $search)) ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="<?= e(page_url($page + 1, $search)) ?>">التالي</a>
            <?php else: ?>
                <span class="disabled">التالي</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
