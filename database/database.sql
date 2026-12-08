-- =====================================================================
-- منصة الأسر المنتجة - قاعدة البيانات الكاملة
-- productive_families
-- =====================================================================

CREATE DATABASE IF NOT EXISTS productive_families
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE productive_families;

-- ---------------------------------------------------------------------
-- جدول المستخدمين (المرجع الأساسي لكل أنواع الحسابات)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(30) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','seller','customer') NOT NULL DEFAULT 'customer',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- جدول الأسر المنتجة (بيانات إضافية لكل مستخدم بدور seller)
-- ---------------------------------------------------------------------
CREATE TABLE sellers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    family_name VARCHAR(150) NOT NULL,
    bio TEXT,
    logo VARCHAR(255) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    rating DECIMAL(2,1) DEFAULT 5.0,
    status ENUM('active','suspended') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- جدول العملاء (بيانات إضافية لكل مستخدم بدور customer)
-- ---------------------------------------------------------------------
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    address VARCHAR(255) DEFAULT NULL,
    city VARCHAR(100) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- جدول المتاجر (متجر واحد لكل أسرة منتجة)
-- ---------------------------------------------------------------------
CREATE TABLE stores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT NOT NULL,
    store_name VARCHAR(150) NOT NULL,
    description TEXT,
    cover_image VARCHAR(255) DEFAULT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES sellers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- جدول التصنيفات
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    icon VARCHAR(50) DEFAULT 'fa-tag',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- جدول المنتجات
-- ---------------------------------------------------------------------
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    store_id INT NOT NULL,
    category_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    quantity INT NOT NULL DEFAULT 0,
    min_stock INT NOT NULL DEFAULT 5,
    is_gift TINYINT(1) DEFAULT 0,
    status ENUM('available','unavailable') NOT NULL DEFAULT 'available',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- جدول حركة المخزون (سجل تدقيقي لكل تغيير)
-- ---------------------------------------------------------------------
CREATE TABLE inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    change_type ENUM('add','sale','adjustment') NOT NULL,
    quantity_change INT NOT NULL,
    quantity_after INT NOT NULL,
    note VARCHAR(255) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- جدول الطلبات
-- ---------------------------------------------------------------------
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    store_id INT NOT NULL,
    customer_name VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(30) NOT NULL,
    address VARCHAR(255) NOT NULL,
    payment_method ENUM('cod','demo_pay') NOT NULL DEFAULT 'cod',
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('جديد','قيد التجهيز','جاهز','تم الشحن','مكتمل','ملغي') NOT NULL DEFAULT 'جديد',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (store_id) REFERENCES stores(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- جدول عناصر الطلب
-- ---------------------------------------------------------------------
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- جدول الفواتير
-- ---------------------------------------------------------------------
CREATE TABLE invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL UNIQUE,
    invoice_number VARCHAR(50) NOT NULL UNIQUE,
    total_amount DECIMAL(10,2) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- جدول المبيعات (سجل مبيعات مجمّع لكل منتج عند اكتمال الطلب، يستخدم للتقارير والذكاء الاصطناعي)
-- ---------------------------------------------------------------------
CREATE TABLE sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    store_id INT NOT NULL,
    product_id INT NOT NULL,
    order_id INT NOT NULL,
    quantity INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    sale_date DATE NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (order_id) REFERENCES orders(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- جدول التقييمات
-- ---------------------------------------------------------------------
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    store_id INT DEFAULT NULL,
    product_id INT DEFAULT NULL,
    rating TINYINT NOT NULL,
    comment TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- جدول الإشعارات
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- بيانات تجريبية
-- =====================================================================

-- المستخدمون
-- ملاحظة مهمة: عمود password أدناه يحتوي مبدئيًا على نص وهمي "TEMP_HASH".
-- سبب ذلك أن password_hash() في PHP تولّد قيمة عشوائية مختلفة في كل مرة (salt عشوائي)
-- ولا يمكن توليدها بشكل صحيح من داخل ملف SQL ثابت.
-- لذلك بعد استيراد قاعدة البيانات مباشرة، افتح المتصفح على:
--   http://localhost/productive-families/database/seed_passwords.php
-- وسيقوم هذا الملف تلقائيًا باستبدال TEMP_HASH بكلمات مرور حقيقية مشفّرة
-- بدالة password_hash() لكل الحسابات التجريبية (Admin123 / Seller123 / Customer123).
INSERT INTO users (name, email, phone, password, role, status) VALUES
('مدير النظام', 'admin@example.com', '0500000000', 'TEMP_HASH', 'admin', 'active'),
('أسرة لمسة بيت', 'seller@example.com', '0511111111', 'TEMP_HASH', 'seller', 'active'),
('سارة العتيبي', 'customer@example.com', '0522222222', 'TEMP_HASH', 'customer', 'active'),
('أسرة نكهات الأصالة', 'nakhat@example.com', '0533333333', 'TEMP_HASH', 'seller', 'active'),
('أسرة يد الإبداع', 'ebda3@example.com', '0544444444', 'TEMP_HASH', 'seller', 'active'),
('منال الحربي', 'manal@example.com', '0555555555', 'TEMP_HASH', 'customer', 'active');

-- الأسر المنتجة
INSERT INTO sellers (user_id, family_name, bio, address, rating, status) VALUES
(2, 'أسرة لمسة بيت', 'أسرة منتجة متخصصة في المخبوزات والحلويات المنزلية الطازجة.', 'الرياض - حي النرجس', 4.8, 'active'),
(4, 'أسرة نكهات الأصالة', 'أطباق شعبية ومأكولات تقليدية بنكهة أصيلة.', 'جدة - حي الروضة', 4.6, 'active'),
(5, 'أسرة يد الإبداع', 'منتجات يدوية وإكسسوارات مصنوعة بحب وإتقان.', 'الدمام - حي الشاطئ', 4.9, 'active');

-- المتاجر
INSERT INTO stores (seller_id, store_name, description, phone, status) VALUES
(1, 'متجر لمسة بيت', 'كل ما يخص المخبوزات والحلويات المنزلية الطازجة يوميًا.', '0511111111', 'active'),
(2, 'متجر نكهات الأصالة', 'مأكولات شعبية أصيلة تُحضّر بطلبك.', '0533333333', 'active'),
(3, 'متجر يد الإبداع', 'إكسسوارات ومنتجات يدوية مميزة وهدايا فريدة.', '0544444444', 'active');

-- العملاء
INSERT INTO customers (user_id, address, city) VALUES
(3, 'حي الياسمين، شارع الأمير سلطان', 'الرياض'),
(6, 'حي العزيزية', 'جدة');

-- التصنيفات
INSERT INTO categories (name, icon, status) VALUES
('المأكولات', 'fa-utensils', 'active'),
('الحلويات', 'fa-cookie-bite', 'active'),
('المخبوزات', 'fa-bread-slice', 'active'),
('المشروبات', 'fa-mug-hot', 'active'),
('المنتجات اليدوية', 'fa-hands', 'active'),
('العطور', 'fa-spray-can', 'active'),
('الإكسسوارات', 'fa-gem', 'active'),
('الهدايا', 'fa-gift', 'active'),
('منتجات أخرى', 'fa-box', 'active');

-- المنتجات
INSERT INTO products (store_id, category_id, name, description, price, quantity, min_stock, is_gift, status) VALUES
(1, 3, 'كيكة تمر بالعسل', 'كيكة تمر منزلية طازجة محشوة بالعسل الطبيعي.', 45.00, 20, 5, 1, 'available'),
(1, 2, 'معمول بالتمر', 'معمول تقليدي محشو بالتمر الفاخر، علبة 12 قطعة.', 35.00, 30, 8, 1, 'available'),
(1, 3, 'خبز بالزعتر', 'خبز منزلي طازج محشو بالزعتر البلدي.', 15.00, 40, 10, 0, 'available'),
(2, 1, 'كبسة دجاج بيتية', 'كبسة دجاج بالأرز البسمتي ونكهات تقليدية.', 55.00, 12, 5, 0, 'available'),
(2, 1, 'مندي لحم', 'مندي لحم غنم طازج مطهو على الطريقة التقليدية.', 75.00, 8, 3, 0, 'available'),
(2, 4, 'قهوة عربية مطحونة', 'قهوة عربية مع الهيل، تحمص وتطحن يوميًا.', 40.00, 25, 6, 1, 'available'),
(3, 5, 'حقيبة يدوية مطرزة', 'حقيبة يدوية مصنوعة بالكروشيه والتطريز اليدوي.', 90.00, 10, 3, 1, 'available'),
(3, 7, 'طقم إكسسوارات فضة', 'طقم إكسسوارات مطلي فضة يشمل قلادة وأقراط.', 65.00, 15, 4, 1, 'available'),
(3, 6, 'عطر عود فاخر', 'عطر عود مركز مصنوع يدويًا بخلطة مميزة.', 120.00, 6, 3, 1, 'available'),
(3, 8, 'صندوق هدايا مميز', 'صندوق هدايا منسّق يحتوي على تشكيلة من المنتجات اليدوية.', 95.00, 4, 3, 1, 'available');
