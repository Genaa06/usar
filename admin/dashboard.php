<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('admin', '../login.php');

$stats = [];
$stats['users'] = $pdo->query("SELECT COUNT(*) c FROM users")->fetch()['c'];
$stats['sellers'] = $pdo->query("SELECT COUNT(*) c FROM sellers")->fetch()['c'];
$stats['customers'] = $pdo->query("SELECT COUNT(*) c FROM customers")->fetch()['c'];
$stats['stores'] = $pdo->query("SELECT COUNT(*) c FROM stores")->fetch()['c'];
$stats['products'] = $pdo->query("SELECT COUNT(*) c FROM products")->fetch()['c'];
$stats['orders'] = $pdo->query("SELECT COUNT(*) c FROM orders")->fetch()['c'];
$stats['sales'] = $pdo->query("SELECT COALESCE(SUM(total_amount),0) s FROM orders WHERE status != 'ملغي'")->fetch()['s'];

$topStores = $pdo->query("
    SELECT s.store_name, COALESCE(SUM(sa.total),0) total FROM stores s
    LEFT JOIN sales sa ON sa.store_id = s.id
    GROUP BY s.id ORDER BY total DESC LIMIT 5
")->fetchAll();

$topProducts = $pdo->query("
    SELECT p.name, SUM(sa.quantity) qty FROM sales sa
    JOIN products p ON p.id = sa.product_id
    GROUP BY p.id ORDER BY qty DESC LIMIT 5
")->fetchAll();

$recentOrders = $pdo->query("
    SELECT o.*, s.store_name FROM orders o JOIN stores s ON s.id = o.store_id ORDER BY o.created_at DESC LIMIT 6
")->fetchAll();

$badgeClass = ['جديد'=>'badge-new','قيد التجهيز'=>'badge-processing','جاهز'=>'badge-ready','تم الشحن'=>'badge-shipped','مكتمل'=>'badge-done','ملغي'=>'badge-cancelled'];

$basePath = '../';
$pageTitle = 'لوحة تحكم الإدارة';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <?php include 'sidebar.php'; ?>

  <main class="dash-main">
    <h1 class="dash-title">لوحة تحكم المدير</h1>

    <div class="grid grid-4" style="margin-bottom:26px;">
      <div class="stat-card"><div class="icon"><i class="fa-solid fa-users"></i></div><div><b><?php echo $stats['users']; ?></b><span>إجمالي المستخدمين</span></div></div>
      <div class="stat-card"><div class="icon"><i class="fa-solid fa-store"></i></div><div><b><?php echo $stats['sellers']; ?></b><span>عدد الأسر المنتجة</span></div></div>
      <div class="stat-card"><div class="icon"><i class="fa-solid fa-user"></i></div><div><b><?php echo $stats['customers']; ?></b><span>عدد العملاء</span></div></div>
      <div class="stat-card"><div class="icon"><i class="fa-solid fa-shop"></i></div><div><b><?php echo $stats['stores']; ?></b><span>عدد المتاجر</span></div></div>
    </div>
    <div class="grid grid-3" style="margin-bottom:26px;">
      <div class="stat-card"><div class="icon"><i class="fa-solid fa-box"></i></div><div><b><?php echo $stats['products']; ?></b><span>عدد المنتجات</span></div></div>
      <div class="stat-card"><div class="icon"><i class="fa-solid fa-bag-shopping"></i></div><div><b><?php echo $stats['orders']; ?></b><span>عدد الطلبات</span></div></div>
      <div class="stat-card"><div class="icon"><i class="fa-solid fa-sack-dollar"></i></div><div><b><?php echo formatPrice($stats['sales']); ?></b><span>إجمالي المبيعات</span></div></div>
    </div>

    <div class="grid grid-2">
      <div class="panel">
        <h3>أكثر المتاجر مبيعًا</h3>
        <table>
          <thead><tr><th>المتجر</th><th>إجمالي المبيعات</th></tr></thead>
          <tbody>
          <?php foreach ($topStores as $s): ?>
            <tr><td><?php echo clean($s['store_name']); ?></td><td><?php echo formatPrice($s['total']); ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="panel">
        <h3>أكثر المنتجات مبيعًا</h3>
        <table>
          <thead><tr><th>المنتج</th><th>الكمية المباعة</th></tr></thead>
          <tbody>
          <?php foreach ($topProducts as $p): ?>
            <tr><td><?php echo clean($p['name']); ?></td><td><?php echo $p['qty']; ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="panel">
      <h3>آخر الطلبات على المنصة</h3>
      <div class="table-wrap">
        <table>
          <thead><tr><th>رقم الطلب</th><th>المتجر</th><th>العميل</th><th>الإجمالي</th><th>الحالة</th><th>التاريخ</th></tr></thead>
          <tbody>
          <?php foreach ($recentOrders as $o): ?>
            <tr>
              <td>#<?php echo $o['id']; ?></td>
              <td><?php echo clean($o['store_name']); ?></td>
              <td><?php echo clean($o['customer_name']); ?></td>
              <td><?php echo formatPrice($o['total_amount']); ?></td>
              <td><span class="badge <?php echo $badgeClass[$o['status']] ?? ''; ?>"><?php echo $o['status']; ?></span></td>
              <td><?php echo formatDate($o['created_at']); ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<?php require_once '../includes/footer.php'; ?>
