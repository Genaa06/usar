<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('admin', '../login.php');

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
    setFlash('success', 'تم حذف المنتج.');
    redirect('products.php');
}

$q = trim($_GET['q'] ?? '');
$where = "1=1";
$params = [];
if ($q !== '') { $where = "p.name LIKE ? OR s.store_name LIKE ?"; $params = ["%$q%", "%$q%"]; }

$stmt = $pdo->prepare("
    SELECT p.*, s.store_name, c.name AS category_name FROM products p
    JOIN stores s ON s.id = p.store_id
    JOIN categories c ON c.id = p.category_id
    WHERE $where ORDER BY p.created_at DESC
");
$stmt->execute($params);
$products = $stmt->fetchAll();

$flash = getFlash();
$basePath = '../';
$pageTitle = 'إدارة المنتجات';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <?php include 'sidebar.php'; ?>

  <main class="dash-main">
    <h1 class="dash-title">جميع المنتجات على المنصة</h1>
    <?php if ($flash): ?><div class="alert alert-<?php echo $flash['type']; ?>" data-autohide><?php echo clean($flash['message']); ?></div><?php endif; ?>

    <form method="get" style="margin-bottom:20px;max-width:320px;">
      <input type="text" name="q" placeholder="ابحث عن منتج أو متجر..." value="<?php echo clean($q); ?>">
    </form>

    <div class="table-wrap">
      <table>
        <thead><tr><th>المنتج</th><th>المتجر</th><th>التصنيف</th><th>السعر</th><th>الكمية</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($products as $p): $stock = stockStatus($p['quantity'], $p['min_stock']); ?>
          <tr>
            <td><?php echo clean($p['name']); ?></td>
            <td><?php echo clean($p['store_name']); ?></td>
            <td><?php echo clean($p['category_name']); ?></td>
            <td><?php echo formatPrice($p['price']); ?></td>
            <td><?php echo $p['quantity']; ?> <span class="<?php echo $stock['class']; ?>">(<?php echo $stock['label']; ?>)</span></td>
            <td><span class="badge <?php echo $p['status']==='available'?'badge-done':'badge-cancelled'; ?>"><?php echo $p['status']==='available'?'متوفر':'غير متوفر'; ?></span></td>
            <td style="display:flex;gap:6px;">
              <a href="../product.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline" target="_blank">عرض</a>
              <a href="products.php?delete=<?php echo $p['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل تريد حذف هذا المنتج؟');">حذف</a>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($products)): ?><tr><td colspan="7" style="text-align:center;color:var(--text-muted);">لا توجد منتجات</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<?php require_once '../includes/footer.php'; ?>
