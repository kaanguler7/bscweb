</main>
<footer>
   <div class="footer-area black-bg py-4">
      <div class="container">
         <nav class="store-footer-links" aria-label="Alt menü">
            <a href="./">BSC Elektronik</a>
            <a href="index.php?route=products">TV yedek parçaları</a>
            <a href="index.php?route=about">Hakkımızda</a>
            <a href="index.php?route=contact">İletişim ve adres</a>
            <a href="tel:+902165739302">0216 573 93 02</a>
         </nav>
      </div>
   </div>
</footer>
<?php if (!in_array($currentRoute, ['product', 'cart', 'cart/checkout', 'account/orders'], true)): ?>
<a
   class="whatsapp-support-float"
   href="https://wa.me/905359714587"
   target="_blank"
   rel="noopener noreferrer"
   aria-label="WhatsApp Destek Hattı"
>
   <i class="fab fa-whatsapp" aria-hidden="true"></i>
   <span>WhatsApp Destek Hattı</span>
</a>
<?php endif; ?>
<script src="assets/js/custom/core-ui.js?v=20261230a"></script>
<script src="assets/js/custom/layout-search.js?v=20261230a"></script>
<script src="assets/js/custom/mobile-nav.js?v=20261230a"></script>
<?php if (in_array($currentRoute, ['product', 'cart', 'cart/checkout'], true)): ?>
<script src="assets/js/custom/support-click.js?v=20261230a"></script>
<?php endif; ?>
<?php if (!empty($loggedUser)): ?>
<script src="assets/js/custom/wishlist-toggle.js?v=20261230a"></script>
<?php endif; ?>
<?php
   $publicJsMap = [
      'products' => 'product-index.js',
      'product' => 'product-show.js',
   ];
?>
<?php if (isset($publicJsMap[$currentRoute])): ?>
<script src="assets/js/custom/<?= htmlspecialchars($publicJsMap[$currentRoute], ENT_QUOTES, 'UTF-8') ?>?v=20261230a"></script>
<?php endif; ?>
</body>
</html>
