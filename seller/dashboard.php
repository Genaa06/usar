<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('seller', '../login.php');

$sellerId = getSellerId($pdo);
$storeId = getStoreIdBySeller($pdo, $sellerId);

$totalSales = $pdo->prepare("SELECT COALESCE(SUM(total),0) s FROM sales WHERE store_id = ?");
$totalSales->execute([$storeId]);
$totalSales = $totalSales->fetch()['s'];

$totalOrders = $pdo->prepare("SELECT COUNT(*) c FROM orders WHERE store_id = ?");
$totalOrders->execute([$storeId]);
$totalOrders = $totalOrders->fetch()['c'];

$totalProducts = $pdo->prepare("SELECT COUNT(*) c FROM products WHERE store_id = ?");
$totalProducts->execute([$storeId]);
$totalProducts = $totalProducts->fetch()['c'];

$lowStock = $pdo->prepare("SELECT * FROM products WHERE store_id = ? AND quantity <= min_stock ORDER BY quantity ASC");
$lowStock->execute([$storeId]);
$lowStock = $lowStock->fetchAll();

$bestSellers = $pdo->prepare("
    SELECT p.name, SUM(sa.quantity) total_sold FROM sales sa
    JOIN products p ON p.id = sa.product_id
    WHERE sa.store_id = ? GROUP BY p.id ORDER BY total_sold DESC LIMIT 5
");
$bestSellers->execute([$storeId]);
$bestSellers = $bestSellers->fetchAll();

$dailySales = $pdo->prepare("
    SELECT DATE(sale_date) d, SUM(total) t FROM sales WHERE store_id = ? AND sale_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(sale_date) ORDER BY d
");
$dailySales->execute([$storeId]);
$dailySales = $dailySales->fetchAll();

$monthlySalesRow = $pdo->prepare("SELECT COALESCE(SUM(total),0) t FROM sales WHERE store_id = ? AND MONTH(sale_date)=MONTH(CURDATE()) AND YEAR(sale_date)=YEAR(CURDATE())");
$monthlySalesRow->execute([$storeId]);
$monthlySales = $monthlySalesRow->fetch()['t'];

$recentOrders = $pdo->prepare("SELECT * FROM orders WHERE store_id = ? ORDER BY created_at DESC LIMIT 5");
$recentOrders->execute([$storeId]);
$recentOrders = $recentOrders->fetchAll();

$badgeClass = ['جديد'=>'badge-new','قيد التجهيز'=>'badge-processing','جاهز'=>'badge-ready','تم الشحن'=>'badge-shipped','مكتمل'=>'badge-done','ملغي'=>'badge-cancelled'];

$basePath = '../';
$pageTitle = 'لوحة تحكم المتجر';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <?php include 'sidebar.php'; ?>

  <main class="dash-main">
    <h1 class="dash-title">لوحة تحكم <?php echo clean($_SESSION['name']); ?></h1>

    <div class="grid grid-4" style="margin-bottom:26px;">
      <div class="stat-card"><div class="icon"><i class="fa-solid fa-sack-dollar"></i></div><div><b><?php echo formatPrice($totalSales); ?></b><span>إجمالي المبيعات</span></div></div>
      <div class="stat-card"><div class="icon"><i class="fa-solid fa-bag-shopping"></i></div><div><b><?php echo $totalOrders; ?></b><span>إجمالي الطلبات</span></div></div>
      <div class="stat-card"><div class="icon"><i class="fa-solid fa-box"></i></div><div><b><?php echo $totalProducts; ?></b><span>عدد المنتجات</span></div></div>
      <div class="stat-card"><div class="icon"><i class="fa-solid fa-triangle-exclamation"></i></div><div><b><?php echo count($lowStock); ?></b><span>مخزون منخفض</span></div></div>
    </div>

    <?php if (!empty($lowStock)): ?>
    <div class="alert alert-warning">
      <b><i class="fa-solid fa-triangle-exclamation"></i> تنبيه مخزون:</b>
      <?php foreach ($lowStock as $lp): ?>
        <?php echo clean($lp['name']); ?> (<?php echo $lp['quantity']; ?> متبقي)<?php echo $lp !== end($lowStock) ? '، ' : ''; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="grid grid-2" style="grid-template-columns:1.3fr 1fr;align-items:start;">
      <div class="panel">
        <h3>المبيعات اليومية (آخر 7 أيام)</h3>
        <canvas id="dailyChart" height="140"></canvas>
      </div>
      <div class="panel">
        <h3>مبيعات هذا الشهر</h3>
        <p class="price" style="font-size:1.8rem;"><?php echo formatPrice($monthlySales); ?></p>
        <h3 style="margin-top:20px;">الأكثر مبيعًا</h3>
        <?php foreach ($bestSellers as $b): ?>
          <div style="display:flex;justify-content:space-between;font-size:0.88rem;padding:6px 0;border-bottom:1px solid var(--border);">
            <span><?php echo clean($b['name']); ?></span><b><?php echo $b['total_sold']; ?></b>
          </div>
        <?php endforeach; ?>
        <?php if (empty($bestSellers)): ?><p style="color:var(--text-muted);">لا توجد مبيعات بعد.</p><?php endif; ?>
      </div>
    </div>

    <div class="panel">
      <h3>آخر الطلبات</h3>
      <div class="table-wrap">
        <table>
          <thead><tr><th>رقم الطلب</th><th>العميل</th><th>الإجمالي</th><th>الحالة</th><th>التاريخ</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($recentOrders as $o): ?>
            <tr>
              <td>#<?php echo $o['id']; ?></td>
              <td><?php echo clean($o['customer_name']); ?></td>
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

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const dailyLabels = <?php echo json_encode(array_map(fn($r) => date('m/d', strtotime($r['d'])), $dailySales)); ?>;
const dailyData = <?php echo json_encode(array_map(fn($r) => (float)$r['t'], $dailySales)); ?>;
new Chart(document.getElementById('dailyChart'), {
    type: 'line',
    data: { labels: dailyLabels, datasets: [{ label: 'المبيعات (ر.س)', data: dailyData, borderColor: '#008C83', backgroundColor: 'rgba(0,140,131,0.12)', fill: true, tension: 0.3 }] },
    options: { responsive: true, plugins: { legend: { display: false } } }
});
</script>

<?php require_once '../includes/footer.php'; ?>
