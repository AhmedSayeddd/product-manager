<?php
/**
 * صفحة إنشاء حساب جديد
 * - فاليديشن على السيرفر لكل الحقول
 * - التأكد إن الإيميل مش مستخدم قبل كده
 * - تشفير كلمة السر بـ password_hash قبل الحفظ
 */
require_once __DIR__ . '/includes/functions.php';
guest_only();

$errors = [];
$name   = '';
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1) التأكد إن الفورم جاي من موقعنا (CSRF)
    csrf_verify();

    // 2) قراءة القيم وتنظيف المسافات
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';

    // 3) الفاليديشن
    if ($name === '') {
        $errors['name'] = 'من فضلك اكتب الاسم.';
    } elseif (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
        $errors['name'] = 'الاسم لازم يكون بين 3 و 100 حرف.';
    }

    if ($email === '') {
        $errors['email'] = 'من فضلك اكتب البريد الإلكتروني.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'صيغة البريد الإلكتروني غير صحيحة.';
    }

    if (strlen($password) < 8) {
        $errors['password'] = 'كلمة السر لازم تكون 8 حروف أو أرقام على الأقل.';
    }

    if ($confirm !== $password) {
        $errors['password_confirm'] = 'كلمتا السر غير متطابقتين.';
    }

    // 4) التأكد إن الإيميل مش مسجل قبل كده (Prepared Statement)
    if (!isset($errors['email'])) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors['email'] = 'البريد الإلكتروني ده مسجل بالفعل. جرّب تسجيل الدخول.';
        }
    }

    // 5) لو كله تمام: حفظ المستخدم
    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO users (name, email, password, created_at)
             VALUES (?, ?, ?, NOW())'
        );
        // password_hash بتحول كلمة السر لهاش مشفّر (bcrypt) ومستحيل نرجّعها تاني
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);

        flash('success', 'تم إنشاء الحساب بنجاح. تقدر تسجل الدخول دلوقتي.');
        redirect('login.php');
    }
}

$pageTitle = 'إنشاء حساب';
include __DIR__ . '/includes/header.php';
?>

<div class="auth-card">
    <h1>إنشاء حساب جديد</h1>
    <p class="muted">سجّل حسابك عشان تقدر تدير المنتجات.</p>

    <form method="post" action="register.php" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="name">الاسم</label>
            <input type="text" id="name" name="name" value="<?= e($name) ?>" autocomplete="name">
            <?php if (isset($errors['name'])): ?>
                <span class="error"><?= e($errors['name']) ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="email">البريد الإلكتروني</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" dir="ltr" autocomplete="email">
            <?php if (isset($errors['email'])): ?>
                <span class="error"><?= e($errors['email']) ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="password">كلمة السر</label>
            <input type="password" id="password" name="password" dir="ltr" autocomplete="new-password">
            <span class="hint">8 حروف أو أرقام على الأقل.</span>
            <?php if (isset($errors['password'])): ?>
                <span class="error"><?= e($errors['password']) ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="password_confirm">تأكيد كلمة السر</label>
            <input type="password" id="password_confirm" name="password_confirm" dir="ltr" autocomplete="new-password">
            <?php if (isset($errors['password_confirm'])): ?>
                <span class="error"><?= e($errors['password_confirm']) ?></span>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-block">إنشاء الحساب</button>
    </form>

    <p class="auth-switch">عندك حساب؟ <a href="login.php">تسجيل الدخول</a></p>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
