<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('customer', '../login.php');

$customerId = getCustomerId($pdo);
$orders = $pdo->prepare("
    SELECT o.*, s.store_name FROM orders o JOIN stores s ON s.id = o.store_id
    WHERE o.customer_id = ? ORDER BY o.created_at DESC
");
$orders->execute([$customerId]);
$orders = $orders->fetchAll();

$badgeClass = ['جديد'=>'badge-new','قيد التجهيز'=>'badge-processing','جاهز'=>'badge-ready','تم الشحن'=>'badge-shipped','مكتمل'=>'badge-done','ملغي'=>'badge-cancelled'];

$basePath = '../';
$pageTitle = 'طلباتي';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <aside class="dash-sidebar">
    <a href="dashboard.php"><i class="fa-solid fa-gauge"></i> نظرة عامة</a>
    <a href="orders.php" class="active"><i class="fa-solid fa-bag-shopping"></i> طلباتي</a>
    <a href="profile.php"><i class="fa-solid fa-user"></i> بياناتي</a>
    <a href="../products.php"><i class="fa-solid fa-store"></i> متابعة التسوق</a>
  </aside>

  <main class="dash-main">
    <h1 class="dash-title">طلباتي</h1>
    <div class="table-wrap">
      <table>
        <thead><tr><th>رقم الطلب</th><th>المتجر</th><th>الإجمالي</th><th>طريقة الدفع</th><th>الحالة</th><th>التاريخ</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td>#<?php echo $o['id']; ?></td>
            <td><?php echo clean($o['store_name']); ?></td>
            <td><?php echo formatPrice($o['total_amount']); ?></td>
            <td><?php echo $o['payment_method'] === 'cod' ? 'الدفع عند الاستلام' : 'دفع تجريبي'; ?></td>
            <td><span class="badge <?php echo $badgeClass[$o['status']] ?? ''; ?>"><?php echo $o['status']; ?></span></td>
            <td><?php echo formatDate($o['created_at']); ?></td>
            <td><a href="../order.php?id=<?php echo $o['id']; ?>" class="btn btn-sm btn-outline">تفاصيل / فاتورة</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($orders)): ?><tr><td colspan="7" style="text-align:center;color:var(--text-muted);">لا توجد طلبات بعد</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<?php require_once '../includes/footer.php'; ?>
