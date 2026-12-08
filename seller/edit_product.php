<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('seller', '../login.php');

$sellerId = getSellerId($pdo);
$storeId = getStoreIdBySeller($pdo, $sellerId);
$categories = $pdo->query("SELECT * FROM categories WHERE status='active' ORDER BY name")->fetchAll();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND store_id = ?");
$stmt->execute([$id, $storeId]);
$product = $stmt->fetch();

if (!$product) redirect('products.php');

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
        $imageName = $product['image'];
        if (!empty($_FILES['image']['name'])) {
            $uploadResult = uploadImage('image');
            if ($uploadResult === false) {
                $error = 'صورة غير صالحة، الرجاء رفع صورة بصيغة jpg أو png أو webp بحجم أقل من 3 ميجا.';
            } elseif ($uploadResult) {
                $imageName = $uploadResult;
            }
        }

        if (!$error) {
            $qtyDiff = $quantity - $product['quantity'];

            $stmt = $pdo->prepare("
                UPDATE products SET category_id=?, name=?, description=?, price=?, image=?, quantity=?, min_stock=?, is_gift=?, status=?
                WHERE id = ?
            ");
            $stmt->execute([$categoryId, $name, $description, $price, $imageName, $quantity, $minStock, $isGift, $status, $id]);

            if ($qtyDiff != 0) {
                $pdo->prepare("INSERT INTO inventory (product_id, change_type, quantity_change, quantity_after, note) VALUES (?, 'adjustment', ?, ?, 'تعديل يدوي من صفحة تعديل المنتج')")
                    ->execute([$id, $qtyDiff, $quantity]);
            }

            setFlash('success', 'تم تحديث المنتج بنجاح.');
            redirect('products.php');
        }
    }
}

$basePath = '../';
$pageTitle = 'تعديل منتج';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <?php include 'sidebar.php'; ?>

  <main class="dash-main">
    <h1 class="dash-title">تعديل المنتج</h1>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo clean($error); ?></div><?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="panel" style="max-width:640px;">
      <?php if ($product['image']): ?>
        <img src="../assets/uploads/products/<?php echo clean($product['image']); ?>" style="width:100px;height:100px;object-fit:cover;border-radius:10px;margin-bottom:14px;">
      <?php endif; ?>

      <div class="form-group"><label>اسم المنتج</label><input type="text" name="name" required value="<?php echo clean($product['name']); ?>"></div>
      <div class="form-group"><label>الوصف</label><textarea name="description" rows="3"><?php echo clean($product['description']); ?></textarea></div>

      <div class="grid grid-2">
        <div class="form-group"><label>السعر (ر.س)</label><input type="number" step="0.01" name="price" required value="<?php echo clean($product['price']); ?>"></div>
        <div class="form-group">
          <label>التصنيف</label>
          <select name="category_id" required>
            <?php foreach ($categories as $cat): ?>
              <option value="<?php echo $cat['id']; ?>" <?php echo $cat['id'] == $product['category_id'] ? 'selected' : ''; ?>><?php echo clean($cat['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="grid grid-2">
        <div class="form-group"><label>الكمية المتوفرة</label><input type="number" name="quantity" min="0" required value="<?php echo clean($product['quantity']); ?>"></div>
        <div class="form-group"><label>الحد الأدنى للمخزون</label><input type="number" name="min_stock" min="0" value="<?php echo clean($product['min_stock']); ?>"></div>
      </div>

      <div class="form-group"><label>تغيير الصورة (اختياري)</label><input type="file" name="image" accept="image/*"></div>

      <div class="grid grid-2">
        <div class="form-group">
          <label>الحالة</label>
          <select name="status">
            <option value="available" <?php echo $product['status']==='available'?'selected':''; ?>>متوفر</option>
            <option value="unavailable" <?php echo $product['status']==='unavailable'?'selected':''; ?>>غير متوفر</option>
          </select>
        </div>
        <div class="form-group" style="display:flex;align-items:center;gap:10px;margin-top:28px;">
          <input type="checkbox" name="is_gift" id="is_gift" style="width:auto;" <?php echo $product['is_gift'] ? 'checked' : ''; ?>>
          <label for="is_gift" style="margin:0;">مناسب كهدية</label>
        </div>
      </div>

      <button type="submit" class="btn btn-primary">حفظ التعديلات</button>
    </form>
  </main>
</div>

<?php require_once '../includes/footer.php'; ?>
