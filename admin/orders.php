<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('admin', '../login.php');

$statusFilter = $_GET['status'] ?? '';
$where = "1=1";
$params = [];
if ($statusFilter !== '') { $where = "o.status = ?"; $params[] = $statusFilter; }

$orders = $pdo->prepare("
    SELECT o.*, s.store_name FROM orders o JOIN stores s ON s.id = o.store_id
    WHERE $where ORDER BY o.created_at DESC
");
$orders->execute($params);
$orders = $orders->fetchAll();

$badgeClass = ['جديد'=>'badge-new','قيد التجهيز'=>'badge-processing','جاهز'=>'badge-ready','تم الشحن'=>'badge-shipped','مكتمل'=>'badge-done','ملغي'=>'badge-cancelled'];

$basePath = '../';
$pageTitle = 'إدارة الطلبات';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <?php include 'sidebar.php'; ?>

  <main class="dash-main">
    <h1 class="dash-title">جميع الطلبات على المنصة</h1>

    <form method="get" style="margin-bottom:20px;max-width:260px;">
      <select name="status" onchange="this.form.submit()">
        <option value="">كل الحالات</option>
        <?php foreach (['جديد','قيد التجهيز','جاهز','تم الشحن','مكتمل','ملغي'] as $s): ?>
          <option value="<?php echo $s; ?>" <?php echo $statusFilter === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
        <?php endforeach; ?>
      </select>
    </form>

    <div class="table-wrap">
      <table>
        <thead><tr><th>رقم الطلب</th><th>المتجر</th><th>العميل</th><th>الإجمالي</th><th>الحالة</th><th>التاريخ</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td>#<?php echo $o['id']; ?></td>
            <td><?php echo clean($o['store_name']); ?></td>
            <td><?php echo clean($o['customer_name']); ?></td>
            <td><?php echo formatPrice($o['total_amount']); ?></td>
            <td><span class="badge <?php echo $badgeClass[$o['status']] ?? ''; ?>"><?php echo $o['status']; ?></span></td>
            <td><?php echo formatDate($o['created_at']); ?></td>
            <td><a href="../order.php?id=<?php echo $o['id']; ?>" class="btn btn-sm btn-outline">تفاصيل</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($orders)): ?><tr><td colspan="7" style="text-align:center;color:var(--text-muted);">لا توجد طلبات</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<?php require_once '../includes/footer.php'; ?>
