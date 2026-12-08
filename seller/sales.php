<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('seller', '../login.php');

$sellerId = getSellerId($pdo);
$storeId = getStoreIdBySeller($pdo, $sellerId);

$totalSales = $pdo->prepare("SELECT COALESCE(SUM(total),0) s, COUNT(DISTINCT order_id) o FROM sales WHERE store_id = ?");
$totalSales->execute([$storeId]);
$totalSalesRow = $totalSales->fetch();

$avgOrderValue = $totalSalesRow['o'] > 0 ? $totalSalesRow['s'] / $totalSalesRow['o'] : 0;

$topProducts = $pdo->prepare("
    SELECT p.name, SUM(sa.quantity) qty, SUM(sa.total) total FROM sales sa
    JOIN products p ON p.id = sa.product_id
    WHERE sa.store_id = ? GROUP BY p.id ORDER BY qty DESC LIMIT 5
");
$topProducts->execute([$storeId]);
$topProducts = $topProducts->fetchAll();

$leastProducts = $pdo->prepare("
    SELECT p.name, COALESCE(SUM(sa.quantity),0) qty FROM products p
    LEFT JOIN sales sa ON sa.product_id = p.id
    WHERE p.store_id = ? GROUP BY p.id ORDER BY qty ASC LIMIT 5
");
$leastProducts->execute([$storeId]);
$leastProducts = $leastProducts->fetchAll();

$dailySales = $pdo->prepare("
    SELECT sale_date d, SUM(total) t FROM sales WHERE store_id = ? AND sale_date >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
    GROUP BY sale_date ORDER BY d
");
$dailySales->execute([$storeId]);
$dailySales = $dailySales->fetchAll();

$monthlySales = $pdo->prepare("
    SELECT DATE_FORMAT(sale_date, '%Y-%m') m, SUM(total) t FROM sales WHERE store_id = ?
    GROUP BY m ORDER BY m DESC LIMIT 6
");
$monthlySales->execute([$storeId]);
$monthlySales = array_reverse($monthlySales->fetchAll());

$basePath = '../';
$pageTitle = 'المبيعات';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <?php include 'sidebar.php'; ?>

  <main class="dash-main">
    <h1 class="dash-title">المبيعات والتقارير</h1>

    <div class="grid grid-3" style="margin-bottom:26px;">
      <div class="stat-card"><div class="icon"><i class="fa-solid fa-sack-dollar"></i></div><div><b><?php echo formatPrice($totalSalesRow['s']); ?></b><span>إجمالي المبيعات</span></div></div>
      <div class="stat-card"><div class="icon"><i class="fa-solid fa-bag-shopping"></i></div><div><b><?php echo $totalSalesRow['o']; ?></b><span>عدد الطلبات المكتملة</span></div></div>
      <div class="stat-card"><div class="icon"><i class="fa-solid fa-calculator"></i></div><div><b><?php echo formatPrice($avgOrderValue); ?></b><span>متوسط قيمة الطلب</span></div></div>
    </div>

    <div class="grid grid-2" style="grid-template-columns:1.2fr 1fr;align-items:start;">
      <div class="panel">
        <h3>المبيعات اليومية (آخر 14 يوم)</h3>
        <canvas id="dailyChart" height="150"></canvas>
      </div>
      <div class="panel">
        <h3>المبيعات الشهرية</h3>
        <canvas id="monthlyChart" height="150"></canvas>
      </div>
    </div>

    <div class="grid grid-2">
      <div class="panel">
        <h3>الأكثر مبيعًا</h3>
        <table>
          <thead><tr><th>المنتج</th><th>الكمية</th><th>الإجمالي</th></tr></thead>
          <tbody>
          <?php foreach ($topProducts as $p): ?>
            <tr><td><?php echo clean($p['name']); ?></td><td><?php echo $p['qty']; ?></td><td><?php echo formatPrice($p['total']); ?></td></tr>
          <?php endforeach; ?>
          <?php if (empty($topProducts)): ?><tr><td colspan="3" style="text-align:center;color:var(--text-muted);">لا توجد بيانات</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
      <div class="panel">
        <h3>الأقل مبيعًا</h3>
        <table>
          <thead><tr><th>المنتج</th><th>الكمية المباعة</th></tr></thead>
          <tbody>
          <?php foreach ($leastProducts as $p): ?>
            <tr><td><?php echo clean($p['name']); ?></td><td><?php echo $p['qty']; ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('dailyChart'), {
  type: 'line',
  data: {
    labels: <?php echo json_encode(array_map(fn($r) => date('m/d', strtotime($r['d'])), $dailySales)); ?>,
    datasets: [{ label: 'المبيعات', data: <?php echo json_encode(array_map(fn($r) => (float)$r['t'], $dailySales)); ?>, borderColor: '#008C83', backgroundColor: 'rgba(0,140,131,.12)', fill: true, tension: 0.3 }]
  },
  options: { plugins: { legend: { display:false } } }
});
new Chart(document.getElementById('monthlyChart'), {
  type: 'bar',
  data: {
    labels: <?php echo json_encode(array_map(fn($r) => $r['m'], $monthlySales)); ?>,
    datasets: [{ label: 'المبيعات الشهرية', data: <?php echo json_encode(array_map(fn($r) => (float)$r['t'], $monthlySales)); ?>, backgroundColor: '#58C7B8' }]
  },
  options: { plugins: { legend: { display:false } } }
});
</script>

<?php require_once '../includes/footer.php'; ?>
