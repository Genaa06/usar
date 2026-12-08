<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('admin', '../login.php');

$monthlySales = $pdo->query("
    SELECT DATE_FORMAT(sale_date, '%Y-%m') m, SUM(total) t FROM sales GROUP BY m ORDER BY m DESC LIMIT 6
")->fetchAll();
$monthlySales = array_reverse($monthlySales);

$categorySales = $pdo->query("
    SELECT c.name, COALESCE(SUM(sa.total),0) total FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    LEFT JOIN sales sa ON sa.product_id = p.id
    GROUP BY c.id ORDER BY total DESC
")->fetchAll();

$ordersByStatus = $pdo->query("SELECT status, COUNT(*) c FROM orders GROUP BY status")->fetchAll();

$basePath = '../';
$pageTitle = 'التقارير';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <?php include 'sidebar.php'; ?>

  <main class="dash-main">
    <h1 class="dash-title">تقارير المنصة</h1>

    <div class="grid grid-2" style="grid-template-columns:1.2fr 1fr;align-items:start;">
      <div class="panel">
        <h3>المبيعات الشهرية للمنصة</h3>
        <canvas id="monthlyChart" height="150"></canvas>
      </div>
      <div class="panel">
        <h3>الطلبات حسب الحالة</h3>
        <canvas id="statusChart" height="150"></canvas>
      </div>
    </div>

    <div class="panel">
      <h3>المبيعات حسب التصنيف</h3>
      <table>
        <thead><tr><th>التصنيف</th><th>إجمالي المبيعات</th></tr></thead>
        <tbody>
        <?php foreach ($categorySales as $c): ?>
          <tr><td><?php echo clean($c['name']); ?></td><td><?php echo formatPrice($c['total']); ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('monthlyChart'), {
  type: 'bar',
  data: {
    labels: <?php echo json_encode(array_map(fn($r) => $r['m'], $monthlySales)); ?>,
    datasets: [{ label: 'المبيعات', data: <?php echo json_encode(array_map(fn($r) => (float)$r['t'], $monthlySales)); ?>, backgroundColor: '#14746F' }]
  },
  options: { plugins: { legend: { display:false } } }
});
new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: {
    labels: <?php echo json_encode(array_map(fn($r) => $r['status'], $ordersByStatus)); ?>,
    datasets: [{ data: <?php echo json_encode(array_map(fn($r) => (int)$r['c'], $ordersByStatus)); ?>, backgroundColor: ['#14746F','#C9791E','#4C8B2B','#3355AA','#2E9E5B','#C0392B'] }]
  }
});
</script>

<?php require_once '../includes/footer.php'; ?>
