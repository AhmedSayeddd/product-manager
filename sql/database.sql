-- ============================================================
--  قاعدة بيانات مشروع إدارة المنتجات
--  طريقة الاستيراد: phpMyAdmin > Import > اختر الملف ده > Go
--  ملاحظة: الملف ده بيعمل DROP للجداول القديمة، يعني أي بيانات موجودة هتتمسح.
-- ============================================================

CREATE DATABASE IF NOT EXISTS product_manager
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE product_manager;

DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;

-- ------------------------------------------------------------
-- جدول المستخدمين
-- كلمة السر محفوظة كـ hash (bcrypt) مش نص عادي
-- ------------------------------------------------------------
CREATE TABLE users (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(190) NOT NULL,
    password   VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- جدول المنتجات
-- ------------------------------------------------------------
CREATE TABLE products (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(150) NOT NULL,
    description TEXT NULL,
    price       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    quantity    INT NOT NULL DEFAULT 0,
    image       VARCHAR(255) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_products_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- بيانات تجريبية
-- حساب جاهز: admin@example.com / Ahmed@1234
-- ------------------------------------------------------------
INSERT INTO users (name, email, password) VALUES
('أحمد السيد', 'admin@example.com', '$2y$10$wOxh7wgGQDSLn7yszr9CKOnXZ8fSuDZjjqhkIkrbCFXx9QULcSiS2');

INSERT INTO products (name, description, price, quantity) VALUES
('لابتوب Lenovo IdeaPad 3', 'معالج Core i5 الجيل الحادي عشر، رام 8 جيجا، هارد 512 جيجا SSD', 18500.00, 4),
('موبايل Samsung Galaxy A54', 'شاشة 6.4 بوصة، كاميرا 50 ميجابكسل، بطارية 5000 مللي أمبير', 12750.00, 7),
('سماعات JBL Tune 510BT', 'سماعات بلوتوث لاسلكية بصوت نقي وبطارية تدوم 40 ساعة', 1450.00, 12),
('كيبورد ميكانيكي Redragon', 'كيبورد ألعاب بإضاءة RGB ومفاتيح ميكانيكية', 900.00, 9),
('ماوس لاسلكي Logitech M170', 'ماوس لاسلكي بسيط ومريح للاستخدام اليومي', 320.00, 20),
('شاشة Dell 24 بوصة', 'شاشة IPS بدقة Full HD ومنافذ HDMI و VGA', 4200.00, 3),
('فلاشة SanDisk 64 جيجا', 'فلاشة USB 3.0 سريعة لنقل الملفات', 280.00, 25),
('راوتر TP-Link Archer C6', 'راوتر واي فاي ثنائي النطاق بسرعة 1200 ميجابت', 1150.00, 6);
