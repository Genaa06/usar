<?php $current = basename($_SERVER['PHP_SELF']); ?>
<aside class="dash-sidebar">
  <a href="dashboard.php" class="<?php echo $current === 'dashboard.php' ? 'active' : ''; ?>"><i class="fa-solid fa-gauge"></i> نظرة عامة</a>
  <a href="products.php" class="<?php echo in_array($current, ['products.php','add_product.php','edit_product.php']) ? 'active' : ''; ?>"><i class="fa-solid fa-box"></i> المنتجات</a>
  <a href="inventory.php" class="<?php echo $current === 'inventory.php' ? 'active' : ''; ?>"><i class="fa-solid fa-warehouse"></i> المخزون</a>
  <a href="orders.php" class="<?php echo $current === 'orders.php' ? 'active' : ''; ?>"><i class="fa-solid fa-bag-shopping"></i> الطلبات</a>
  <a href="sales.php" class="<?php echo $current === 'sales.php' ? 'active' : ''; ?>"><i class="fa-solid fa-chart-line"></i> المبيعات</a>
  <a href="invoices.php" class="<?php echo $current === 'invoices.php' ? 'active' : ''; ?>"><i class="fa-solid fa-file-invoice"></i> الفواتير</a>
  <a href="reports.php" class="<?php echo $current === 'reports.php' ? 'active' : ''; ?>"><i class="fa-solid fa-chart-pie"></i> التقارير والذكاء الاصطناعي</a>
  <a href="settings.php" class="<?php echo $current === 'settings.php' ? 'active' : ''; ?>"><i class="fa-solid fa-gear"></i> الإعدادات</a>
</aside>
