<?php
require_once 'includes/auth.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT p.*, s.store_name, s.id AS store_id, c.name AS category_name, sl.rating
    FROM products p
    JOIN stores s ON s.id = p.store_id
    JOIN sellers sl ON sl.id = s.seller_id
    JOIN categories c ON c.id = p.category_id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    redirect('products.php');
}

// إضافة للسلة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $qty = max(1, (int)$_POST['quantity']);
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

    if ($qty > $product['quantity']) {
        setFlash('warning', 'الكمية المطلوبة أكبر من المتوفر في المخزون.');
    } else {
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]['quantity'] += $qty;
        } else {
            $_SESSION['cart'][$id] = ['quantity' => $qty];
        }
        setFlash('success', 'تمت إضافة المنتج إلى السلة.');
    }
    redirect('product.php?id=' . $id);
}

// منتجات مشابهة من نفس المتجر
$stmt2 = $pdo->prepare("SELECT * FROM products WHERE store_id = ? AND id != ? AND status='available' LIMIT 4");
$stmt2->execute([$product['store_id'], $id]);
$related = $stmt2->fetchAll();

$stock = stockStatus($product['quantity'], $product['min_stock']);
$flash = getFlash();

$pageTitle = $product['name'];
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="container-app section">
  <?php if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type'] === 'success' ? 'success' : 'warning'; ?>" data-autohide><?php echo clean($flash['message']); ?></div>
  <?php endif; ?>

  <div class="grid grid-2" style="grid-template-columns:1fr 1.2fr;align-items:start;">
    <div class="card">
      <div class="thumb" style="height:340px;">
        <?php if ($product['image']): ?>
          <img src="assets/uploads/products/<?php echo clean($product['image']); ?>" alt="<?php echo clean($product['name']); ?>">
        <?php else: ?>
          <i class="fa-solid fa-box-open" style="font-size:4rem;"></i>
        <?php endif; ?>
      </div>
    </div>

    <div>
      <span class="cat-tag"><?php echo clean($product['category_name']); ?></span>
      <h1 style="margin:12px 0 6px;font-size:1.7rem;"><?php echo clean($product['name']); ?></h1>
      <a href="store.php?id=<?php echo $product['store_id']; ?>" style="color:var(--primary);font-weight:700;">
        <i class="fa-solid fa-store"></i> <?php echo clean($product['store_name']); ?>
      </a>
      <div class="rating" style="margin:10px 0;"><i class="fa-solid fa-star"></i> <?php echo number_format($product['rating'], 1); ?></div>
      <p style="color:var(--text-muted);"><?php echo nl2br(clean($product['description'])); ?></p>

      <div style="display:flex;align-items:center;gap:18px;margin:20px 0;">
        <span class="price" style="font-size:1.6rem;"><?php echo formatPrice($product['price']); ?></span>
        <span class="<?php echo $stock['class']; ?>"><?php echo $stock['label']; ?> (<?php echo $product['quantity']; ?> متوفر)</span>
      </div>

      <?php if ($product['quantity'] > 0): ?>
        <form method="post" style="display:flex;align-items:center;gap:16px;">
          <input type="number" name="quantity" value="1" min="1" max="<?php echo $product['quantity']; ?>" style="width:90px;">
          <button type="submit" name="add_to_cart" class="btn btn-primary"><i class="fa-solid fa-cart-plus"></i> إضافة إلى السلة</button>
        </form>
      <?php else: ?>
        <div class="alert alert-danger">هذا المنتج غير متوفر حاليًا.</div>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!empty($related)): ?>
  <div class="section-head" style="margin-top:50px;">
    <div><h2>منتجات أخرى من نفس المتجر</h2></div>
  </div>
  <div class="grid grid-4">
    <?php foreach ($related as $r): $rs = stockStatus($r['quantity'], $r['min_stock']); ?>
      <a href="product.php?id=<?php echo $r['id']; ?>" class="card product-card">
        <div class="thumb">
          <?php if ($r['image']): ?><img src="assets/uploads/products/<?php echo clean($r['image']); ?>"><?php else: ?><i class="fa-solid fa-box-open"></i><?php endif; ?>
        </div>
        <div class="body">
          <h3><?php echo clean($r['name']); ?></h3>
          <div class="price-row">
            <span class="price"><?php echo formatPrice($r['price']); ?></span>
            <span class="<?php echo $rs['class']; ?>"><?php echo $rs['label']; ?></span>
          </div>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
