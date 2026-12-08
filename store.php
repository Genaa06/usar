<?php
require_once 'includes/auth.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT s.*, sl.family_name, sl.rating, sl.bio, u.phone, u.email
    FROM stores s
    JOIN sellers sl ON sl.id = s.seller_id
    JOIN users u ON u.id = sl.user_id
    WHERE s.id = ?
");
$stmt->execute([$id]);
$store = $stmt->fetch();

if (!$store) redirect('stores.php');

// إضافة / تحديث تقييم من عميل مسجّل دخوله
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_review'])) {
    if (!isLoggedIn() || currentUserRole() !== 'customer') {
        setFlash('warning', 'يجب تسجيل الدخول كعميل حتى تتمكن من إضافة تقييم.');
        redirect('store.php?id=' . $id);
    }

    $rating = max(1, min(5, (int)($_POST['rating'] ?? 0)));
    $comment = trim($_POST['comment'] ?? '');
    $customerId = getCustomerId($pdo);

    if ($comment === '') {
        setFlash('warning', 'الرجاء كتابة تعليق قبل إرسال التقييم.');
        redirect('store.php?id=' . $id);
    }

    // إذا كان العميل قيّم هذا المتجر سابقًا، نحدّث تقييمه بدلًا من إضافة تكرار
    $check = $pdo->prepare("SELECT id FROM reviews WHERE customer_id = ? AND store_id = ? AND product_id IS NULL");
    $check->execute([$customerId, $id]);
    $existing = $check->fetch();

    if ($existing) {
        $pdo->prepare("UPDATE reviews SET rating = ?, comment = ?, created_at = NOW() WHERE id = ?")
            ->execute([$rating, $comment, $existing['id']]);
    } else {
        $pdo->prepare("INSERT INTO reviews (customer_id, store_id, rating, comment) VALUES (?,?,?,?)")
            ->execute([$customerId, $id, $rating, $comment]);
    }

    // تحديث متوسط تقييم الأسرة المنتجة بناءً على كل التقييمات الحقيقية
    $avgStmt = $pdo->prepare("SELECT AVG(rating) a FROM reviews WHERE store_id = ?");
    $avgStmt->execute([$id]);
    $newAvg = round((float)$avgStmt->fetch()['a'], 1);
    $pdo->prepare("UPDATE sellers SET rating = ? WHERE id = ?")->execute([$newAvg, $store['seller_id']]);

    setFlash('success', 'تم نشر تقييمك بنجاح، شكرًا لك!');
    redirect('store.php?id=' . $id);
}

$q = trim($_GET['q'] ?? '');
$categoryId = (int)($_GET['category'] ?? 0);

$where = ["p.store_id = :store_id", "p.status = 'available'"];
$params = ['store_id' => $id];
if ($q !== '') { $where[] = "p.name LIKE :q"; $params['q'] = "%$q%"; }
if ($categoryId > 0) { $where[] = "p.category_id = :cat"; $params['cat'] = $categoryId; }

$sql = "SELECT p.*, c.name AS category_name FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE " . implode(' AND ', $where) . " ORDER BY p.created_at DESC";
$stmt2 = $pdo->prepare($sql);
$stmt2->execute($params);
$products = $stmt2->fetchAll();

$productCount = $pdo->prepare("SELECT COUNT(*) c FROM products WHERE store_id = ? AND status='available'");
$productCount->execute([$id]);
$productCount = $productCount->fetch()['c'];

$categories = $pdo->query("SELECT * FROM categories WHERE status='active' ORDER BY name")->fetchAll();

// التقييمات والتعليقات الخاصة بالمتجر
$reviewsStmt = $pdo->prepare("
    SELECT r.*, u.name AS customer_name
    FROM reviews r
    JOIN customers c ON c.id = r.customer_id
    JOIN users u ON u.id = c.user_id
    WHERE r.store_id = ? AND r.product_id IS NULL
    ORDER BY r.created_at DESC
");
$reviewsStmt->execute([$id]);
$reviews = $reviewsStmt->fetchAll();

$myReview = null;
if (isLoggedIn() && currentUserRole() === 'customer') {
    $myCustomerId = getCustomerId($pdo);
    $myReviewStmt = $pdo->prepare("SELECT * FROM reviews WHERE customer_id = ? AND store_id = ? AND product_id IS NULL");
    $myReviewStmt->execute([$myCustomerId, $id]);
    $myReview = $myReviewStmt->fetch();
}

$flash = getFlash();

$pageTitle = $store['store_name'];
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="hero" style="padding:40px 20px;">
  <div class="hero-inner container-app" style="align-items:center;">
    <div class="logo" style="width:90px;height:90px;border-radius:50%;background:var(--accent);color:#fff;display:flex;align-items:center;justify-content:center;font-size:2rem;">
      <i class="fa-solid fa-house-chimney"></i>
    </div>
    <div class="hero-text" style="flex:2;">
      <h1 style="font-size:1.8rem;"><?php echo clean($store['store_name']); ?></h1>
      <p><?php echo clean($store['description'] ?: $store['bio']); ?></p>
      <div style="display:flex;gap:20px;flex-wrap:wrap;color:var(--text-muted);font-size:0.9rem;">
        <span><i class="fa-solid fa-star" style="color:#E3A50D;"></i> <?php echo number_format($store['rating'],1); ?> (<?php echo count($reviews); ?> تقييم)</span>
        <span><i class="fa-solid fa-box"></i> <?php echo $productCount; ?> منتج</span>
        <?php if ($store['phone']): ?><span><i class="fa-solid fa-phone"></i> <?php echo clean($store['phone']); ?></span><?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="container-app section">
  <form method="get" style="display:flex;gap:14px;flex-wrap:wrap;margin-bottom:26px;">
    <input type="hidden" name="id" value="<?php echo $id; ?>">
    <input type="text" name="q" placeholder="ابحث داخل هذا المتجر..." value="<?php echo clean($q); ?>" style="flex:2;min-width:200px;">
    <select name="category" style="flex:1;min-width:150px;">
      <option value="0">كل التصنيفات</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?php echo $cat['id']; ?>" <?php echo $categoryId == $cat['id'] ? 'selected' : ''; ?>><?php echo clean($cat['name']); ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">بحث</button>
  </form>

  <div class="grid grid-4">
    <?php foreach ($products as $p): $stock = stockStatus($p['quantity'], $p['min_stock']); ?>
      <a href="product.php?id=<?php echo $p['id']; ?>" class="card product-card">
        <div class="thumb">
          <?php if ($p['image']): ?><img src="assets/uploads/products/<?php echo clean($p['image']); ?>"><?php else: ?><i class="fa-solid fa-box-open"></i><?php endif; ?>
        </div>
        <div class="body">
          <span class="cat-tag"><?php echo clean($p['category_name']); ?></span>
          <h3><?php echo clean($p['name']); ?></h3>
          <div class="price-row">
            <span class="price"><?php echo formatPrice($p['price']); ?></span>
            <span class="<?php echo $stock['class']; ?>"><?php echo $stock['label']; ?></span>
          </div>
        </div>
      </a>
    <?php endforeach; ?>
    <?php if (empty($products)): ?>
      <div class="empty-state" style="grid-column:1/-1;"><i class="fa-solid fa-box-open"></i>لا توجد منتجات مطابقة</div>
    <?php endif; ?>
  </div>

  <?php if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?>" data-autohide style="margin-top:26px;"><?php echo clean($flash['message']); ?></div>
  <?php endif; ?>

  <div class="section-head" style="margin-top:50px;">
    <div>
      <h2><i class="fa-solid fa-comments"></i> التقييمات والتعليقات</h2>
      <p><?php echo count($reviews); ?> تقييم على هذا المتجر</p>
    </div>
  </div>

  <div class="grid grid-2" style="grid-template-columns:1fr 1.4fr;align-items:start;">
    <div class="panel">
      <?php if (isLoggedIn() && currentUserRole() === 'customer'): ?>
        <h3><?php echo $myReview ? 'تعديل تقييمك' : 'أضف تقييمك'; ?></h3>
        <form method="post">
          <div class="form-group">
            <label>تقييمك</label>
            <select name="rating">
              <?php for ($s = 5; $s >= 1; $s--): ?>
                <option value="<?php echo $s; ?>" <?php echo ($myReview && $myReview['rating'] == $s) ? 'selected' : ''; ?>>
                  <?php echo str_repeat('★', $s) . str_repeat('☆', 5 - $s); ?> (<?php echo $s; ?>/٥)
                </option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="form-group">
            <label>تعليقك</label>
            <textarea name="comment" rows="4" placeholder="شاركنا رأيك في هذا المتجر ومنتجاته..." required><?php echo $myReview ? clean($myReview['comment']) : ''; ?></textarea>
          </div>
          <button type="submit" name="add_review" class="btn btn-primary btn-block">
            <?php echo $myReview ? 'تحديث التقييم' : 'نشر التقييم'; ?>
          </button>
        </form>
      <?php elseif (isLoggedIn()): ?>
        <div class="empty-state" style="padding:20px;">
          <i class="fa-solid fa-user-slash"></i>
          التقييمات متاحة لحسابات العملاء فقط.
        </div>
      <?php else: ?>
        <div class="empty-state" style="padding:20px;">
          <i class="fa-solid fa-lock"></i>
          <a href="login.php" style="color:var(--primary);font-weight:700;">سجّل الدخول</a> كعميل لإضافة تقييمك على هذا المتجر.
        </div>
      <?php endif; ?>
    </div>

    <div>
      <?php foreach ($reviews as $r): ?>
        <div class="panel">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
            <b><i class="fa-solid fa-circle-user" style="color:var(--primary);"></i> <?php echo clean($r['customer_name']); ?></b>
            <span style="color:var(--text-muted);font-size:0.78rem;"><?php echo formatDate($r['created_at']); ?></span>
          </div>
          <div style="margin-bottom:8px;"><?php echo renderStars($r['rating']); ?></div>
          <p style="color:var(--text-muted);margin:0;"><?php echo nl2br(clean($r['comment'])); ?></p>
        </div>
      <?php endforeach; ?>
      <?php if (empty($reviews)): ?>
        <div class="empty-state"><i class="fa-solid fa-comment-slash"></i>لا توجد تقييمات بعد، كن أول من يقيّم هذا المتجر!</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
