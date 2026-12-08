<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../ai/demand_prediction.php';
requireRole('seller', '../login.php');

$sellerId = getSellerId($pdo);
$storeId = getStoreIdBySeller($pdo, $sellerId);

$products = $pdo->prepare("SELECT * FROM products WHERE store_id = ? ORDER BY name");
$products->execute([$storeId]);
$products = $products->fetchAll();

$alerts = getStockAlerts($pdo, $storeId);

$basePath = '../';
$pageTitle = 'التقارير والذكاء الاصطناعي';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <?php include 'sidebar.php'; ?>

  <main class="dash-main">
    <h1 class="dash-title">التقارير والذكاء الاصطناعي</h1>
    <p style="color:var(--text-muted);margin-top:-14px;margin-bottom:26px;">
      يحلل النظام مبيعاتك خلال الأسابيع الماضية ليتوقع الطلب القادم ويقترح كمية الإنتاج المناسبة، ويرصد أي مخاطر نفاد للمخزون.
    </p>

    <?php if (!empty($alerts)): ?>
    <div class="panel" style="border-right:4px solid var(--warning);">
      <h3><i class="fa-solid fa-triangle-exclamation" style="color:var(--warning);"></i> تنبيهات المخزون الذكية</h3>
      <?php foreach ($alerts as $a): ?>
        <div style="padding:8px 0;border-bottom:1px solid var(--border);font-size:0.9rem;">
          <b><?php echo clean($a['product']); ?>:</b> <?php echo clean($a['message']); ?>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>المنتج</th><th>المخزون الحالي</th><th>متوسط المبيعات الأسبوعي</th>
            <th>اتجاه الطلب</th><th>الطلب المتوقع القادم</th><th>الكمية المقترح إنتاجها</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($products as $p): $s = suggestProductionQuantity($pdo, $p['id']); ?>
          <tr>
            <td><?php echo clean($p['name']); ?></td>
            <td><?php echo $p['quantity']; ?></td>
            <td><?php echo $s['average']; ?></td>
            <td>
              <?php if ($s['trend_per_week'] > 0): ?>
                <span style="color:var(--success);"><i class="fa-solid fa-arrow-trend-up"></i> بازدياد</span>
              <?php elseif ($s['trend_per_week'] < 0): ?>
                <span style="color:var(--danger);"><i class="fa-solid fa-arrow-trend-down"></i> بانخفاض</span>
              <?php else: ?>
                <span style="color:var(--text-muted);">ثابت</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($s['has_data']): ?>
                <b>الطلب المتوقع على هذا المنتج: <?php echo $s['expected_demand']; ?> قطعة</b>
              <?php else: ?>
                <span style="color:var(--text-muted);">لا توجد بيانات كافية</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($s['suggested_production'] > 0): ?>
                <b style="color:var(--primary-dark);">ننصح بإنتاج <?php echo $s['suggested_production']; ?> قطعة خلال الأسبوع القادم</b>
              <?php else: ?>
                <span style="color:var(--success);">المخزون كافٍ حاليًا</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($products)): ?><tr><td colspan="6" style="text-align:center;color:var(--text-muted);">لا توجد منتجات بعد</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="panel" style="margin-top:20px;font-size:0.85rem;color:var(--text-muted);">
      <b>كيف يعمل التوقع؟</b> يعتمد النظام على متوسط المبيعات الأسبوعية لكل منتج خلال آخر 6 أسابيع، بالإضافة إلى حساب اتجاه النمو أو الانخفاض بينها (باستخدام الانحدار الخطي البسيط)، ثم يجمع الطلب المتوقع مع هامش أمان يعتمد على الحد الأدنى للمخزون لتحديد الكمية المقترح إنتاجها.
    </div>
  </main>
</div>

<?php require_once '../includes/footer.php'; ?>
