# مشروع إدارة المنتجات — PHP & MySQL

مشروع ويب بسيط ومتكامل لإدارة المنتجات، مبني بـ **PHP** و**MySQL** مع واجهة **HTML/CSS** عربية (RTL)، من غير أي frameworks أو مكتبات خارجية.

المشروع بيغطي المطلوب في المشروع:

1. **Authentication & Validation** — تسجيل حساب جديد، وتسجيل دخول ببيانات الحساب، مع فاليديشن كامل على السيرفر.
2. **CRUD Operations (Products)** — إضافة منتج، عرض المنتجات، تعديل منتج، حذف منتج.

---

## 1. المتطلبات

- **XAMPP** (أو أي سيرفر فيه Apache + PHP + MySQL). المشروع اتجرب على PHP 8.
- متصفح حديث.
- مفيش أي مكتبات خارجية، ولا Composer.

## 2. طريقة التشغيل على XAMPP (خطوة بخطوة)

1. **شغّل XAMPP**: افتح لوحة XAMPP وشغّل **Apache** و**MySQL**.
2. **انسخ المشروع**: حط مجلد `product-manager` جوه:
   - على Windows: `C:\xampp\htdocs\`
   - على Linux/Mac: `/opt/lampp/htdocs/` أو `/Applications/XAMPP/htdocs/`

   النتيجة: `C:\xampp\htdocs\product-manager\`
3. **اعمل قاعدة البيانات**:
   - افتح `http://localhost/phpmyadmin`
   - من التاب اليمين اختار **Import**
   - اختار ملف `sql/database.sql` واضغط **Go**
   - كده اتعملت قاعدة بيانات `product_manager` ومعاها جدولين `users` و `products` وبيانات تجريبية.
4. **راجع إعدادات الاتصال** (لو محتاج): الملف `config/db.php`
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'product_manager');
   define('DB_USER', 'root');
   define('DB_PASS', '');   // في XAMPP الافتراضي كلمة السر فاضية
   ```
5. **افتح المشروع**: `http://localhost/product-manager/`

### بيانات الدخول الافتراضية

| البريد الإلكتروني | كلمة السر |
|---|---|
| `admin@example.com` | `Ahmed@1234` |

> تقدر كمان تعمل حساب جديد من صفحة **حساب جديد**، والحساب بيتحفظ في قاعدة البيانات بنفس الطريقة.

## 3. هيكل الملفات

```
product-manager/
├── config/
│   └── db.php              اتصال قاعدة البيانات (PDO) + ثوابت المشروع
├── includes/
│   ├── functions.php       الدوال المشتركة (CSRF، الفلاش، الحماية، رفع الصور)
│   ├── header.php          الهيدر والقائمة العلوية
│   └── footer.php          الفوتر
├── assets/
│   └── css/style.css       كل الستايل
├── uploads/
│   └── products/           صور المنتجات المرفوعة
├── sql/
│   └── database.sql        إنشاء الجداول + بيانات تجريبية
├── index.php               الصفحة الرئيسية (محمية) + إحصائيات
├── register.php            إنشاء حساب
├── login.php               تسجيل الدخول
├── logout.php              تسجيل الخروج
├── products.php            عرض المنتجات + بحث + ترقيم صفحات
├── product_create.php      إضافة منتج
├── product_edit.php        تعديل منتج
├── product_delete.php      حذف منتج
└── README.md
```

## 4. إيه اللي اتنفذ بالظبط

### أولًا: Authentication & Validation

| المطلوب | مكانه | التفاصيل |
|---|---|---|
| Register (إنشاء حساب) | `register.php` | اسم + إيميل + كلمة سر + تأكيد كلمة السر |
| Login (تسجيل دخول) | `login.php` | إيميل + كلمة سر، ومقارنة بكلمة السر المشفرة |
| Validation | `register.php` / `login.php` / `product_*.php` | فاليديشن على السيرفر لكل حقل مع رسائل خطأ عربية واضحة |
| حماية الصفحات | `includes/functions.php` → `require_login()` | أي صفحة محمية بترجع لصفحة الدخول لو مفيش جلسة |

**أمثلة على الفاليديشن:**
- الاسم: مطلوب، من 3 لـ 100 حرف.
- الإيميل: مطلوب، صيغة صحيحة (`filter_var`)، ومش مسجل قبل كده (استعلام بـ Prepared Statement).
- كلمة السر: 8 حروف على الأقل، ولازم تتطابق مع التأكيد.
- المنتج: الاسم مطلوب (3–150 حرف)، السعر رقم ≥ 0، الكمية رقم صحيح ≥ 0، والصورة (لو موجودة) نوعها وحجمها متظبطين.

### ثانيًا: CRUD للمنتجات

| العملية | الملف | التفاصيل |
|---|---|---|
| **Create** | `product_create.php` | إضافة منتج مع رفع صورة اختيارية |
| **Read** | `products.php` | جدول بكل المنتجات + بحث بالاسم أو الوصف + ترقيم صفحات (6 في الصفحة) |
| **Update** | `product_edit.php` | تعديل بيانات المنتج وتغيير الصورة (مع حذف الصورة القديمة) |
| **Delete** | `product_delete.php` | حذف المنتج وصورته، بـ POST + توكن CSRF |

### إضافات

- **لوحة إحصائيات** في `index.php`: عدد المنتجات، إجمالي القطع، قيمة المخزن، وآخر 5 منتجات.
- **رسائل فلاش** (نجاح/خطأ) بتظهر مرة واحدة بعد كل عملية.
- **واجهة عربية RTL** وستايل متجاوب (الجدول بيتحول لكروت على الموبايل).
- **حساب واحد** لكل مستخدم، وكل مستخدم مسجل يشوف كل المنتجات (المشروع مش multi-tenant، وده مش مطلوب).

## 5. أهم أجزاء الكود (اللي بتتسأل في المناقشة)

### أ) الاتصال بقاعدة البيانات — `config/db.php`

بنستخدم **PDO** مع 3 إعدادات مهمة:

```php
PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // أي خطأ يرمي Exception
PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // النتائج كمصفوفات
PDO::ATTR_EMULATE_PREPARES   => false,                  // Prepared Statements حقيقية في MySQL
```

### ب) منع SQL Injection — Prepared Statements

كل استعلام فيه بيانات من المستخدم بيتنفذ بـ `prepare` + `execute`:

```php
$stmt = db()->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
```

الـ `?` بتتحول لقيمة منفصلة عن الاستعلام، فالمستخدم مهما كتب في الحقل مش هيقدر يغيّر شكل الاستعلام.
في الترقيم بنستخدم `bindValue(..., PDO::PARAM_INT)` عشان `LIMIT` و`OFFSET` أرقام.

### ج) تشفير كلمة السر — `password_hash` / `password_verify`

```php
// وقت التسجيل
password_hash($password, PASSWORD_DEFAULT);   // bcrypt

// وقت الدخول
password_verify($password, $user['password']);
```

كلمة السر مش بتتحفظ زي ما هي أبدًا، وبيتحفظ الـ hash بس. ولما المستخدم يدخل، بنعمل hash للكلمة اللي كتبها ونقارن.

### د) الجلسات — `session`

- بعد نجاح الدخول بنحفظ `$_SESSION['user']` (من غير كلمة السر).
- بنستخدم `session_regenerate_id(true)` بعد الدخول لمنع **Session Fixation**.
- `logout.php` بيمسح الجلسة والكوكي.

### هـ) حماية CSRF

- `csrf_token()` بتعمل توكن عشوائي في الجلسة.
- `csrf_field()` بتحطه في كل فورم كحقل مخفي.
- `csrf_verify()` بتقارن التوكن اللي راجع باللي في الجلسة بـ `hash_equals`.
- لو مش متطابق: الطلب بيترفض برمز **419**.

### و) منع XSS

كل قيمة بتتطبع في HTML بتعدي على `e()`:

```php
function e(?string $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
```

### ز) رفع الصور — `upload_product_image()`

1. التأكد إن فيه ملف وإن مفيش خطأ رفع.
2. الحد الأقصى 2 ميجابايت.
3. التأكد إن الملف صورة حقيقية بـ `getimagesize` (مش بالامتداد بس).
4. اسم عشوائي للملف (`bin2hex(random_bytes(8))`) عشان ما يحصلش تعارض.
5. `move_uploaded_file` لمجلد `uploads/products/`.
6. فيه `.htaccess` جوه المجلد بيمنع تنفيذ أي PHP فيه.

### ح) ترقيم الصفحات — `products.php`

1. بنجيب العدد الكلي بـ `COUNT(*)`.
2. بنحسب عدد الصفحات: `ceil($total / $perPage)`.
3. بنجيب صفحة واحدة بس: `LIMIT ? OFFSET ?`.
4. روابط الصفحات بتحافظ على كلمة البحث.

## 6. الأمان — ملخص سريع

| الخطر | الحل في المشروع |
|---|---|
| SQL Injection | Prepared Statements في كل استعلام |
| XSS | `htmlspecialchars` عبر دالة `e()` |
| CSRF | توكن في كل فورم + تحقق `hash_equals` |
| تخزين كلمات السر | `password_hash` (bcrypt) |
| Session Fixation | `session_regenerate_id(true)` بعد الدخول |
| رفع ملفات خطرة | تحقق من نوع الصورة الحقيقي + منع تنفيذ PHP في مجلد الصور |
| الوصول لصفحات محمية | `require_login()` في أول كل صفحة محمية |

## 7. الرفع على GitHub

المشروع جاهز كـ git repository وفيه commits متدرجة. لو هترفعه:

```bash
cd product-manager
git remote add origin https://github.com/<username>/product-manager.git
git branch -M main
git push -u origin main
```

ملاحظات:
- ملف `.gitignore` مستثني صور المنتجات المرفوعة وملفات النظام.
- مفيش أي بيانات سرية في الريبو (بيانات الاتصال الافتراضية بتاعة XAMPP بس).

## 8. أسئلة متوقعة في المناقشة (وإجابات قصيرة)

**إيه الفرق بين GET و POST هنا؟**
GET للعرض والبحث (بيانات في الرابط)، POST لأي حاجة بتغيّر بيانات (تسجيل، إضافة، تعديل، حذف).

**ليه الحذف POST مش رابط؟**
عشان ما ينفعش يتنفذ من رابط أو صورة أو زائر بيفتح لينك بالغلط، وكمان عشان يعدي على توكن CSRF.

**إيه اللي بيحصل لو حاولت أدخل على `products.php` وأنا مش مسجل؟**
`require_login()` بترجعك لـ `login.php` مع رسالة، ومفيش أي بيانات بتظهر.

**إزاي بتتأكد إن الإيميل مش مكرر؟**
استعلام `SELECT id FROM users WHERE email = ?` قبل الإضافة، وكمان `UNIQUE KEY` على العمود في قاعدة البيانات كضمان أخير.

**ليه بتستخدم `PDO` مش `mysqli`؟**
PDO بتدعم أكتر من نوع قاعدة بيانات، وبتسهل التعامل مع الأخطاء (Exceptions) وPrepared Statements.

**إيه اللي بيحصل لو رفعت ملف مش صورة؟**
`getimagesize()` بترجع false، فبيظهر خطأ عربي وبيتمنع الرفع.

## 9. ملاحظات وحدود

- المشروع مش فيه نظام صلاحيات (roles): كل مستخدم مسجل عنده نفس الصلاحيات.
- مفيش استعادة كلمة سر بالإيميل (مش مطلوب في المتطلبات).
- مفيش rate limiting على محاولات الدخول (لو حبيت نضيفه سهل: عدّاد في الجلسة).
- رسائل الخطأ بتظهر في نفس الصفحة (مفيش PRG كامل في حالة الخطأ) عشان تفضل القيم اللي المستخدم كتبها ظاهرة.
- `APP_DEBUG` في `config/db.php` متسابة `true` عشان تشوف تفاصيل أي مشكلة وقت التطوير؛ الأفضل تخليها `false` قبل التسليم النهائي.
