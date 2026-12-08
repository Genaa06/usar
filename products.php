<?php
require_once 'includes/auth.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

$q = trim($_GET['q'] ?? '');
$categoryId = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$minPrice = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (float)$_GET['min_price'] : null;
$maxPrice = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : null;
$sort = $_GET['sort'] ?? 'newest';

$where = ["p.status = 'available'"];
$params = [];

if ($q !== '') {
    $where[] = "(p.name LIKE :q OR p.description LIKE :q OR s.store_name LIKE :q)";
    $params['q'] = "%$q%";
}
if ($categoryId > 0) {
    $where[] = "p.category_id = :cat";
    $params['cat'] = $categoryId;
}
if ($minPrice !== null) {
    $where[] = "p.price >= :minp";
    $params['minp'] = $minPrice;
}
if ($maxPrice !== null) {
    $where[] = "p.price <= :maxp";
    $params['maxp'] = $maxPrice;
}

$orderBy = "p.created_at DESC";
if ($sort === 'price_asc') $orderBy = "p.price ASC";
if ($sort === 'price_desc') $orderBy = "p.price DESC";
if ($sort === 'name') $orderBy = "p.name ASC";

$sql = "SELECT p.*, s.store_name, c.name AS category_name
        FROM products p
        JOIN stores s ON s.id = p.store_id
        JOIN categories c ON c.id = p.category_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY $orderBy";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories WHERE status='active' ORDER BY name")->fetchAll();

$pageTitle = 'المنتجات';
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="container-app section">
  <div class="section-head">
    <div><h2>تصفح المنتجات</h2><p><?php echo count($products); ?> منتج متاح</p></div>
  </div>

  <form method="get" class="panel" style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-end;margin-bottom:26px;">
    <div class="form-group" style="flex:2;min-width:180px;margin-bottom:0;">
      <label>بحث</label>
      <input type="text" name="q" value="<?php echo clean($q); ?>" placeholder="اسم منتج أو متجر...">
    </div>
    <div class="form-group" style="flex:1;min-width:150px;margin-bottom:0;">
      <label>التصنيف</label>
      <select name="category">
        <option value="0">كل التصنيفات</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?php echo $cat['id']; ?>" <?php echo $categoryId == $cat['id'] ? 'selected' : ''; ?>><?php echo clean($cat['name']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="flex:0.7;min-width:110px;margin-bottom:0;">
      <label>أقل سعر</label>
      <input type="number" name="min_price" value="<?php echo $minPrice ?? ''; ?>" min="0">
    </div>
    <div class="form-group" style="flex:0.7;min-width:110px;margin-bottom:0;">
      <label>أعلى سعر</label>
      <input type="number" name="max_price" value="<?php echo $maxPrice ?? ''; ?>" min="0">
    </div>
    <div class="form-group" style="flex:1;min-width:140px;margin-bottom:0;">
      <label>الترتيب</label>
      <select name="sort">
        <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>الأحدث</option>
        <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>السعر: من الأقل</option>
        <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>السعر: من الأعلى</option>
        <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>الاسم</option>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">تصفية</button>
  </form>

  <div class="grid grid-4">
    <?php foreach ($products as $p): $stock = stockStatus($p['quantity'], $p['min_stock']); ?>
      <a href="product.php?id=<?php echo $p['id']; ?>" class="card product-card">
        <div class="thumb">
          <?php if ($p['image']): ?>
            <img src="assets/uploads/products/<?php echo clean($p['image']); ?>" alt="">
          <?php else: ?>
            <i class="fa-solid fa-box-open"></i>
          <?php endif; ?>
        </div>
        <div class="body">
          <span class="cat-tag"><?php echo clean($p['category_name']); ?></span>
          <h3><?php echo clean($p['name']); ?></h3>
          <div class="store-name"><i class="fa-solid fa-store"></i> <?php echo clean($p['store_name']); ?></div>
          <div class="price-row">
            <span class="price"><?php echo formatPrice($p['price']); ?></span>
            <span class="<?php echo $stock['class']; ?>"><?php echo $stock['label']; ?></span>
          </div>
        </div>
      </a>
    <?php endforeach; ?>
    <?php if (empty($products)): ?>
      <div class="empty-state" style="grid-column:1/-1;"><i class="fa-solid fa-magnifying-glass"></i>لا توجد نتائج مطابقة لبحثك</div>
    <?php endif; ?>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
