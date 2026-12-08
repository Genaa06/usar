<?php
/**
 * نقطة نهاية المساعد الذكي (Chat Assistant Endpoint)
 * تستقبل رسالة العميل عبر AJAX (POST) وتعيد رد نصي + اقتراحات منتجات بصيغة JSON
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/recommendations.php';

$message = trim($_POST['message'] ?? '');

if ($message === '') {
    echo json_encode(['reply' => 'الرجاء كتابة طلبك حتى أتمكن من مساعدتك.']);
    exit;
}

$result = recommendProducts($pdo, $message, 4);
$products = $result['products'];
$intent = $result['intent'];

if (empty($products)) {
    $reply = 'لم أجد منتجات مطابقة تمامًا لطلبك حاليًا، جرب ذكر ميزانية أو نوع منتج مختلف، أو تصفح <a href="products.php" target="_top">صفحة كل المنتجات</a>.';
} else {
    $intro = 'إليك أفضل ما وجدته لك';
    if ($intent['max_price'] !== null) $intro .= ' ضمن ميزانية ' . number_format($intent['max_price']) . ' ر.س';
    if ($intent['keyword']) $intro .= ' من تصنيف ' . $intent['keyword'];
    $intro .= ':';

    $list = '<ul style="padding-right:18px;margin:8px 0 0;">';
    foreach ($products as $p) {
        $list .= '<li style="margin-bottom:6px;">'
            . '<a href="product.php?id=' . $p['id'] . '" target="_top" style="font-weight:700;color:var(--primary);">' . htmlspecialchars($p['name']) . '</a>'
            . ' - ' . number_format($p['price'], 2) . ' ر.س'
            . ' <span style="color:#888;font-size:0.8rem;">(' . htmlspecialchars($p['store_name']) . ')</span>'
            . '</li>';
    }
    $list .= '</ul>';

    $reply = $intro . $list;
}

echo json_encode(['reply' => $reply, 'count' => count($products)]);
