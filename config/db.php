<?php
/**
 * إعدادات المشروع والاتصال بقاعدة البيانات
 * -------------------------------------------------
 * لو غيّرت إعدادات MySQL في XAMPP، عدّل القيم اللي تحت بس.
 */

// بيانات الاتصال الافتراضية في XAMPP (root من غير كلمة سر)
define('DB_HOST', 'localhost');
define('DB_NAME', 'product_manager');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// مجلد الصور على السيرفر، والمسار اللي بنستخدمه في وسوم <img>
define('UPLOAD_DIR', __DIR__ . '/../uploads/products/');
define('UPLOAD_URL', 'uploads/products/');
define('MAX_IMAGE_SIZE', 2 * 1024 * 1024); // 2 ميجابايت

// خليها true وقت التطوير عشان تشوف تفاصيل أي خطأ، وخليها false قبل التسليم
define('APP_DEBUG', true);

/**
 * بترجع اتصال PDO واحد بس (static) وبتستخدمه كل الصفحات.
 * PDO مع Prepared Statements = حماية من SQL Injection.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

        $options = [
            // أي خطأ في قاعدة البيانات يرمي Exception بدل ما يعدي بصمت
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // النتائج ترجع مصفوفات باسم العمود
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // تعطيل المحاكاة عشان الـ Prepared Statements تتنفذ فعلاً في MySQL
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            if (APP_DEBUG) {
                die('تعذر الاتصال بقاعدة البيانات: ' . $e->getMessage());
            }
            die('تعذر الاتصال بقاعدة البيانات. تأكد إن MySQL شغال وإن بيانات config/db.php صح.');
        }
    }

    return $pdo;
}
