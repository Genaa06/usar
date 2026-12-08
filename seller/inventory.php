<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../ai/demand_prediction.php';
requireRole('seller', '../login.php');

$sellerId = getSellerId($pdo);
$storeId = getStoreIdBySeller($pdo, $sellerId);

// تعديل يدوي سريع للمخزون
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adjust_stock'])) {
    $pid = (int)$_POST['product_id'];
    $newQty = max(0, (int)$_POST['new_quantity']);

    $check = $pdo->prepare("SELECT quantity FROM products WHERE id = ? AND store_id = ?");
    $check->execute([$pid, $storeId]);
    $current = $check->fetch();

    if ($current) {
        $diff = $newQty - $current['quantity'];
        $pdo->prepare("UPDATE products SET quantity = ? WHERE id = ?")->execute([$newQty, $pid]);
        $pdo->prepare("INSERT INTO inventory (product_id, change_type, quantity_change, quantity_after, note) VALUES (?, 'adjustment', ?, ?, 'تعديل يدوي من صفحة المخزون')")
            ->execute([$pid, $diff, $newQty]);
        setFlash('success', 'تم تحديث المخزون بنجاح.');
    }
    redirect('inventory.php');
}

$products = $pdo->prepare("SELECT * FROM products WHERE store_id = ? ORDER BY quantity ASC");
$products->execute([$storeId]);
$products = $products->fetchAll();

$flash = getFlash();
$basePath = '../';
$pageTitle = 'إدارة المخزون';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <?php include 'sidebar.php'; ?>

  <main class="dash-main">
    <h1 class="dash-title">إدارة المخزون</h1>
    <?php if ($flash): ?><div class="alert alert-<?php echo $flash['type']; ?>" data-autohide><?php echo clean($flash['message']); ?></div><?php endif; ?>

    <div class="table-wrap">
      <table>
        <thead><tr><th>المنتج</th><th>الكمية الحالية</th><th>الحد الأدنى</th><th>الحالة</th><th>توقع الذكاء الاصطناعي</th><th>تعديل سريع</th></tr></thead>
        <tbody>
        <?php foreach ($products as $p):
          $stock = stockStatus($p['quantity'], $p['min_stock']);
          $prediction = predictDemand($pdo, $p['id']);
        ?>
          <tr>
            <td><?php echo clean($p['name']); ?></td>
            <td><b><?php echo $p['quantity']; ?></b></td>
            <td><?php echo $p['min_stock']; ?></td>
            <td><span class="<?php echo $stock['class']; ?>"><?php echo $stock['label']; ?></span></td>
            <td style="font-size:0.82rem;color:var(--text-muted);">
              <?php if ($prediction['has_data']): ?>
                طلب متوقع: <b><?php echo $prediction['expected_demand']; ?></b> قطعة
                <?php if ($prediction['expected_demand'] > $p['quantity']): ?>
                  <br><span style="color:var(--warning);"><i class="fa-solid fa-triangle-exclamation"></i> قد ينفد قريبًا</span>
                <?php endif; ?>
              <?php else: ?>
                لا توجد بيانات مبيعات كافية بعد
              <?php endif; ?>
            </td>
            <td>
              <form method="post" style="display:flex;gap:6px;">
                <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                <input type="number" name="new_quantity" value="<?php echo $p['quantity']; ?>" min="0" style="width:80px;">
                <button type="submit" name="adjust_stock" class="btn btn-sm btn-outline">تحديث</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($products)): ?><tr><td colspan="6" style="text-align:center;color:var(--text-muted);">لا توجد منتجات بعد</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<?php require_once '../includes/footer.php'; ?>
