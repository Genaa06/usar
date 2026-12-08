<?php
require_once 'includes/auth.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

// تحديث الكمية
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_qty'])) {
    $pid = (int)$_POST['product_id'];
    $qty = max(1, (int)$_POST['quantity']);
    if (isset($_SESSION['cart'][$pid])) {
        $_SESSION['cart'][$pid]['quantity'] = $qty;
    }
    redirect('cart.php');
}

// حذف منتج
if (isset($_GET['remove'])) {
    $pid = (int)$_GET['remove'];
    unset($_SESSION['cart'][$pid]);
    redirect('cart.php');
}

$items = [];
$total = 0;
if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT p.*, s.store_name FROM products p JOIN stores s ON s.id = p.store_id WHERE p.id IN ($in)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();

    foreach ($products as $prod) {
        $qty = $_SESSION['cart'][$prod['id']]['quantity'];
        $qty = min($qty, $prod['quantity'] > 0 ? $prod['quantity'] : $qty); // لا تتجاوز المخزون المتاح
        $subtotal = $prod['price'] * $qty;
        $total += $subtotal;
        $items[] = ['product' => $prod, 'quantity' => $qty, 'subtotal' => $subtotal];
    }
}

$pageTitle = 'سلة المشتريات';
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="container-app section">
  <div class="section-head"><div><h2><i class="fa-solid fa-cart-shopping"></i> سلة المشتريات</h2></div></div>

  <?php if (empty($items)): ?>
    <div class="empty-state"><i class="fa-solid fa-cart-shopping"></i>سلتك فارغة حاليًا. <a href="products.php" style="color:var(--primary);font-weight:700;">تصفح المنتجات</a></div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>المنتج</th><th>المتجر</th><th>السعر</th><th>الكمية</th><th>الإجمالي</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($items as $item): $p = $item['product']; ?>
          <tr>
            <td style="display:flex;align-items:center;gap:10px;">
              <?php if ($p['image']): ?><img src="assets/uploads/products/<?php echo clean($p['image']); ?>" style="width:46px;height:46px;border-radius:8px;object-fit:cover;"><?php endif; ?>
              <?php echo clean($p['name']); ?>
            </td>
            <td><?php echo clean($p['store_name']); ?></td>
            <td><?php echo formatPrice($p['price']); ?></td>
            <td>
              <form method="post" class="qty-control">
                <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                <button type="button" class="qty-minus">-</button>
                <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $p['quantity']; ?>" style="width:55px;text-align:center;">
                <button type="button" class="qty-plus">+</button>
                <button type="submit" name="update_qty" class="btn btn-sm btn-outline">تحديث</button>
              </form>
            </td>
            <td><?php echo formatPrice($item['subtotal']); ?></td>
            <td><a href="cart.php?remove=<?php echo $p['id']; ?>" class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div style="display:flex;justify-content:flex-end;margin-top:24px;">
      <div class="panel" style="min-width:280px;">
        <div style="display:flex;justify-content:space-between;font-size:1.2rem;font-weight:800;margin-bottom:16px;">
          <span>الإجمالي</span><span class="price"><?php echo formatPrice($total); ?></span>
        </div>
        <a href="checkout.php" class="btn btn-primary btn-block">إتمام الطلب <i class="fa-solid fa-arrow-left"></i></a>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
