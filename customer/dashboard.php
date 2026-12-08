<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('customer', '../login.php');

$customerId = getCustomerId($pdo);

$totalOrders = $pdo->prepare("SELECT COUNT(*) c FROM orders WHERE customer_id = ?");
$totalOrders->execute([$customerId]);
$totalOrders = $totalOrders->fetch()['c'];

$totalSpent = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) s FROM orders WHERE customer_id = ? AND status != 'ملغي'");
$totalSpent->execute([$customerId]);
$totalSpent = $totalSpent->fetch()['s'];

$activeOrders = $pdo->prepare("SELECT COUNT(*) c FROM orders WHERE customer_id = ? AND status NOT IN ('مكتمل','ملغي')");
$activeOrders->execute([$customerId]);
$activeOrders = $activeOrders->fetch()['c'];

$recentOrders = $pdo->prepare("
    SELECT o.*, s.store_name FROM orders o JOIN stores s ON s.id = o.store_id
    WHERE o.customer_id = ? ORDER BY o.created_at DESC LIMIT 5
");
$recentOrders->execute([$customerId]);
$recentOrders = $recentOrders->fetchAll();

$basePath = '../';
$pageTitle = 'حسابي';
require_once '../includes/header.php';
require_once '../includes/navbar.php';

$badgeClass = ['جديد'=>'badge-new','قيد التجهيز'=>'badge-processing','جاهز'=>'badge-ready','تم الشحن'=>'badge-shipped','مكتمل'=>'badge-done','ملغي'=>'badge-cancelled'];
?>

<div class="dash-layout container-app">
  <aside class="dash-sidebar">
    <a href="dashboard.php" class="active"><i class="fa-solid fa-gauge"></i> نظرة عامة</a>
    <a href="orders.php"><i class="fa-solid fa-bag-shopping"></i> طلباتي</a>
    <a href="profile.php"><i class="fa-solid fa-user"></i> بياناتي</a>
    <a href="../products.php"><i class="fa-solid fa-store"></i> متابعة التسوق</a>
  </aside>

  <main class="dash-main">
    <h1 class="dash-title">مرحبًا، <?php echo clean($_SESSION['name']); ?> 👋</h1>

    <div class="grid grid-3" style="margin-bottom:30px;">
      <div class="stat-card"><div class="icon"><i class="fa-solid fa-bag-shopping"></i></div><div><b><?php echo $totalOrders; ?></b><span>إجمالي الطلبات</span></div></div>
      <div class="stat-card"><div class="icon"><i class="fa-solid fa-clock"></i></div><div><b><?php echo $activeOrders; ?></b><span>طلبات جارية</span></div></div>
      <div class="stat-card"><div class="icon"><i class="fa-solid fa-sack-dollar"></i></div><div><b><?php echo formatPrice($totalSpent); ?></b><span>إجمالي المصروف</span></div></div>
    </div>

    <div class="panel">
      <h3>آخر الطلبات</h3>
      <div class="table-wrap">
        <table>
          <thead><tr><th>رقم الطلب</th><th>المتجر</th><th>الإجمالي</th><th>الحالة</th><th>التاريخ</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($recentOrders as $o): ?>
            <tr>
              <td>#<?php echo $o['id']; ?></td>
              <td><?php echo clean($o['store_name']); ?></td>
              <td><?php echo formatPrice($o['total_amount']); ?></td>
              <td><span class="badge <?php echo $badgeClass[$o['status']] ?? ''; ?>"><?php echo $o['status']; ?></span></td>
              <td><?php echo formatDate($o['created_at']); ?></td>
              <td><a href="../order.php?id=<?php echo $o['id']; ?>" class="btn btn-sm btn-outline">تفاصيل</a></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($recentOrders)): ?><tr><td colspan="6" style="text-align:center;color:var(--text-muted);">لا توجد طلبات بعد</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<?php require_once '../includes/footer.php'; ?>
