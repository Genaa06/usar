<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('seller', '../login.php');

$sellerId = getSellerId($pdo);
$storeId = getStoreIdBySeller($pdo, $sellerId);

// حذف منتج
if (isset($_GET['delete'])) {
    $pid = (int)$_GET['delete'];
    $check = $pdo->prepare("SELECT id FROM products WHERE id = ? AND store_id = ?");
    $check->execute([$pid, $storeId]);
    if ($check->fetch()) {
        $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$pid]);
        setFlash('success', 'تم حذف المنتج بنجاح.');
    }
    redirect('products.php');
}

$products = $pdo->prepare("
    SELECT p.*, c.name AS category_name FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE p.store_id = ? ORDER BY p.created_at DESC
");
$products->execute([$storeId]);
$products = $products->fetchAll();

$flash = getFlash();
$basePath = '../';
$pageTitle = 'إدارة المنتجات';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <?php include 'sidebar.php'; ?>

  <main class="dash-main">
    <div class="section-head">
      <h1 class="dash-title" style="margin:0;">المنتجات</h1>
      <a href="add_product.php" class="btn btn-outline"><i class="fa-solid fa-plus"></i> إضافة منتج</a>
    </div>

    <?php if ($flash): ?><div class="alert alert-<?php echo $flash['type']; ?>" data-autohide><?php echo clean($flash['message']); ?></div><?php endif; ?>

    <div class="table-wrap">
      <table>
        <thead><tr><th>المنتج</th><th>التصنيف</th><th>السعر</th><th>الكمية</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($products as $p): $stock = stockStatus($p['quantity'], $p['min_stock']); ?>
          <tr>
            <td style="display:flex;align-items:center;gap:10px;">
              <?php if ($p['image']): ?><img src="../assets/uploads/products/<?php echo clean($p['image']); ?>" style="width:42px;height:42px;border-radius:8px;object-fit:cover;"><?php endif; ?>
              <?php echo clean($p['name']); ?>
            </td>
            <td><?php echo clean($p['category_name']); ?></td>
            <td><?php echo formatPrice($p['price']); ?></td>
            <td><?php echo $p['quantity']; ?> <span class="<?php echo $stock['class']; ?>">(<?php echo $stock['label']; ?>)</span></td>
            <td><span class="badge <?php echo $p['status'] === 'available' ? 'badge-done' : 'badge-cancelled'; ?>"><?php echo $p['status'] === 'available' ? 'متوفر' : 'غير متوفر'; ?></span></td>
            <td style="display:flex;gap:6px;">
              <a href="edit_product.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline"><i class="fa-solid fa-pen"></i></a>
              <a href="products.php?delete=<?php echo $p['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل تريد حذف هذا المنتج؟');"><i class="fa-solid fa-trash"></i></a>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($products)): ?><tr><td colspan="6" style="text-align:center;color:var(--text-muted);">لا توجد منتجات بعد</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<?php require_once '../includes/footer.php'; ?>
