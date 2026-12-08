<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('admin', '../login.php');

if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    if ($id != currentUserId()) { // منع الأدمن من إيقاف نفسه
        $stmt = $pdo->prepare("SELECT status FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $u = $stmt->fetch();
        if ($u) {
            $newStatus = $u['status'] === 'active' ? 'inactive' : 'active';
            $pdo->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$newStatus, $id]);
            setFlash('success', 'تم تحديث حالة المستخدم.');
        }
    }
    redirect('users.php');
}

$roleFilter = $_GET['role'] ?? '';
$where = "1=1";
$params = [];
if ($roleFilter !== '') { $where = "role = ?"; $params[] = $roleFilter; }

$users = $pdo->prepare("SELECT * FROM users WHERE $where ORDER BY created_at DESC");
$users->execute($params);
$users = $users->fetchAll();

$flash = getFlash();
$basePath = '../';
$pageTitle = 'إدارة المستخدمين';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <?php include 'sidebar.php'; ?>

  <main class="dash-main">
    <h1 class="dash-title">إدارة المستخدمين</h1>
    <?php if ($flash): ?><div class="alert alert-<?php echo $flash['type']; ?>" data-autohide><?php echo clean($flash['message']); ?></div><?php endif; ?>

    <form method="get" style="margin-bottom:20px;max-width:220px;">
      <select name="role" onchange="this.form.submit()">
        <option value="">كل الأدوار</option>
        <option value="admin" <?php echo $roleFilter==='admin'?'selected':''; ?>>مدير</option>
        <option value="seller" <?php echo $roleFilter==='seller'?'selected':''; ?>>أسرة منتجة</option>
        <option value="customer" <?php echo $roleFilter==='customer'?'selected':''; ?>>عميل</option>
      </select>
    </form>

    <div class="table-wrap">
      <table>
        <thead><tr><th>الاسم</th><th>البريد الإلكتروني</th><th>الجوال</th><th>الدور</th><th>الحالة</th><th>تاريخ التسجيل</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><?php echo clean($u['name']); ?></td>
            <td><?php echo clean($u['email']); ?></td>
            <td><?php echo clean($u['phone']); ?></td>
            <td><?php echo ['admin'=>'مدير','seller'=>'أسرة منتجة','customer'=>'عميل'][$u['role']]; ?></td>
            <td><span class="badge <?php echo $u['status']==='active'?'badge-done':'badge-cancelled'; ?>"><?php echo $u['status']==='active'?'نشط':'موقوف'; ?></span></td>
            <td><?php echo formatDate($u['created_at']); ?></td>
            <td>
              <?php if ($u['id'] != currentUserId()): ?>
                <a href="users.php?toggle=<?php echo $u['id']; ?>" class="btn btn-sm <?php echo $u['status']==='active' ? 'btn-danger' : 'btn-outline'; ?>">
                  <?php echo $u['status']==='active' ? 'إيقاف' : 'تفعيل'; ?>
                </a>
              <?php else: ?>
                <span style="color:var(--text-muted);font-size:0.8rem;">أنت</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<?php require_once '../includes/footer.php'; ?>
