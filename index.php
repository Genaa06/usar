<?php
require_once 'includes/auth.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

// إحصائيات عامة للـ Hero
$totalStores = $pdo->query("SELECT COUNT(*) c FROM stores WHERE status='active'")->fetch()['c'];
$totalProducts = $pdo->query("SELECT COUNT(*) c FROM products WHERE status='available'")->fetch()['c'];
$totalOrders = $pdo->query("SELECT COUNT(*) c FROM orders")->fetch()['c'];

// التصنيفات النشطة
$categories = $pdo->query("SELECT * FROM categories WHERE status='active' ORDER BY id")->fetchAll();

// أبرز الأسر المنتجة (أعلى تقييمًا)
$topStores = $pdo->query("
    SELECT s.*, sl.family_name, sl.rating,
        (SELECT COUNT(*) FROM products p WHERE p.store_id = s.id) AS product_count
    FROM stores s
    JOIN sellers sl ON sl.id = s.seller_id
    WHERE s.status = 'active'
    ORDER BY sl.rating DESC
    LIMIT 4
")->fetchAll();

// المنتجات المميزة (أحدث المنتجات المتوفرة)
$featuredProducts = $pdo->query("
    SELECT p.*, s.store_name, c.name AS category_name
    FROM products p
    JOIN stores s ON s.id = p.store_id
    JOIN categories c ON c.id = p.category_id
    WHERE p.status = 'available'
    ORDER BY p.created_at DESC
    LIMIT 8
")->fetchAll();

// المنتجات الأكثر مبيعًا (بناءً على جدول sales)
$bestSellers = $pdo->query("
    SELECT p.*, s.store_name, SUM(sa.quantity) AS total_sold
    FROM sales sa
    JOIN products p ON p.id = sa.product_id
    JOIN stores s ON s.id = p.store_id
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 4
")->fetchAll();

$pageTitle = 'الرئيسية';
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<!-- Hero Section -->
<section class="hero">
  <div class="hero-inner">
    <div class="hero-text">
      <h1>منتجات صُنعت بحب... مباشرة من بيوت الأسر المنتجة إليك</h1>
      <p>منصة تجمع الأسر المنتجة في مكان واحد، كل أسرة لها متجرها الخاص، وأنت تتسوق منتجات أصيلة وتدعم اقتصادًا منزليًا حقيقيًا.</p>
      <div style="display:flex;gap:14px;flex-wrap:wrap;">
        <a href="stores.php" class="btn btn-primary">تصفح الأسر المنتجة</a>
        <a href="register.php" class="btn btn-accent">افتح متجرك الآن</a>
      </div>
      <div class="hero-stats">
        <div class="hero-stat"><b><?php echo $totalStores; ?></b><span>أسرة منتجة</span></div>
        <div class="hero-stat"><b><?php echo $totalProducts; ?></b><span>منتج متوفر</span></div>
        <div class="hero-stat"><b><?php echo $totalOrders; ?></b><span>طلب تم تنفيذه</span></div>
      </div>
    </div>
    <div class="hero-visual">
      <div class="hero-card-stack">
        <div class="floating-card c1"><i class="fa-solid fa-bread-slice"></i> مخبوزات طازجة</div>
        <div class="floating-card c2"><i class="fa-solid fa-gift"></i> هدايا يدوية</div>
        <div class="floating-card c3"><i class="fa-solid fa-truck"></i> توصيل سريع</div>
      </div>
    </div>
  </div>
</section>

<!-- التصنيفات -->
<section class="section container-app">
  <div class="section-head">
    <div><h2>تصفح حسب التصنيف</h2><p>اختر ما يناسبك من فئات متنوعة</p></div>
  </div>
  <div class="grid grid-4" style="grid-template-columns:repeat(6,1fr);">
    <?php foreach ($categories as $cat): ?>
      <a href="products.php?category=<?php echo $cat['id']; ?>" class="card category-pill">
        <i class="fa-solid <?php echo clean($cat['icon']); ?>"></i>
        <?php echo clean($cat['name']); ?>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- أبرز الأسر المنتجة -->
<section class="section container-app" style="background:var(--surface);border-radius:var(--radius);">
  <div class="section-head">
    <div><h2>أبرز الأسر المنتجة</h2><p>تعرّف على الأسر الأعلى تقييمًا</p></div>
    <a href="stores.php">عرض الكل <i class="fa-solid fa-arrow-left"></i></a>
  </div>
  <div class="grid grid-4">
    <?php foreach ($topStores as $store): ?>
      <a href="store.php?id=<?php echo $store['id']; ?>" class="card store-card">
        <div class="logo"><i class="fa-solid fa-house-chimney"></i></div>
        <h3><?php echo clean($store['store_name']); ?></h3>
        <p><?php echo clean(mb_substr($store['description'] ?? '', 0, 60)); ?></p>
        <div class="rating"><i class="fa-solid fa-star"></i> <?php echo number_format($store['rating'], 1); ?></div>
        <div style="color:var(--text-muted);font-size:0.8rem;margin-top:6px;"><?php echo $store['product_count']; ?> منتج</div>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- المنتجات المميزة -->
<section class="section container-app">
  <div class="section-head">
    <div><h2>منتجات مميزة</h2><p>أحدث ما أضافته الأسر المنتجة</p></div>
    <a href="products.php">عرض الكل <i class="fa-solid fa-arrow-left"></i></a>
  </div>
  <div class="grid grid-4">
    <?php foreach ($featuredProducts as $p): $stock = stockStatus($p['quantity'], $p['min_stock']); ?>
      <a href="product.php?id=<?php echo $p['id']; ?>" class="card product-card">
        <div class="thumb">
          <?php if ($p['image']): ?>
            <img src="assets/uploads/products/<?php echo clean($p['image']); ?>" alt="<?php echo clean($p['name']); ?>">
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
    <?php if (empty($featuredProducts)): ?>
      <div class="empty-state"><i class="fa-solid fa-box-open"></i>لا توجد منتجات بعد</div>
    <?php endif; ?>
  </div>
</section>

<!-- الأكثر مبيعًا -->
<?php if (!empty($bestSellers)): ?>
<section class="section container-app" style="background:var(--surface);border-radius:var(--radius);">
  <div class="section-head">
    <div><h2>الأكثر مبيعًا</h2><p>المنتجات التي يفضلها عملاؤنا</p></div>
  </div>
  <div class="grid grid-4">
    <?php foreach ($bestSellers as $p): ?>
      <a href="product.php?id=<?php echo $p['id']; ?>" class="card product-card">
        <div class="thumb">
          <?php if ($p['image']): ?>
            <img src="assets/uploads/products/<?php echo clean($p['image']); ?>" alt="">
          <?php else: ?>
            <i class="fa-solid fa-fire"></i>
          <?php endif; ?>
        </div>
        <div class="body">
          <h3><?php echo clean($p['name']); ?></h3>
          <div class="store-name"><?php echo clean($p['store_name']); ?></div>
          <div class="price-row">
            <span class="price"><?php echo formatPrice($p['price']); ?></span>
            <span style="color:var(--text-muted);font-size:0.78rem;"><?php echo $p['total_sold']; ?> مباع</span>
          </div>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- المساعد الذكي -->
<section class="section container-app" id="assistant">
  <div class="section-head" style="justify-content:center;text-align:center;">
    <div>
      <h2>المساعد الذكي للتسوق</h2>
      <p>أخبرنا عن احتياجك وميزانيتك، وسنقترح عليك أفضل المنتجات المناسبة</p>
    </div>
  </div>
  <div class="assistant-box">
    <div class="assistant-header"><i class="fa-solid fa-robot"></i> مساعد التسوق الذكي</div>
    <div class="assistant-chat" id="assistant-chat">
      <div class="msg bot">مرحبًا! أخبرني ماذا تبحث عنه، مثال: "أريد هدية أقل من 100 ريال" أو "أبحث عن حلويات بميزانية 50 ريال".</div>
    </div>
    <form id="assistant-form" class="assistant-input" data-basepath="">
      <input type="text" id="assistant-input" placeholder="اكتب طلبك هنا..." autocomplete="off">
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i></button>
    </form>
  </div>
</section>

<!-- فكرة المنصة -->
<section class="section container-app" style="background:var(--surface);border-radius:var(--radius);text-align:center;">
  <h2 style="margin-bottom:16px;">كيف تعمل المنصة؟</h2>
  <div class="grid grid-3">
    <div class="panel">
      <i class="fa-solid fa-store" style="font-size:2rem;color:var(--primary);"></i>
      <h3>للأسر المنتجة</h3>
      <p style="color:var(--text-muted);font-size:0.9rem;">افتح متجرك الخاص، أضف منتجاتك، وتابع مبيعاتك ومخزونك من لوحة تحكم بسيطة وذكية.</p>
    </div>
    <div class="panel">
      <i class="fa-solid fa-cart-shopping" style="font-size:2rem;color:var(--primary);"></i>
      <h3>للعملاء</h3>
      <p style="color:var(--text-muted);font-size:0.9rem;">تصفح عشرات الأسر والمنتجات، واطلب ما يعجبك بضغطة زر مع متابعة كاملة لحالة طلبك.</p>
    </div>
    <div class="panel">
      <i class="fa-solid fa-robot" style="font-size:2rem;color:var(--primary);"></i>
      <h3>ذكاء اصطناعي مساعد</h3>
      <p style="color:var(--text-muted);font-size:0.9rem;">تنبؤ بالطلب، اقتراح كميات الإنتاج، وتنبيهات المخزون، مع مساعد تسوق ذكي للعملاء.</p>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>
