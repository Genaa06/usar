<?php
require_once 'includes/auth.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

requireLogin();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT o.*, s.store_name, i.invoice_number, i.id AS invoice_id
    FROM orders o
    JOIN stores s ON s.id = o.store_id
    LEFT JOIN invoices i ON i.order_id = o.id
    WHERE o.id = ?
");
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) redirect('index.php');

// التحقق من الصلاحية: صاحب الطلب أو صاحب المتجر أو الأدمن
$authorized = false;
if (currentUserRole() === 'admin') {
    $authorized = true;
} elseif (currentUserRole() === 'customer') {
    $customerId = getCustomerId($pdo);
    $authorized = ($customerId == $order['customer_id']);
} elseif (currentUserRole() === 'seller') {
    $sellerId = getSellerId($pdo);
    $storeId = getStoreIdBySeller($pdo, $sellerId);
    $authorized = ($storeId == $order['store_id']);
}
if (!$authorized) redirect('index.php');

$itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

$statusSteps = ['جديد', 'قيد التجهيز', 'جاهز', 'تم الشحن', 'مكتمل'];
$currentStepIndex = array_search($order['status'], $statusSteps);

$pageTitle = 'تفاصيل الطلب #' . $id;
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="container-app section">
  <div class="section-head no-print">
    <div><h2>تفاصيل الطلب #<?php echo $id; ?></h2></div>
    <a href="javascript:window.print()" class="btn btn-outline"><i class="fa-solid fa-print"></i> طباعة الفاتورة</a>
  </div>

  <?php if ($order['status'] === 'ملغي'): ?>
    <div class="alert alert-danger">تم إلغاء هذا الطلب.</div>
  <?php elseif ($currentStepIndex !== false): ?>
    <div class="panel no-print" style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;">
      <?php foreach ($statusSteps as $i => $step): ?>
        <div style="text-align:center;flex:1;min-width:90px;">
          <div style="width:34px;height:34px;border-radius:50%;margin:0 auto 6px;display:flex;align-items:center;justify-content:center;font-weight:800;
            background:<?php echo $i <= $currentStepIndex ? 'var(--primary)' : 'var(--border)'; ?>;
            color:<?php echo $i <= $currentStepIndex ? '#fff' : 'var(--text-muted)'; ?>;">
            <?php echo $i + 1; ?>
          </div>
          <span style="font-size:0.8rem;color:<?php echo $i <= $currentStepIndex ? 'var(--primary-dark)' : 'var(--text-muted)'; ?>;font-weight:700;"><?php echo $step; ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="invoice-box">
    <div class="invoice-head">
      <div>
        <h2 style="margin:0;color:var(--primary-dark);">فاتورة إلكترونية</h2>
        <p style="color:var(--text-muted);margin:4px 0;">رقم الفاتورة: <?php echo clean($order['invoice_number'] ?? '-'); ?></p>
      </div>
      <div style="text-align:left;">
        <p style="margin:0;font-weight:700;">منصة الأسر المنتجة</p>
        <p style="color:var(--text-muted);"><?php echo formatDate($order['created_at']); ?></p>
      </div>
    </div>

    <div class="grid grid-2" style="margin-bottom:20px;">
      <div><b>العميل:</b> <?php echo clean($order['customer_name']); ?><br><b>الجوال:</b> <?php echo clean($order['customer_phone']); ?><br><b>العنوان:</b> <?php echo clean($order['address']); ?></div>
      <div><b>المتجر:</b> <?php echo clean($order['store_name']); ?><br><b>رقم الطلب:</b> #<?php echo $order['id']; ?><br><b>الحالة:</b> <?php echo clean($order['status']); ?></div>
    </div>

    <table style="width:100%;">
      <thead><tr><th>المنتج</th><th>السعر</th><th>الكمية</th><th>الإجمالي</th></tr></thead>
      <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td><?php echo clean($item['product_name']); ?></td>
          <td><?php echo formatPrice($item['price']); ?></td>
          <td><?php echo $item['quantity']; ?></td>
          <td><?php echo formatPrice($item['subtotal']); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <div style="text-align:left;margin-top:16px;font-size:1.2rem;font-weight:800;color:var(--primary-dark);">
      الإجمالي: <?php echo formatPrice($order['total_amount']); ?>
    </div>
  </div>

  <?php if (currentUserRole() === 'seller' && $authorized): ?>
    <div class="panel no-print" style="max-width:700px;margin:20px auto;">
      <h3>تحديث حالة الطلب</h3>
      <form method="post" action="seller/orders.php">
        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
        <div style="display:flex;gap:12px;">
          <select name="status" style="flex:1;">
            <?php foreach (['جديد','قيد التجهيز','جاهز','تم الشحن','مكتمل','ملغي'] as $s): ?>
              <option value="<?php echo $s; ?>" <?php echo $order['status'] === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" name="update_status" class="btn btn-primary">تحديث</button>
        </div>
      </form>
    </div>
  <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
