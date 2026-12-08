<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('admin', '../login.php');

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name = trim($_POST['name'] ?? '');
    $icon = trim($_POST['icon'] ?? 'fa-tag');
    if ($name === '') {
        $error = 'اسم التصنيف مطلوب.';
    } else {
        $pdo->prepare("INSERT INTO categories (name, icon) VALUES (?,?)")->execute([$name, $icon]);
        setFlash('success', 'تمت إضافة التصنيف.');
        redirect('categories.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_category'])) {
    $id = (int)$_POST['id'];
    $name = trim($_POST['name'] ?? '');
    $icon = trim($_POST['icon'] ?? 'fa-tag');
    if ($name !== '') {
        $pdo->prepare("UPDATE categories SET name=?, icon=? WHERE id=?")->execute([$name, $icon, $id]);
        setFlash('success', 'تم تحديث التصنيف.');
    }
    redirect('categories.php');
}

if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $stmt = $pdo->prepare("SELECT status FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $c = $stmt->fetch();
    if ($c) {
        $newStatus = $c['status'] === 'active' ? 'inactive' : 'active';
        $pdo->prepare("UPDATE categories SET status=? WHERE id=?")->execute([$newStatus, $id]);
    }
    redirect('categories.php');
}

$categories = $pdo->query("
    SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
    FROM categories c ORDER BY c.id
")->fetchAll();

$flash = getFlash();
$basePath = '../';
$pageTitle = 'إدارة التصنيفات';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <?php include 'sidebar.php'; ?>

  <main class="dash-main">
    <h1 class="dash-title">إدارة التصنيفات</h1>
    <?php if ($flash): ?><div class="alert alert-<?php echo $flash['type']; ?>" data-autohide><?php echo clean($flash['message']); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo clean($error); ?></div><?php endif; ?>

    <form method="post" class="panel" style="max-width:500px;">
      <h3>إضافة تصنيف جديد</h3>
      <div class="form-group"><label>اسم التصنيف</label><input type="text" name="name" required></div>
      <div class="form-group">
        <label>أيقونة Font Awesome (مثال: fa-gift)</label>
        <input type="text" name="icon" placeholder="fa-tag">
      </div>
      <button type="submit" name="add_category" class="btn btn-primary">إضافة</button>
    </form>

    <div class="table-wrap">
      <table>
        <thead><tr><th>الأيقونة</th><th>الاسم</th><th>عدد المنتجات</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($categories as $c): ?>
          <tr>
            <td><i class="fa-solid <?php echo clean($c['icon']); ?>" style="color:var(--primary);font-size:1.2rem;"></i></td>
            <td><?php echo clean($c['name']); ?></td>
            <td><?php echo $c['product_count']; ?></td>
            <td><span class="badge <?php echo $c['status']==='active'?'badge-done':'badge-cancelled'; ?>"><?php echo $c['status']==='active'?'نشط':'موقوف'; ?></span></td>
            <td style="display:flex;gap:6px;">
              <button class="btn btn-sm btn-outline" onclick="document.getElementById('edit-<?php echo $c['id']; ?>').classList.toggle('d-none-toggle')">تعديل</button>
              <a href="categories.php?toggle=<?php echo $c['id']; ?>" class="btn btn-sm <?php echo $c['status']==='active' ? 'btn-danger' : 'btn-outline'; ?>"><?php echo $c['status']==='active' ? 'إيقاف' : 'تفعيل'; ?></a>
            </td>
          </tr>
          <tr id="edit-<?php echo $c['id']; ?>" class="d-none-toggle">
            <td colspan="5">
              <form method="post" style="display:flex;gap:10px;align-items:center;padding:10px;">
                <input type="hidden" name="id" value="<?php echo $c['id']; ?>">
                <input type="text" name="name" value="<?php echo clean($c['name']); ?>" style="flex:1;">
                <input type="text" name="icon" value="<?php echo clean($c['icon']); ?>" style="flex:1;">
                <button type="submit" name="edit_category" class="btn btn-sm btn-primary">حفظ</button>
              </form>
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
