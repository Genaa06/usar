<?php
/**
 * وحدة التوصيات الذكية للعميل
 * ------------------------------------------------------------
 * تعتمد على منطق فلترة وترتيب واضح (Rule-based Recommendation)
 * مبني على PHP و MySQL فقط، بحيث يمكن تطويره مستقبلًا وربطه
 * بواجهة API لنموذج ذكاء اصطناعي حقيقي دون تغيير طريقة استدعائه.
 */

/**
 * يستخرج من نص حر (رسالة العميل) نية البحث: الميزانية، المناسبة/الكلمة المفتاحية
 */
function extractIntent($message) {
    $intent = ['max_price' => null, 'keyword' => null, 'is_gift' => false];

    // البحث عن رقم يمثل الميزانية بعد كلمات مثل: أقل من / ميزانيتي / ريال
    if (preg_match('/(\d+)\s*(ريال|ر\.س)?/u', $message, $matches)) {
        $intent['max_price'] = (float)$matches[1];
    }

    // كلمات تدل على أن الغرض هدية
    if (preg_match('/هدي[ةه]|مناسبة|عيد|تخرج|مولود/u', $message)) {
        $intent['is_gift'] = true;
    }

    // كلمات مفتاحية للتصنيفات الشائعة
    $keywordsMap = [
        'حلويات' => 'حلويات', 'حلا' => 'حلويات', 'كيك' => 'حلويات',
        'مخبوزات' => 'مخبوزات', 'خبز' => 'مخبوزات',
        'مأكولات' => 'مأكولات', 'أكل' => 'مأكولات', 'طعام' => 'مأكولات',
        'مشروبات' => 'مشروبات', 'قهوة' => 'مشروبات',
        'عطر' => 'العطور', 'عطور' => 'العطور',
        'اكسسوار' => 'الإكسسوارات', 'إكسسوار' => 'الإكسسوارات',
        'يدوي' => 'المنتجات اليدوية', 'كروشيه' => 'المنتجات اليدوية',
    ];
    foreach ($keywordsMap as $word => $category) {
        if (mb_stripos($message, $word) !== false) {
            $intent['keyword'] = $category;
            break;
        }
    }

    return $intent;
}

/**
 * يبحث عن أفضل المنتجات المطابقة لنية العميل المستخرجة من رسالته
 */
function recommendProducts($pdo, $message, $limit = 4) {
    $intent = extractIntent($message);

    $where = ["p.status = 'available'", "p.quantity > 0"];
    $params = [];

    if ($intent['max_price'] !== null) {
        $where[] = "p.price <= :max_price";
        $params['max_price'] = $intent['max_price'];
    }
    if ($intent['is_gift']) {
        $where[] = "p.is_gift = 1";
    }
    if ($intent['keyword']) {
        $where[] = "c.name LIKE :cat";
        $params['cat'] = '%' . $intent['keyword'] . '%';
    }

    $sql = "SELECT p.*, s.store_name, c.name AS category_name FROM products p
            JOIN stores s ON s.id = p.store_id
            JOIN categories c ON c.id = p.category_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.price ASC LIMIT :limit";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue(':' . $key, $val);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $results = $stmt->fetchAll();

    // إذا لم نجد نتائج مطابقة تمامًا، نخفف الشروط تدريجيًا (نتجاهل التصنيف أولًا)
    if (empty($results) && $intent['keyword']) {
        $intent['keyword'] = null;
        return recommendProductsLoose($pdo, $intent, $limit);
    }
    if (empty($results) && $intent['max_price'] !== null) {
        return recommendProductsLoose($pdo, ['max_price' => null, 'is_gift' => $intent['is_gift'], 'keyword' => null], $limit);
    }

    return ['intent' => $intent, 'products' => $results];
}

function recommendProductsLoose($pdo, $intent, $limit) {
    $where = ["p.status = 'available'", "p.quantity > 0"];
    $params = [];
    if (!empty($intent['max_price'])) { $where[] = "p.price <= :max_price"; $params['max_price'] = $intent['max_price']; }
    if (!empty($intent['is_gift'])) { $where[] = "p.is_gift = 1"; }

    $sql = "SELECT p.*, s.store_name, c.name AS category_name FROM products p
            JOIN stores s ON s.id = p.store_id
            JOIN categories c ON c.id = p.category_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.created_at DESC LIMIT :limit";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $val) { $stmt->bindValue(':' . $key, $val); }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return ['intent' => $intent, 'products' => $stmt->fetchAll()];
}
