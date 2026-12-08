<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('seller', '../login.php');

$sellerId = getSellerId($pdo);
$storeId = getStoreIdBySeller($pdo, $sellerId);
$categories = $pdo->query("SELECT * FROM categories WHERE status='active' ORDER BY name")->fetchAll();

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    $minStock = (int)($_POST['min_stock'] ?? 5);
    $isGift = isset($_POST['is_gift']) ? 1 : 0;
    $status = $_POST['status'] ?? 'available';

    if ($name === '' || $price <= 0 || $categoryId <= 0) {
        $error = 'الرجاء تعبئة اسم المنتج والسعر والتصنيف بشكل صحيح.';
    } else {
        $imageName = null;
        if (!empty($_FILES['image']['name'])) {
            $uploadResult = uploadImage('image');
            if ($uploadResult === false) {
                $error = 'صورة غير صالحة، الرجاء رفع صورة بصيغة jpg أو png أو webp بحجم أقل من 3 ميجا.';
            } elseif ($uploadResult) {
                $imageName = $uploadResult;
            }
        }

        if (!$error) {
            $stmt = $pdo->prepare("
                INSERT INTO products (store_id, category_id, name, description, price, image, quantity, min_stock, is_gift, status)
                VALUES (?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([$storeId, $categoryId, $name, $description, $price, $imageName, $quantity, $minStock, $isGift, $status]);
            $productId = $pdo->lastInsertId();

            $pdo->prepare("INSERT INTO inventory (product_id, change_type, quantity_change, quantity_after, note) VALUES (?, 'add', ?, ?, 'إضافة منتج جديد')")
                ->execute([$productId, $quantity, $quantity]);

            setFlash('success', 'تمت إضافة المنتج بنجاح.');
            redirect('products.php');
        }
    }
}

$basePath = '../';
$pageTitle = 'إضافة منتج';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <?php include 'sidebar.php'; ?>

  <main class="dash-main">
    <h1 class="dash-title">إضافة منتج جديد</h1>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo clean($error); ?></div><?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="panel" style="max-width:640px;">
      <div class="form-group"><label>اسم المنتج</label><input type="text" name="name" required value="<?php echo clean($_POST['name'] ?? ''); ?>"></div>
      <div class="form-group"><label>الوصف</label><textarea name="description" rows="3"><?php echo clean($_POST['description'] ?? ''); ?></textarea></div>

      <div class="grid grid-2">
        <div class="form-group"><label>السعر (ر.س)</label><input type="number" step="0.01" name="price" required value="<?php echo clean($_POST['price'] ?? ''); ?>"></div>
        <div class="form-group">
          <label>التصنيف</label>
          <select name="category_id" required>
            <option value="">اختر التصنيف</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?php echo $cat['id']; ?>"><?php echo clean($cat['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="grid grid-2">
        <div class="form-group"><label>الكمية المتوفرة</label><input type="number" name="quantity" min="0" required value="<?php echo clean($_POST['quantity'] ?? '0'); ?>"></div>
        <div class="form-group"><label>الحد الأدنى للمخزون (للتنبيه)</label><input type="number" name="min_stock" min="0" value="<?php echo clean($_POST['min_stock'] ?? '5'); ?>"></div>
      </div>

      <div class="form-group"><label>صورة المنتج</label><input type="file" name="image" accept="image/*"></div>

      <div class="grid grid-2">
        <div class="form-group">
          <label>الحالة</label>
          <select name="status">
            <option value="available">متوفر</option>
            <option value="unavailable">غير متوفر</option>
          </select>
        </div>
        <div class="form-group" style="display:flex;align-items:center;gap:10px;margin-top:28px;">
          <input type="checkbox" name="is_gift" id="is_gift" style="width:auto;">
          <label for="is_gift" style="margin:0;">مناسب كهدية</label>
        </div>
      </div>

      <button type="submit" class="btn btn-primary">حفظ المنتج</button>
    </form>
  </main>
</div>

<?php require_once '../includes/footer.php'; ?>
