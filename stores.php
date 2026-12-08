<?php
require_once 'includes/auth.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

$q = trim($_GET['q'] ?? '');
$where = ["s.status = 'active'"];
$params = [];
if ($q !== '') {
    $where[] = "(s.store_name LIKE :q OR sl.family_name LIKE :q)";
    $params['q'] = "%$q%";
}

$sql = "SELECT s.*, sl.family_name, sl.rating,
        (SELECT COUNT(*) FROM products p WHERE p.store_id = s.id) AS product_count
        FROM stores s
        JOIN sellers sl ON sl.id = s.seller_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY sl.rating DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$stores = $stmt->fetchAll();

$pageTitle = 'الأسر المنتجة';
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="container-app section">
  <div class="section-head">
    <div><h2>الأسر المنتجة</h2><p><?php echo count($stores); ?> أسرة منتجة مسجلة على المنصة</p></div>
  </div>

  <form method="get" style="margin-bottom:26px;max-width:400px;">
    <input type="text" name="q" placeholder="ابحث عن اسم أسرة أو متجر..." value="<?php echo clean($q); ?>">
  </form>

  <div class="grid grid-4">
    <?php foreach ($stores as $store): ?>
      <a href="store.php?id=<?php echo $store['id']; ?>" class="card store-card">
        <div class="logo"><i class="fa-solid fa-house-chimney"></i></div>
        <h3><?php echo clean($store['store_name']); ?></h3>
        <p><?php echo clean(mb_substr($store['description'] ?? '', 0, 70)); ?></p>
        <div class="rating"><i class="fa-solid fa-star"></i> <?php echo number_format($store['rating'], 1); ?></div>
        <div style="color:var(--text-muted);font-size:0.8rem;margin-top:6px;"><?php echo $store['product_count']; ?> منتج</div>
      </a>
    <?php endforeach; ?>
    <?php if (empty($stores)): ?>
      <div class="empty-state" style="grid-column:1/-1;"><i class="fa-solid fa-store-slash"></i>لا توجد أسر مطابقة</div>
    <?php endif; ?>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
