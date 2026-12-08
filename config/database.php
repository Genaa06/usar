<?php
/**
 * ملف الاتصال بقاعدة البيانات
 * عدّل القيم التالية إذا اختلفت إعدادات XAMPP لديك
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'productive_families');
define('DB_USER', 'root');
define('DB_PASS', ''); // في XAMPP الافتراضي: بدون كلمة مرور

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die("خطأ في الاتصال بقاعدة البيانات: " . htmlspecialchars($e->getMessage()) .
        "<br>تأكد من تشغيل Apache وMySQL من XAMPP، ومن استيراد قاعدة البيانات productive_families.");
}
