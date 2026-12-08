<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('customer', '../login.php');

$stmt = $pdo->prepare("SELECT u.*, c.address, c.city, c.id AS customer_id FROM users u JOIN customers c ON c.user_id = u.id WHERE u.id = ?");
$stmt->execute([currentUserId()]);
$user = $stmt->fetch();

$success = null; $error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';

    if ($name === '') {
        $error = 'الاسم مطلوب.';
    } else {
        $pdo->prepare("UPDATE users SET name=?, phone=? WHERE id=?")->execute([$name, $phone, currentUserId()]);
        $pdo->prepare("UPDATE customers SET address=?, city=? WHERE user_id=?")->execute([$address, $city, currentUserId()]);

        if (!empty($newPassword)) {
            if (strlen($newPassword) < 6) {
                $error = 'كلمة المرور الجديدة يجب أن تكون 6 أحرف على الأقل.';
            } else {
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, currentUserId()]);
            }
        }
        if (!$error) {
            $_SESSION['name'] = $name;
            $success = 'تم تحديث بياناتك بنجاح.';
            $stmt->execute([currentUserId()]);
            $user = $stmt->fetch();
        }
    }
}

$basePath = '../';
$pageTitle = 'بياناتي';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <aside class="dash-sidebar">
    <a href="dashboard.php"><i class="fa-solid fa-gauge"></i> نظرة عامة</a>
    <a href="orders.php"><i class="fa-solid fa-bag-shopping"></i> طلباتي</a>
    <a href="profile.php" class="active"><i class="fa-solid fa-user"></i> بياناتي</a>
    <a href="../products.php"><i class="fa-solid fa-store"></i> متابعة التسوق</a>
  </aside>

  <main class="dash-main">
    <h1 class="dash-title">بياناتي الشخصية</h1>
    <?php if ($success): ?><div class="alert alert-success"><?php echo clean($success); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo clean($error); ?></div><?php endif; ?>

    <form method="post" class="panel" style="max-width:520px;">
      <div class="form-group"><label>الاسم الكامل</label><input type="text" name="name" value="<?php echo clean($user['name']); ?>" required></div>
      <div class="form-group"><label>البريد الإلكتروني</label><input type="email" value="<?php echo clean($user['email']); ?>" disabled></div>
      <div class="form-group"><label>رقم الجوال</label><input type="text" name="phone" value="<?php echo clean($user['phone']); ?>"></div>
      <div class="form-group"><label>المدينة</label><input type="text" name="city" value="<?php echo clean($user['city']); ?>"></div>
      <div class="form-group"><label>العنوان</label><textarea name="address" rows="2"><?php echo clean($user['address']); ?></textarea></div>
      <div class="form-group"><label>كلمة مرور جديدة (اختياري)</label><input type="password" name="new_password" placeholder="اتركها فارغة إن لم ترغب بالتغيير"></div>
      <button type="submit" class="btn btn-primary">حفظ التغييرات</button>
    </form>
  </main>
</div>

<?php require_once '../includes/footer.php'; ?>
