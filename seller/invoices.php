<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('seller', '../login.php');

$sellerId = getSellerId($pdo);
$storeId = getStoreIdBySeller($pdo, $sellerId);

$invoices = $pdo->prepare("
    SELECT i.*, o.customer_name, o.status FROM invoices i
    JOIN orders o ON o.id = i.order_id
    WHERE o.store_id = ? ORDER BY i.created_at DESC
");
$invoices->execute([$storeId]);
$invoices = $invoices->fetchAll();

$basePath = '../';
$pageTitle = 'الفواتير';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <?php include 'sidebar.php'; ?>

  <main class="dash-main">
    <h1 class="dash-title">الفواتير</h1>

    <div class="table-wrap">
      <table>
        <thead><tr><th>رقم الفاتورة</th><th>رقم الطلب</th><th>العميل</th><th>الإجمالي</th><th>حالة الطلب</th><th>التاريخ</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($invoices as $inv): ?>
          <tr>
            <td><?php echo clean($inv['invoice_number']); ?></td>
            <td>#<?php echo $inv['order_id']; ?></td>
            <td><?php echo clean($inv['customer_name']); ?></td>
            <td><?php echo formatPrice($inv['total_amount']); ?></td>
            <td><?php echo clean($inv['status']); ?></td>
            <td><?php echo formatDate($inv['created_at']); ?></td>
            <td><a href="../order.php?id=<?php echo $inv['order_id']; ?>" class="btn btn-sm btn-outline"><i class="fa-solid fa-print"></i> عرض / طباعة</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($invoices)): ?><tr><td colspan="7" style="text-align:center;color:var(--text-muted);">لا توجد فواتير بعد</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<?php require_once '../includes/footer.php'; ?>
