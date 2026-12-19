<?php
/**
 * صفحة تسجيل الدخول
 * - بنجيب المستخدم بالإيميل (Prepared Statement)
 * - password_verify بتقارن كلمة السر المدخلة بالهاش المحفوظ
 * - بعد النجاح بنعمل session جديدة ونحفظ بيانات المستخدم
 */
require_once __DIR__ . '/includes/functions.php';
guest_only();

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'اكتب بريد إلكتروني صحيح.';
    }

    if ($password === '') {
        $errors['password'] = 'اكتب كلمة السر.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT id, name, email, password FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // رسالة واحدة عامة عشان ما نعرفش حد أي الحقلين الغلط
        if (!$user || !password_verify($password, $user['password'])) {
            $errors['login'] = 'البريد الإلكتروني أو كلمة السر غير صحيحة.';
        } else {
            // 1) تغيير رقم الجلسة بعد الدخول (حماية من Session Fixation)
            session_regenerate_id(true);

            // 2) حفظ بيانات بسيطة عن المستخدم في الجلسة (من غير كلمة السر)
            $_SESSION['user'] = [
                'id'    => (int) $user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
            ];

            flash('success', 'أهلاً بيك يا ' . $user['name'] . '.');
            redirect('index.php');
        }
    }
}

$pageTitle = 'تسجيل الدخول';
include __DIR__ . '/includes/header.php';
?>

<div class="auth-card">
    <h1>تسجيل الدخول</h1>
    <p class="muted">ادخل بيانات حسابك للوصول للوحة المنتجات.</p>

    <?php if (isset($errors['login'])): ?>
        <div class="alert alert-error"><?= e($errors['login']) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="email">البريد الإلكتروني</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" dir="ltr" autocomplete="email">
            <?php if (isset($errors['email'])): ?>
                <span class="error"><?= e($errors['email']) ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="password">كلمة السر</label>
            <input type="password" id="password" name="password" dir="ltr" autocomplete="current-password">
            <?php if (isset($errors['password'])): ?>
                <span class="error"><?= e($errors['password']) ?></span>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-block">دخول</button>
    </form>

    <p class="auth-switch">معندكش حساب؟ <a href="register.php">سجّل حساب جديد</a></p>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
