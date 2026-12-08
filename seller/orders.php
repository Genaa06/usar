<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
requireRole('seller', '../login.php');

$sellerId = getSellerId($pdo);
$storeId = getStoreIdBySeller($pdo, $sellerId);

// تحديث حالة الطلب (يستقبل أيضًا من نموذج تفاصيل الطلب order.php)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $orderId = (int)$_POST['order_id'];
    $newStatus = $_POST['status'] ?? '';
    $validStatuses = ['جديد','قيد التجهيز','جاهز','تم الشحن','مكتمل','ملغي'];

    $check = $pdo->prepare("SELECT customer_id FROM orders WHERE id = ? AND store_id = ?");
    $check->execute([$orderId, $storeId]);
    $order = $check->fetch();

    if ($order && in_array($newStatus, $validStatuses)) {
        $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$newStatus, $orderId]);

        // إشعار للعميل
        $custUser = $pdo->prepare("SELECT u.id FROM customers c JOIN users u ON u.id = c.user_id WHERE c.id = ?");
        $custUser->execute([$order['customer_id']]);
        $custUserId = $custUser->fetch()['id'] ?? null;
        if ($custUserId) {
            $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'تحديث حالة الطلب', ?)")
                ->execute([$custUserId, "تم تحديث حالة طلبك #$orderId إلى: $newStatus"]);
        }
        setFlash('success', 'تم تحديث حالة الطلب.');
    }
    redirect($_SERVER['HTTP_REFERER'] ?? 'orders.php');
}

$statusFilter = $_GET['status'] ?? '';
$where = "WHERE store_id = ?";
$params = [$storeId];
if ($statusFilter !== '') { $where .= " AND status = ?"; $params[] = $statusFilter; }

$orders = $pdo->prepare("SELECT * FROM orders $where ORDER BY created_at DESC");
$orders->execute($params);
$orders = $orders->fetchAll();

$flash = getFlash();
$badgeClass = ['جديد'=>'badge-new','قيد التجهيز'=>'badge-processing','جاهز'=>'badge-ready','تم الشحن'=>'badge-shipped','مكتمل'=>'badge-done','ملغي'=>'badge-cancelled'];

$basePath = '../';
$pageTitle = 'إدارة الطلبات';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dash-layout container-app">
  <?php include 'sidebar.php'; ?>

  <main class="dash-main">
    <h1 class="dash-title">إدارة الطلبات</h1>
    <?php if ($flash): ?><div class="alert alert-<?php echo $flash['type']; ?>" data-autohide><?php echo clean($flash['message']); ?></div><?php endif; ?>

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
        <thead><tr><th>رقم الطلب</th><th>العميل</th><th>الجوال</th><th>الإجمالي</th><th>الحالة</th><th>التاريخ</th><th>تحديث الحالة</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td>#<?php echo $o['id']; ?></td>
            <td><?php echo clean($o['customer_name']); ?></td>
            <td><?php echo clean($o['customer_phone']); ?></td>
            <td><?php echo formatPrice($o['total_amount']); ?></td>
            <td><span class="badge <?php echo $badgeClass[$o['status']] ?? ''; ?>"><?php echo $o['status']; ?></span></td>
            <td><?php echo formatDate($o['created_at']); ?></td>
            <td>
              <form method="post" style="display:flex;gap:6px;">
                <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                <select name="status">
                  <?php foreach (['جديد','قيد التجهيز','جاهز','تم الشحن','مكتمل','ملغي'] as $s): ?>
                    <option value="<?php echo $s; ?>" <?php echo $o['status'] === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" name="update_status" class="btn btn-sm btn-primary">حفظ</button>
              </form>
            </td>
            <td><a href="../order.php?id=<?php echo $o['id']; ?>" class="btn btn-sm btn-outline">تفاصيل</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($orders)): ?><tr><td colspan="8" style="text-align:center;color:var(--text-muted);">لا توجد طلبات</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<?php require_once '../includes/footer.php'; ?>
