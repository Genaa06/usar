<?php
require_once 'includes/auth.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

if (isLoggedIn()) redirect('index.php');

$error = null;
$old = $_POST;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'customer';
    $familyName = trim($_POST['family_name'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        $error = 'الرجاء تعبئة جميع الحقول المطلوبة.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'صيغة البريد الإلكتروني غير صحيحة.';
    } elseif (strlen($password) < 6) {
        $error = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل.';
    } elseif ($password !== $confirm) {
        $error = 'كلمتا المرور غير متطابقتين.';
    } elseif (!in_array($role, ['customer', 'seller'])) {
        $error = 'نوع الحساب غير صحيح.';
    } elseif ($role === 'seller' && $familyName === '') {
        $error = 'الرجاء إدخال اسم الأسرة المنتجة.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'هذا البريد الإلكتروني مستخدم بالفعل.';
        } else {
            $pdo->beginTransaction();
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?,?,?,?,?)");
                $stmt->execute([$name, $email, $phone, $hash, $role]);
                $userId = $pdo->lastInsertId();

                if ($role === 'customer') {
                    $stmt = $pdo->prepare("INSERT INTO customers (user_id, address, city) VALUES (?,?,?)");
                    $stmt->execute([$userId, $address, $city]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO sellers (user_id, family_name, address) VALUES (?,?,?)");
                    $stmt->execute([$userId, $familyName, $address]);
                    $sellerId = $pdo->lastInsertId();

                    $stmt = $pdo->prepare("INSERT INTO stores (seller_id, store_name, description) VALUES (?,?,?)");
                    $stmt->execute([$sellerId, 'متجر ' . $familyName, 'مرحبًا بكم في متجرنا، أضف وصفًا مختصرًا عن أسرتك من صفحة الإعدادات.']);
                }

                $pdo->commit();

                $_SESSION['user_id'] = $userId;
                $_SESSION['name'] = $name;
                $_SESSION['role'] = $role;

                setFlash('success', 'تم إنشاء حسابك بنجاح، أهلًا بك معنا!');
                redirect($role === 'seller' ? 'seller/dashboard.php' : 'customer/dashboard.php');
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'حدث خطأ أثناء إنشاء الحساب، حاول مرة أخرى.';
            }
        }
    }
}

$pageTitle = 'إنشاء حساب';
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="form-box" style="max-width:560px;">
  <h2><i class="fa-solid fa-user-plus"></i> إنشاء حساب جديد</h2>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?php echo clean($error); ?></div>
  <?php endif; ?>

  <form method="post" id="registerForm">
    <div class="form-group">
      <label>نوع الحساب</label>
      <select name="role" id="roleSelect" onchange="document.getElementById('sellerFields').style.display = this.value === 'seller' ? 'block' : 'none';">
        <option value="customer" <?php echo (($old['role'] ?? '') === 'customer') ? 'selected' : ''; ?>>عميل - أريد التسوق</option>
        <option value="seller" <?php echo (($old['role'] ?? '') === 'seller') ? 'selected' : ''; ?>>أسرة منتجة - أريد فتح متجر</option>
      </select>
    </div>

    <div class="form-group">
      <label>الاسم الكامل</label>
      <input type="text" name="name" required value="<?php echo clean($old['name'] ?? ''); ?>">
    </div>
    <div class="form-group">
      <label>البريد الإلكتروني</label>
      <input type="email" name="email" required value="<?php echo clean($old['email'] ?? ''); ?>">
    </div>
    <div class="form-group">
      <label>رقم الجوال</label>
      <input type="text" name="phone" value="<?php echo clean($old['phone'] ?? ''); ?>">
    </div>

    <div id="sellerFields" style="display:<?php echo (($old['role'] ?? '') === 'seller') ? 'block' : 'none'; ?>;">
      <div class="form-group">
        <label>اسم الأسرة المنتجة</label>
        <input type="text" name="family_name" value="<?php echo clean($old['family_name'] ?? ''); ?>">
      </div>
    </div>

    <div class="form-group">
      <label>المدينة</label>
      <input type="text" name="city" value="<?php echo clean($old['city'] ?? ''); ?>">
    </div>
    <div class="form-group">
      <label>العنوان</label>
      <input type="text" name="address" value="<?php echo clean($old['address'] ?? ''); ?>">
    </div>

    <div class="form-group">
      <label>كلمة المرور</label>
      <input type="password" name="password" required>
    </div>
    <div class="form-group">
      <label>تأكيد كلمة المرور</label>
      <input type="password" name="confirm_password" required>
    </div>

    <button type="submit" class="btn btn-primary btn-block">إنشاء الحساب</button>
  </form>

  <p class="form-note">لديك حساب بالفعل؟ <a href="login.php" style="color:var(--primary);font-weight:700;">تسجيل الدخول</a></p>
</div>

<?php require_once 'includes/footer.php'; ?>
