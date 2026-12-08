<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('admin', '../login.php');

$error = null;

// إضافة أسرة منتجة جديدة من قبل الإدارة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_seller'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $familyName = trim($_POST['family_name'] ?? '');

    $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $check->execute([$email]);

    if ($name === '' || $email === '' || $password === '' || $familyName === '') {
        $error = 'الرجاء تعبئة جميع الحقول.';
    } elseif ($check->fetch()) {
        $error = 'البريد الإلكتروني مستخدم بالفعل.';
    } else {
        $pdo->beginTransaction();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?,?,?, 'seller')")->execute([$name, $email, $hash]);
        $userId = $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO sellers (user_id, family_name) VALUES (?,?)")->execute([$userId, $familyName]);
        $sellerId = $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO stores (seller_id, store_name) VALUES (?,?)")->execute([$sellerId, 'متجر ' . $familyName]);
        $pdo->commit();
        setFlash('success', 'تمت إضافة الأسرة المنتجة بنجاح.');
        redirect('sellers.php');
    }
}

// تعليق / تفعيل متجر
if (isset($_GET['toggle_store'])) {
    $storeId = (int)$_GET['toggle_store'];
    $stmt = $pdo->prepare("SELECT status FROM stores WHERE id = ?");
    $stmt->execute([$storeId]);
    $s = $stmt->fetch();
    if ($s) {
        $newStatus = $s['status'] === 'active' ? 'inactive' : 'active';
        $pdo->prepare("UPDATE stores SET status = ? WHERE id = ?")->execute([$newStatus, $storeId]);
        setFlash('success', 'تم تحديث حالة المتجر.');
    }
    redirect('sellers.php');
}

$sellers = $pdo->query("
    SELECT sl.*, u.email, u.phone, u.status AS user_status, s.id AS store_id, s.store_name, s.status AS store_status,
        (SELECT COUNT(*) FROM products p WHERE p.store_id = s.id) AS product_count
    FROM sellers sl
    JOIN users u ON u.id = sl.user_id
    JOIN stores s ON s.seller_id = sl.id
    ORDER BY sl.created_at DESC
")->fetchAll();

$flash = getFlash();
$basePath = '../';
$pageTitle = 'إدارة الأسر المنتجة';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <?php include 'sidebar.php'; ?>

  <main class="dash-main">
    <div class="section-head">
      <h1 class="dash-title" style="margin:0;">الأسر المنتجة</h1>
      <button class="btn btn-primary" onclick="document.getElementById('addSellerForm').classList.toggle('d-none-toggle')"><i class="fa-solid fa-plus"></i> إضافة أسرة</button>
    </div>

    <?php if ($flash): ?><div class="alert alert-<?php echo $flash['type']; ?>" data-autohide><?php echo clean($flash['message']); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo clean($error); ?></div><?php endif; ?>

    <form method="post" class="panel d-none-toggle" id="addSellerForm" style="max-width:520px;">
      <h3>إضافة أسرة منتجة جديدة</h3>
      <div class="form-group"><label>اسم المسؤول</label><input type="text" name="name" required></div>
      <div class="form-group"><label>البريد الإلكتروني</label><input type="email" name="email" required></div>
      <div class="form-group"><label>كلمة المرور</label><input type="password" name="password" required></div>
      <div class="form-group"><label>اسم الأسرة المنتجة</label><input type="text" name="family_name" required></div>
      <button type="submit" name="add_seller" class="btn btn-primary">إضافة</button>
    </form>

    <div class="table-wrap">
      <table>
        <thead><tr><th>اسم الأسرة</th><th>البريد</th><th>المتجر</th><th>عدد المنتجات</th><th>التقييم</th><th>حالة المتجر</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($sellers as $s): ?>
          <tr>
            <td><?php echo clean($s['family_name']); ?></td>
            <td><?php echo clean($s['email']); ?></td>
            <td><?php echo clean($s['store_name']); ?></td>
            <td><?php echo $s['product_count']; ?></td>
            <td><i class="fa-solid fa-star" style="color:#E3A50D;"></i> <?php echo number_format($s['rating'],1); ?></td>
            <td><span class="badge <?php echo $s['store_status']==='active'?'badge-done':'badge-cancelled'; ?>"><?php echo $s['store_status']==='active'?'نشط':'موقوف'; ?></span></td>
            <td style="display:flex;gap:6px;">
              <a href="../store.php?id=<?php echo $s['store_id']; ?>" class="btn btn-sm btn-outline" target="_blank">عرض</a>
              <a href="sellers.php?toggle_store=<?php echo $s['store_id']; ?>" class="btn btn-sm <?php echo $s['store_status']==='active' ? 'btn-danger' : 'btn-outline'; ?>">
                <?php echo $s['store_status']==='active' ? 'إيقاف' : 'تفعيل'; ?>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<style>.d-none-toggle{display:none;}</style>

<?php require_once '../includes/footer.php'; ?>
