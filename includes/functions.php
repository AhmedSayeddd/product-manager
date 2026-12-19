<?php
/**
 * دوال مساعدة مشتركة بين كل الصفحات
 */

require_once __DIR__ . '/../config/db.php';

/**
 * بدء الجلسة مرة واحدة، مع إعدادات كوكيز آمنة.
 */
function start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'httponly' => true,   // الجافاسكريبت ما تقدرش تقرأ الكوكي
            'samesite' => 'Lax',  // حماية إضافية من CSRF
        ]);
        session_start();
    }
}

/**
 * تهريب النص قبل طباعته في HTML (حماية من XSS).
 * بنستخدمها مع أي قيمة جاية من المستخدم أو من قاعدة البيانات.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * توجيه المستخدم لصفحة تانية وإيقاف التنفيذ.
 */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/* ================= CSRF ================= */

/**
 * بترجع توكن CSRF، وبتنشئه أول مرة لو مش موجود.
 */
function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * حقل مخفي جاهز نحطه جوه أي <form method="post">.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * بنتأكد إن التوكن اللي راجع مع الفورم هو نفسه اللي في الجلسة.
 * لو مش متطابق بنوقف العملية فورًا.
 */
function csrf_verify(): void
{
    start_session();
    $sent   = $_POST['csrf_token'] ?? '';
    $stored = $_SESSION['csrf_token'] ?? '';

    if (!is_string($sent) || $stored === '' || !hash_equals($stored, $sent)) {
        http_response_code(419);
        die('انتهت صلاحية الصفحة أو الطلب غير صالح. ارجع للصفحة السابقة وحاول تاني.');
    }
}

/* ================= رسائل الفلاش ================= */

/**
 * بنحفظ رسالة في الجلسة تظهر مرة واحدة في الصفحة اللي بعد التوجيه.
 * $type: success أو error
 */
function flash(string $type, string $message): void
{
    start_session();
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * بترجع كل رسائل الفلاش وتمسحها بعد كده.
 */
function flash_messages(): array
{
    start_session();
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/* ================= المستخدم الحالي ================= */

/**
 * بترجع بيانات المستخدم المسجل دخوله، أو null لو مفيش حد مسجل.
 * البيانات محفوظة في الجلسة وقت تسجيل الدخول.
 */
function current_user(): ?array
{
    start_session();
    return $_SESSION['user'] ?? null;
}

/**
 * أي صفحة محمية بتحط السطر ده في أولها:
 * لو مفيش مستخدم مسجل، يتوجه لصفحة تسجيل الدخول.
 */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('error', 'لازم تسجل الدخول الأول عشان تشوف الصفحة دي.');
        redirect('login.php');
    }
    return $user;
}

/**
 * صفحات تسجيل الدخول والتسجيل: لو المستخدم مسجل دخوله بالفعل نوديه للرئيسية.
 */
function guest_only(): void
{
    if (current_user() !== null) {
        redirect('index.php');
    }
}

/* ================= الصور ================= */

/**
 * رفع صورة المنتج بعد التحقق منها.
 * بترجع اسم الملف الجديد، أو null لو مفيش صورة أو حصل خطأ (والخطأ يتحفظ في $error).
 */
function upload_product_image(array $file, ?string &$error = null): ?string
{
    $error = null;

    // مفيش ملف مرفوع خالص
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'حصل خطأ أثناء رفع الصورة، حاول تاني.';
        return null;
    }

    if ($file['size'] > MAX_IMAGE_SIZE) {
        $error = 'حجم الصورة أكبر من 2 ميجابايت.';
        return null;
    }

    // بنتحقق من النوع الحقيقي للملف مش من الامتداد بس
    $allowed = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_GIF  => 'gif',
        IMAGETYPE_WEBP => 'webp',
    ];

    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !isset($allowed[$info[2]])) {
        $error = 'الملف لازم يكون صورة بصيغة JPG أو PNG أو GIF أو WEBP.';
        return null;
    }

    // اسم عشوائي عشان ما يحصلش تعارض ولا يبان اسم ملف المستخدم
    $newName = bin2hex(random_bytes(8)) . '.' . $allowed[$info[2]];

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }

    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $newName)) {
        $error = 'تعذر حفظ الصورة على السيرفر.';
        return null;
    }

    return $newName;
}

/**
 * حذف ملف صورة قديم من المجلد (بنستدعيها لما نغيّر صورة منتج أو نحذفه).
 */
function delete_product_image(?string $filename): void
{
    if (!$filename) {
        return;
    }
    // basename عشان نمنع أي محاولة خروج من المجلد
    $path = UPLOAD_DIR . basename($filename);
    if (is_file($path)) {
        unlink($path);
    }
}

/* ================= أدوات عرض ================= */

/**
 * تنسيق السعر برقمين عشريين.
 */
function money(float $value): string
{
    return number_format($value, 2) . ' ج.م';
}
