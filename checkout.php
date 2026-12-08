<?php
require_once 'includes/auth.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

requireRole('customer'); // العميل فقط يستطيع إتمام الطلب

if (empty($_SESSION['cart'])) {
    redirect('cart.php');
}

$customerId = getCustomerId($pdo);
$stmtC = $pdo->prepare("SELECT u.name, u.phone, c.address FROM customers c JOIN users u ON u.id = c.user_id WHERE c.id = ?");
$stmtC->execute([$customerId]);
$customerInfo = $stmtC->fetch();

// جلب عناصر السلة مع بيانات المنتج والمتجر
$ids = array_keys($_SESSION['cart']);
$in = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT p.*, s.store_name FROM products p JOIN stores s ON s.id = p.store_id WHERE p.id IN ($in)");
$stmt->execute($ids);
$cartProducts = $stmt->fetchAll();

$grandTotal = 0;
$storeGroups = []; // تقسيم السلة حسب المتجر لأن كل طلب مرتبط بمتجر واحد
foreach ($cartProducts as $prod) {
    $qty = min($_SESSION['cart'][$prod['id']]['quantity'], $prod['quantity']);
    if ($qty <= 0) continue;
    $subtotal = $prod['price'] * $qty;
    $grandTotal += $subtotal;
    $storeGroups[$prod['store_id']]['store_name'] = $prod['store_name'];
    $storeGroups[$prod['store_id']]['items'][] = ['product' => $prod, 'quantity' => $qty, 'subtotal' => $subtotal];
    $storeGroups[$prod['store_id']]['total'] = ($storeGroups[$prod['store_id']]['total'] ?? 0) + $subtotal;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['customer_name'] ?? '');
    $phone = trim($_POST['customer_phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? 'cod';

    if ($name === '' || $phone === '' || $address === '') {
        $error = 'الرجاء تعبئة جميع بيانات الشحن.';
    } elseif (empty($storeGroups)) {
        $error = 'السلة فارغة أو الكميات غير متوفرة.';
    } else {
        try {
            $pdo->beginTransaction();
            $createdOrderIds = [];

            foreach ($storeGroups as $storeId => $group) {
                $stmtOrder = $pdo->prepare("
                    INSERT INTO orders (customer_id, store_id, customer_name, customer_phone, address, payment_method, total_amount, status)
                    VALUES (?,?,?,?,?,?,?, 'جديد')
                ");
                $stmtOrder->execute([$customerId, $storeId, $name, $phone, $address, $paymentMethod, $group['total']]);
                $orderId = $pdo->lastInsertId();
                $createdOrderIds[] = $orderId;

                foreach ($group['items'] as $item) {
                    $p = $item['product'];

                    // إضافة عنصر الطلب
                    $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity, subtotal) VALUES (?,?,?,?,?,?)");
                    $stmtItem->execute([$orderId, $p['id'], $p['name'], $p['price'], $item['quantity'], $item['subtotal']]);

                    // تحديث المخزون تلقائيًا
                    $newQty = $p['quantity'] - $item['quantity'];
                    $stmtUpd = $pdo->prepare("UPDATE products SET quantity = ? WHERE id = ?");
                    $stmtUpd->execute([$newQty, $p['id']]);

                    $stmtInv = $pdo->prepare("INSERT INTO inventory (product_id, change_type, quantity_change, quantity_after, note) VALUES (?, 'sale', ?, ?, ?)");
                    $stmtInv->execute([$p['id'], -$item['quantity'], $newQty, 'خصم تلقائي عند إنشاء الطلب #' . $orderId]);

                    // تسجيل عملية البيع (تُستخدم لاحقًا للتقارير والذكاء الاصطناعي)
                    $stmtSale = $pdo->prepare("INSERT INTO sales (store_id, product_id, order_id, quantity, total, sale_date) VALUES (?,?,?,?,?, CURDATE())");
                    $stmtSale->execute([$storeId, $p['id'], $orderId, $item['quantity'], $item['subtotal']]);
                }

                // إنشاء الفاتورة
                $invoiceNumber = generateInvoiceNumber($orderId);
                $stmtInvoice = $pdo->prepare("INSERT INTO invoices (order_id, invoice_number, total_amount) VALUES (?,?,?)");
                $stmtInvoice->execute([$orderId, $invoiceNumber, $group['total']]);

                // إشعار للأسرة المنتجة
                $stmtSellerUser = $pdo->prepare("SELECT sl.user_id FROM stores s JOIN sellers sl ON sl.id = s.seller_id WHERE s.id = ?");
                $stmtSellerUser->execute([$storeId]);
                $sellerUserId = $stmtSellerUser->fetch()['user_id'] ?? null;
                if ($sellerUserId) {
                    $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, 'طلب جديد', ?)");
                    $stmtNotif->execute([$sellerUserId, "وصلك طلب جديد رقم #$orderId بقيمة " . number_format($group['total'],2) . " ر.س"]);
                }
            }

            $pdo->commit();
            $_SESSION['cart'] = [];
            setFlash('success', 'تم إنشاء طلبك بنجاح! يمكنك متابعة حالته من صفحة طلباتي.');
            redirect('order.php?id=' . $createdOrderIds[0]);
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'حدث خطأ أثناء إنشاء الطلب، حاول مرة أخرى.';
        }
    }
}

$pageTitle = 'إتمام الطلب';
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<div class="container-app section">
  <div class="section-head"><div><h2><i class="fa-solid fa-bag-shopping"></i> إتمام الطلب</h2></div></div>

  <?php if ($error): ?><div class="alert alert-danger"><?php echo clean($error); ?></div><?php endif; ?>

  <div class="grid grid-2" style="grid-template-columns:1.3fr 1fr;align-items:start;">
    <form method="post" class="panel">
      <h3>بيانات الشحن</h3>
      <div class="form-group">
        <label>اسم العميل</label>
        <input type="text" name="customer_name" required value="<?php echo clean($customerInfo['name'] ?? ''); ?>">
      </div>
      <div class="form-group">
        <label>رقم الجوال</label>
        <input type="text" name="customer_phone" required value="<?php echo clean($customerInfo['phone'] ?? ''); ?>">
      </div>
      <div class="form-group">
        <label>العنوان بالتفصيل</label>
        <textarea name="address" rows="3" required><?php echo clean($customerInfo['address'] ?? ''); ?></textarea>
      </div>
      <div class="form-group">
        <label>طريقة الدفع</label>
        <select name="payment_method">
          <option value="cod">الدفع عند الاستلام</option>
          <option value="demo_pay">دفع تجريبي (بدون بوابة دفع حقيقية)</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-block">تأكيد الطلب</button>
    </form>

    <div class="panel">
      <h3>ملخص الطلب</h3>
      <?php foreach ($storeGroups as $storeId => $group): ?>
        <div style="margin-bottom:14px;padding-bottom:14px;border-bottom:1px solid var(--border);">
          <b style="font-size:0.9rem;color:var(--primary-dark);"><i class="fa-solid fa-store"></i> <?php echo clean($group['store_name']); ?></b>
          <?php foreach ($group['items'] as $item): ?>
            <div style="display:flex;justify-content:space-between;font-size:0.86rem;color:var(--text-muted);margin-top:6px;">
              <span><?php echo clean($item['product']['name']); ?> × <?php echo $item['quantity']; ?></span>
              <span><?php echo formatPrice($item['subtotal']); ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
      <div style="display:flex;justify-content:space-between;font-size:1.2rem;font-weight:800;">
        <span>الإجمالي الكلي</span><span class="price"><?php echo formatPrice($grandTotal); ?></span>
      </div>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
