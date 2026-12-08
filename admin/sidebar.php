<?php $current = basename($_SERVER['PHP_SELF']); ?>
<aside class="dash-sidebar">
  <a href="dashboard.php" class="<?php echo $current === 'dashboard.php' ? 'active' : ''; ?>"><i class="fa-solid fa-gauge"></i> نظرة عامة</a>
  <a href="users.php" class="<?php echo $current === 'users.php' ? 'active' : ''; ?>"><i class="fa-solid fa-users"></i> المستخدمون</a>
  <a href="sellers.php" class="<?php echo $current === 'sellers.php' ? 'active' : ''; ?>"><i class="fa-solid fa-store"></i> الأسر المنتجة</a>
  <a href="products.php" class="<?php echo $current === 'products.php' ? 'active' : ''; ?>"><i class="fa-solid fa-box"></i> المنتجات</a>
  <a href="categories.php" class="<?php echo $current === 'categories.php' ? 'active' : ''; ?>"><i class="fa-solid fa-tags"></i> التصنيفات</a>
  <a href="orders.php" class="<?php echo $current === 'orders.php' ? 'active' : ''; ?>"><i class="fa-solid fa-bag-shopping"></i> الطلبات</a>
  <a href="reports.php" class="<?php echo $current === 'reports.php' ? 'active' : ''; ?>"><i class="fa-solid fa-chart-pie"></i> التقارير</a>
</aside>
