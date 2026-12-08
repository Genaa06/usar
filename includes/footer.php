<?php if (!isset($basePath)) { $basePath = ''; } ?>
<footer>
  <div class="footer-inner">
    <div>
      <h4><i class="fa-solid fa-store"></i>  أُسَر </h4>
      <p style="color:#B8C9D4;font-size:0.88rem;max-width:320px;">
        منصة إلكترونية تجمع الأسر المنتجة في مكان واحد، وتمنح كل أسرة متجرها الخاص لإدارة منتجاتها ومبيعاتها بسهولة، وتساعد العملاء على اكتشاف منتجات مميزة صنعت بحب.
      </p>
    </div>
    <div>
      <h4>روابط سريعة</h4>
      <a href="<?php echo $basePath; ?>index.php">الرئيسية</a>
      <a href="<?php echo $basePath; ?>stores.php">الأسر المنتجة</a>
      <a href="<?php echo $basePath; ?>products.php">المنتجات</a>
      <a href="<?php echo $basePath; ?>cart.php">سلة المشتريات</a>
    </div>
    <div>
      <h4>حسابي</h4>
      <a href="<?php echo $basePath; ?>login.php">تسجيل الدخول</a>
      <a href="<?php echo $basePath; ?>register.php">إنشاء حساب</a>
    </div>
    <div>
      <h4>تواصل معنا</h4>
      <a href="#"><i class="fa-solid fa-phone"></i> 0500000000</a>
      <a href="#"><i class="fa-solid fa-envelope"></i> support@example.com</a>
    </div>
  </div>
  <div class="footer-bottom">
    مشروع أكاديمي &copy; <?php echo date('Y'); ?> أُسَر - جميع الحقوق محفوظة
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo $basePath; ?>assets/js/main.js"></script>
</body>
</html>
