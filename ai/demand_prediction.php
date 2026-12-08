<?php
/**
 * وحدة التنبؤ بالطلب واقتراح كمية الإنتاج
 * ------------------------------------------------------------
 * الفكرة: نحلل مبيعات المنتج خلال آخر عدة أسابيع، نحسب المتوسط
 * والاتجاه (Trend) البسيط بين الأسابيع، ثم نتوقع الطلب للأسبوع القادم.
 *
 * هذا نموذج إحصائي بسيط (Simple Linear Trend + Moving Average)
 * مصمم ليعمل بالكامل بلغة PHP و MySQL بدون أي حاجة لبايثون أو
 * مكتبات ذكاء اصطناعي خارجية، مع إمكانية استبداله لاحقًا بنموذج
 * تعلم آلي حقيقي (عبر واجهة API) دون تغيير الواجهة الخارجية لهذه الدوال.
 */

/**
 * يجلب مبيعات منتج معيّن مقسّمة على آخر $weeks أسابيع
 * يعيد مصفوفة من الأعداد المباعة لكل أسبوع (الأقدم أولًا)
 */
function getWeeklySales($pdo, $productId, $weeks = 4) {
    $stmt = $pdo->prepare("
        SELECT YEARWEEK(sale_date, 1) AS yw, SUM(quantity) AS qty
        FROM sales
        WHERE product_id = :pid AND sale_date >= DATE_SUB(CURDATE(), INTERVAL :weeks WEEK)
        GROUP BY yw
        ORDER BY yw ASC
    ");
    $stmt->bindValue(':pid', $productId, PDO::PARAM_INT);
    $stmt->bindValue(':weeks', $weeks, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    return array_map(fn($r) => (int)$r['qty'], $rows);
}

/**
 * التنبؤ بالطلب المتوقع للمنتج خلال الفترة القادمة (أسبوع)
 * يعتمد على متوسط المبيعات + اتجاه النمو/الانخفاض بين الأسابيع
 */
function predictDemand($pdo, $productId, $weeksHistory = 6) {
    $weeklySales = getWeeklySales($pdo, $productId, $weeksHistory);

    if (count($weeklySales) < 2) {
        // بيانات غير كافية لحساب اتجاه موثوق
        return [
            'has_data' => count($weeklySales) > 0,
            'weekly_sales' => $weeklySales,
            'average' => count($weeklySales) ? round(array_sum($weeklySales) / count($weeklySales)) : 0,
            'trend_per_week' => 0,
            'expected_demand' => count($weeklySales) ? (int)round($weeklySales[0] * 1.1) : 0,
        ];
    }

    $n = count($weeklySales);
    $average = array_sum($weeklySales) / $n;

    // حساب الاتجاه بطريقة الانحدار الخطي البسيط (Least Squares) بمحور x = رقم الأسبوع
    $sumX = 0; $sumY = 0; $sumXY = 0; $sumX2 = 0;
    foreach ($weeklySales as $i => $y) {
        $x = $i + 1;
        $sumX += $x;
        $sumY += $y;
        $sumXY += $x * $y;
        $sumX2 += $x * $x;
    }
    $denominator = ($n * $sumX2 - $sumX * $sumX);
    $slope = $denominator != 0 ? ($n * $sumXY - $sumX * $sumY) / $denominator : 0;

    // توقع الأسبوع القادم = آخر قيمة + الاتجاه، مع تنعيمه بالمتوسط لتفادي التذبذب الحاد
    $lastWeekValue = end($weeklySales);
    $rawPrediction = $lastWeekValue + $slope;
    $expected = max(0, (int)round(($rawPrediction * 0.6) + ($average * 0.4)));

    return [
        'has_data' => true,
        'weekly_sales' => $weeklySales,
        'average' => round($average, 1),
        'trend_per_week' => round($slope, 1),
        'expected_demand' => $expected,
    ];
}

/**
 * اقتراح كمية الإنتاج المناسبة للأسبوع القادم
 * يأخذ بعين الاعتبار: الطلب المتوقع، المخزون الحالي، وهامش أمان بسيط
 */
function suggestProductionQuantity($pdo, $productId) {
    $prediction = predictDemand($pdo, $productId);

    $stmt = $pdo->prepare("SELECT quantity, min_stock FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product) {
        return array_merge($prediction, ['suggested_production' => 0, 'stock_warning' => false]);
    }

    $safetyMargin = max($product['min_stock'], (int)round($prediction['expected_demand'] * 0.15));
    $neededTotal = $prediction['expected_demand'] + $safetyMargin;
    $suggestedProduction = max(0, $neededTotal - $product['quantity']);

    $stockWarning = $product['quantity'] < $prediction['expected_demand'];

    return array_merge($prediction, [
        'current_stock' => $product['quantity'],
        'safety_margin' => $safetyMargin,
        'suggested_production' => $suggestedProduction,
        'stock_warning' => $stockWarning,
    ]);
}

/**
 * فحص كل منتجات متجر معيّن وإرجاع قائمة بالمنتجات التي تحتاج تنبيه مخزون
 * بناءً على مقارنة المخزون الحالي بالطلب المتوقع (وليس فقط الحد الأدنى الثابت)
 */
function getStockAlerts($pdo, $storeId) {
    $stmt = $pdo->prepare("SELECT id, name, quantity, min_stock FROM products WHERE store_id = ?");
    $stmt->execute([$storeId]);
    $products = $stmt->fetchAll();

    $alerts = [];
    foreach ($products as $p) {
        $prediction = predictDemand($pdo, $p['id']);
        if ($p['quantity'] <= $p['min_stock']) {
            $alerts[] = [
                'product' => $p['name'],
                'type' => $p['quantity'] <= 0 ? 'out_of_stock' : 'low_stock',
                'message' => $p['quantity'] <= 0
                    ? 'غير متوفر: نفد المخزون بالكامل.'
                    : 'تنبيه: مخزون هذا المنتج منخفض.',
            ];
        } elseif ($prediction['has_data'] && $p['quantity'] < $prediction['expected_demand']) {
            $alerts[] = [
                'product' => $p['name'],
                'type' => 'demand_risk',
                'message' => 'تنبيه: المنتج قد ينفد قريبًا بناءً على الطلب المتوقع، ننصح بإعادة الإنتاج.',
            ];
        }
    }
    return $alerts;
}
