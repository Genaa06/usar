<?php
require_once 'includes/auth.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    if (currentUserRole() === 'admin') redirect('admin/dashboard.php');
    if (currentUserRole() === 'seller') redirect('seller/dashboard.php');
    redirect('customer/dashboard.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'الرجاء إدخال البريد الإلكتروني وكلمة المرور.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] !== 'active') {
                $error = 'هذا الحساب موقوف حاليًا، تواصل مع الإدارة.';
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['role'] = $user['role'];

                if ($user['role'] === 'admin') redirect('admin/dashboard.php');
                if ($user['role'] === 'seller') redirect('seller/dashboard.php');
                redirect('customer/dashboard.php');
            }
        } else {
            $error = 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';
        }
    }
}

$pageTitle = 'تسجيل الدخول';
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="form-box">
  <h2><i class="fa-solid fa-right-to-bracket"></i> تسجيل الدخول</h2>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?php echo clean($error); ?></div>
  <?php endif; ?>

  <form method="post">
    <div class="form-group">
      <label>البريد الإلكتروني</label>
      <input type="email" name="email" required value="<?php echo isset($_POST['email']) ? clean($_POST['email']) : ''; ?>">
    </div>
    <div class="form-group">
      <label>كلمة المرور</label>
      <input type="password" name="password" required>
    </div>
    <button type="submit" class="btn btn-primary btn-block">دخول</button>
  </form>

  <p class="form-note">ليس لديك حساب؟ <a href="register.php" style="color:var(--primary);font-weight:700;">إنشاء حساب جديد</a></p>

  <div class="alert alert-info" style="margin-top:20px;font-size:0.82rem;">
    حسابات تجريبية للاختبار:<br>
    Admin: admin@example.com / Admin123<br>
    Seller: seller@example.com / Seller123<br>
    Customer: customer@example.com / Customer123
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
