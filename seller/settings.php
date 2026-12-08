<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('seller', '../login.php');

$sellerId = getSellerId($pdo);
$storeId = getStoreIdBySeller($pdo, $sellerId);

$stmt = $pdo->prepare("
    SELECT u.name AS user_name, u.email, u.phone AS user_phone,
           sl.family_name, sl.bio, sl.address,
           s.store_name, s.description, s.phone AS store_phone
    FROM users u
    JOIN sellers sl ON sl.user_id = u.id
    JOIN stores s ON s.seller_id = sl.id
    WHERE u.id = ?
");
$stmt->execute([currentUserId()]);
$data = $stmt->fetch();

$success = null; $error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userName = trim($_POST['user_name'] ?? '');
    $userPhone = trim($_POST['user_phone'] ?? '');
    $familyName = trim($_POST['family_name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $storeName = trim($_POST['store_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $storePhone = trim($_POST['store_phone'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';

    if ($userName === '' || $familyName === '' || $storeName === '') {
        $error = 'الرجاء تعبئة الحقول الأساسية (الاسم، اسم الأسرة، اسم المتجر).';
    } else {
        $pdo->prepare("UPDATE users SET name=?, phone=? WHERE id=?")->execute([$userName, $userPhone, currentUserId()]);
        $pdo->prepare("UPDATE sellers SET family_name=?, bio=?, address=? WHERE id=?")->execute([$familyName, $bio, $address, $sellerId]);
        $pdo->prepare("UPDATE stores SET store_name=?, description=?, phone=? WHERE id=?")->execute([$storeName, $description, $storePhone, $storeId]);

        if (!empty($newPassword)) {
            if (strlen($newPassword) < 6) {
                $error = 'كلمة المرور الجديدة يجب أن تكون 6 أحرف على الأقل.';
            } else {
                $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($newPassword, PASSWORD_DEFAULT), currentUserId()]);
            }
        }

        if (!$error) {
            $_SESSION['name'] = $userName;
            $success = 'تم حفظ الإعدادات بنجاح.';
            $stmt->execute([currentUserId()]);
            $data = $stmt->fetch();
        }
    }
}

$basePath = '../';
$pageTitle = 'الإعدادات';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <?php include 'sidebar.php'; ?>

  <main class="dash-main">
    <h1 class="dash-title">إعدادات المتجر والحساب</h1>
    <?php if ($success): ?><div class="alert alert-success"><?php echo clean($success); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo clean($error); ?></div><?php endif; ?>

    <form method="post" class="panel" style="max-width:640px;">
      <h3>بيانات صاحب الحساب</h3>
      <div class="grid grid-2">
        <div class="form-group"><label>الاسم</label><input type="text" name="user_name" value="<?php echo clean($data['user_name']); ?>" required></div>
        <div class="form-group"><label>الجوال</label><input type="text" name="user_phone" value="<?php echo clean($data['user_phone']); ?>"></div>
      </div>
      <div class="form-group"><label>البريد الإلكتروني</label><input type="email" value="<?php echo clean($data['email']); ?>" disabled></div>
      <div class="form-group"><label>كلمة مرور جديدة (اختياري)</label><input type="password" name="new_password" placeholder="اتركها فارغة إن لم ترغب بالتغيير"></div>

      <h3 style="margin-top:26px;">بيانات الأسرة المنتجة</h3>
      <div class="form-group"><label>اسم الأسرة</label><input type="text" name="family_name" value="<?php echo clean($data['family_name']); ?>" required></div>
      <div class="form-group"><label>نبذة عن الأسرة</label><textarea name="bio" rows="2"><?php echo clean($data['bio']); ?></textarea></div>
      <div class="form-group"><label>العنوان</label><input type="text" name="address" value="<?php echo clean($data['address']); ?>"></div>

      <h3 style="margin-top:26px;">بيانات المتجر</h3>
      <div class="form-group"><label>اسم المتجر</label><input type="text" name="store_name" value="<?php echo clean($data['store_name']); ?>" required></div>
      <div class="form-group"><label>وصف المتجر</label><textarea name="description" rows="3"><?php echo clean($data['description']); ?></textarea></div>
      <div class="form-group"><label>هاتف المتجر</label><input type="text" name="store_phone" value="<?php echo clean($data['store_phone']); ?>"></div>

      <button type="submit" class="btn btn-primary">حفظ الإعدادات</button>
    </form>
  </main>
</div>

<?php require_once '../includes/footer.php'; ?>
