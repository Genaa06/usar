<?php
/**
 * دوال مساعدة عامة تستخدم في كل أنحاء الموقع
 */

// تنظيف المدخلات النصية لعرضها بأمان (منع XSS)
function clean($value) {
    return htmlspecialchars(trim($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// تنسيق السعر بالريال السعودي
function formatPrice($price) {
    return number_format((float)$price, 2) . ' ر.س';
}

// تنسيق التاريخ بشكل عربي مبسط
function formatDate($date) {
    if (!$date) return '-';
    return date('Y/m/d - H:i', strtotime($date));
}

// توليد رقم فاتورة فريد
function generateInvoiceNumber($orderId) {
    return 'INV-' . date('Ymd') . '-' . str_pad($orderId, 5, '0', STR_PAD_LEFT);
}

// إعادة توجيه إلى رابط معيّن
function redirect($url) {
    header("Location: " . $url);
    exit;
}

// عرض رسالة تنبيه (Flash Message) عبر الجلسة
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// رفع صورة والتحقق من نوعها وحجمها، يعيد اسم الملف الجديد أو null
function uploadImage($fileInputName, $destFolder = '../assets/uploads/products/') {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $file = $_FILES[$fileInputName];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowedTypes)) {
        return false; // نوع غير مسموح
    }
    if ($file['size'] > 3 * 1024 * 1024) { // 3MB حد أقصى
        return false;
    }
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $newName = uniqid('prod_') . '.' . strtolower($ext);
    $destPath = $destFolder . $newName;

    if (!is_dir($destFolder)) {
        mkdir($destFolder, 0755, true);
    }
    if (move_uploaded_file($file['tmp_name'], $destPath)) {
        return $newName;
    }
    return false;
}

// حساب حالة المخزون (متوفر / منخفض / نفذ)
function stockStatus($quantity, $minStock) {
    if ($quantity <= 0) {
        return ['label' => 'غير متوفر', 'class' => 'stock-out'];
    } elseif ($quantity <= $minStock) {
        return ['label' => 'مخزون منخفض', 'class' => 'stock-low'];
    }
    return ['label' => 'متوفر', 'class' => 'stock-ok'];
}

// جلب عدد عناصر السلة الحالية (من الجلسة)
function cartCount() {
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) return 0;
    $count = 0;
    foreach ($_SESSION['cart'] as $item) {
        $count += (int)$item['quantity'];
    }
    return $count;
}

// جلب إجمالي سعر السلة
function cartTotal($pdo) {
    if (empty($_SESSION['cart'])) return 0;
    $total = 0;
    foreach ($_SESSION['cart'] as $productId => $item) {
        $stmt = $pdo->prepare("SELECT price FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        if ($product) {
            $total += $product['price'] * $item['quantity'];
        }
    }
    return $total;
}

// يبني سلسلة نجوم (ممتلئة/فارغة) لعرض تقييم من 1 إلى 5
function renderStars($rating) {
    $rating = round((float)$rating);
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        $html .= $i <= $rating
            ? '<i class="fa-solid fa-star" style="color:#E3A50D;"></i>'
            : '<i class="fa-regular fa-star" style="color:#E3A50D;"></i>';
    }
    return $html;
}
