<?php if (!isset($basePath)) { $basePath = ''; } ?>
<header class="site-navbar">
  <div class="nav-inner">
    <a href="<<!?php echo $basePath; ?><index.php" class="brand">
      <span class="brand-icon"><i class="fa-solid fa-store"></i></span>
    أُسَر
    </a>

    <div class="nav-links">
      <a href="<?php echo $basePath; ?>index.php">الرئيسية</a>
      <a href="<?php echo $basePath; ?>stores.php">الأسر المنتجة</a>
      <a href="<?php echo $basePath; ?>products.php">المنتجات</a>
      <a href="<?php echo $basePath; ?>index.php#assistant">المساعد الذكي</a>
    </div>

    <form class="nav-search" action="<?php echo $basePath; ?>products.php" method="get">
      <input type="text" name="q" placeholder="ابحث عن منتج أو أسرة..." value="<?php echo isset($_GET['q']) ? clean($_GET['q']) : ''; ?>">
      <i class="fa-solid fa-magnifying-glass"></i>
    </form>

    <div class="nav-actions">
      <a href="<?php echo $basePath; ?>cart.php" class="icon-btn" title="السلة">
        <i class="fa-solid fa-cart-shopping"></i>
        <?php if (function_exists('cartCount') && cartCount() > 0): ?>
          <span class="cart-badge"><?php echo cartCount(); ?></span>
        <?php endif; ?>
      </a>

      <?php if (isLoggedIn()): ?>
        <?php if (currentUserRole() === 'admin'): ?>
          <a href="<?php echo $basePath; ?>admin/dashboard.php" class="btn btn-outline btn-sm">لوحة الإدارة</a>
        <?php elseif (currentUserRole() === 'seller'): ?>
          <a href="<?php echo $basePath; ?>seller/dashboard.php" class="btn btn-outline btn-sm">لوحة المتجر</a>
        <?php else: ?>
          <a href="<?php echo $basePath; ?>customer/dashboard.php" class="btn btn-outline btn-sm">حسابي</a>
        <?php endif; ?>
        <a href="<?php echo $basePath; ?>logout.php" class="icon-btn" title="تسجيل الخروج"><i class="fa-solid fa-right-from-bracket"></i></a>
      <?php else: ?>
        <a href="<?php echo $basePath; ?>login.php" class="btn btn-outline btn-sm">تسجيل الدخول</a>
        <a href="<?php echo $basePath; ?>register.php" class="btn btn-primary btn-sm">إنشاء حساب</a>
      <?php endif; ?>
    </div>
  </div>
</header>
