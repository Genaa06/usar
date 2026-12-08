<?php
/**
 * ملف تشغيل لمرة واحدة فقط بعد استيراد database.sql مباشرة.
 * يقوم بتشفير كلمات المرور التجريبية فعليًا باستخدام password_hash()
 * حتى تعمل شاشة تسجيل الدخول بشكل صحيح وآمن.
 *
 * افتح في المتصفح: http://localhost/productive-families/database/seed_passwords.php
 * بعد التشغيل مرة واحدة يمكنك حذف هذا الملف أو تجاهله (لن يضر بشيء لو شغّلته أكثر من مرة).
 */
require_once __DIR__ . '/../config/database.php';

$accounts = [
    'admin@example.com'    => 'Admin123',
    'seller@example.com'   => 'Seller123',
    'customer@example.com' => 'Customer123',
    'nakhat@example.com'   => 'Seller123',
    'ebda3@example.com'    => 'Seller123',
    'manal@example.com'    => 'Customer123',
];

echo "<!DOCTYPE html><html lang='ar' dir='rtl'><head><meta charset='UTF-8'><title>إعداد كلمات المرور</title>
<style>body{font-family:Tahoma,Arial;background:#f7f7fb;padding:40px;}
.box{max-width:640px;margin:auto;background:#fff;border-radius:12px;padding:30px;box-shadow:0 4px 15px rgba(0,0,0,.08)}
h1{color:#2d6a9f}ul{line-height:2}li{color:#1a7a3c}</style></head><body><div class='box'>";
echo "<h1>تهيئة الحسابات التجريبية</h1><ul>";

$updated = 0;
foreach ($accounts as $email => $plainPassword) {
    $hash = password_hash($plainPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = :hash WHERE email = :email");
    $stmt->execute(['hash' => $hash, 'email' => $email]);
    if ($stmt->rowCount() > 0) {
        $updated++;
        echo "<li>تم تحديث كلمة المرور لحساب: {$email}</li>";
    } else {
        echo "<li style='color:#b33'>لم يتم العثور على المستخدم: {$email}</li>";
    }
}

echo "</ul><p>تم تحديث {$updated} حساب/حسابات بنجاح. يمكنك الآن الذهاب إلى صفحة تسجيل الدخول.</p>";
echo "<p><a href='../login.php'>الذهاب إلى تسجيل الدخول</a></p>";
echo "</div></body></html>";
