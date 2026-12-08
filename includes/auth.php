<?php
/**
 * إدارة الجلسات والصلاحيات
 * يجب تضمين هذا الملف في بداية أي صفحة تحتاج تحققًا من تسجيل الدخول
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function currentUserRole() {
    return $_SESSION['role'] ?? null;
}

function currentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// يجب أن يكون المستخدم مسجلاً دخوله، وإلا يعاد توجيهه لصفحة الدخول
function requireLogin($redirectTo = '/productive-families/login.php') {
    if (!isLoggedIn()) {
        header("Location: " . $redirectTo);
        exit;
    }
}

// يجب أن يكون المستخدم من دور معيّن (admin / seller / customer)
function requireRole($role, $redirectTo = '/productive-families/login.php') {
    requireLogin($redirectTo);
    if (currentUserRole() !== $role) {
        header("Location: " . $redirectTo);
        exit;
    }
}

// جلب seller_id المرتبط بالمستخدم الحالي (لصاحب المتجر)
function getSellerId($pdo) {
    $stmt = $pdo->prepare("SELECT id FROM sellers WHERE user_id = ?");
    $stmt->execute([currentUserId()]);
    $row = $stmt->fetch();
    return $row ? $row['id'] : null;
}

// جلب store_id المرتبط بالمستخدم الحالي
function getStoreIdBySeller($pdo, $sellerId) {
    $stmt = $pdo->prepare("SELECT id FROM stores WHERE seller_id = ?");
    $stmt->execute([$sellerId]);
    $row = $stmt->fetch();
    return $row ? $row['id'] : null;
}

// جلب customer_id المرتبط بالمستخدم الحالي
function getCustomerId($pdo) {
    $stmt = $pdo->prepare("SELECT id FROM customers WHERE user_id = ?");
    $stmt->execute([currentUserId()]);
    $row = $stmt->fetch();
    return $row ? $row['id'] : null;
}
