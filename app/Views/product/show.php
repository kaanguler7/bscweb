<?php
use App\Models\Product;

$image = trim((string) ($product['image_path'] ?? '')) ?: 'assets/img/product/home-one/product-1.jpg';
$userId = \App\Core\UserAuth::id();
$partCodeValue = trim((string) ($product['part_code'] ?? ''));
$displayNameValue = trim((string) ($displayName ?? $product['name'] ?? ''));
$stock = (int) ($product['stock'] ?? 0);
$price = (float) ($product['price'] ?? 0);
$isPurchasable = $stock > 0 && $price > 0;
$technicalRows = array_filter(
   $product['technical_rows'] ?? [],
   static fn(array $row): bool => trim((string) $row['value']) !== ''
);
$extraCodes = array_diff($seoCodes ?? [], [$partCodeValue, $product['model'] ?? '']);
$partReference = $partCodeValue !== ''
   ? trim(implode(' ', [$partCodeValue, $product['brand'] ?? '', $product['model'] ?? '']))
   : $displayNameValue;
if ($stock <= 0) {
   $supportLabel = 'WhatsApp’tan tedarik sor';
   $supportQuestion = 'Bu parça yeniden temin edilebilir mi?';
} elseif ($price <= 0) {
   $supportLabel = 'WhatsApp’tan fiyat sor';
   $supportQuestion = 'Bu parçanın KDV dahil fiyatını öğrenebilir miyim?';
} else {
   $supportLabel = 'WhatsApp’tan uyum sor';
   $supportQuestion = 'Bu parçanın televizyonuma uygunluğunu kontrol edebilir misiniz?';
}
$supportMessage = "Merhaba, {$partReference} için bilgi almak istiyorum. {$supportQuestion}\n{$canonicalUrl}";
$supportUrl = 'https://wa.me/905359714587?text=' . rawurlencode($supportMessage);
?>
<section class="shop-details-area">
   <div class="container">
      <div class="detail-overview">
         <h1 class="detail-title"><?= htmlspecialchars($displayNameValue, ENT_QUOTES, 'UTF-8') ?></h1>
         <a class="detail-image-wrap" href="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" aria-label="Ürün fotoğrafını büyüt">
            <img class="detail-image-zoom-target" src="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($displayNameValue, ENT_QUOTES, 'UTF-8') ?>" fetchpriority="high" decoding="async">
            <span class="detail-image-hint"><i class="fas fa-search-plus" aria-hidden="true"></i> Büyüt</span>
         </a>
         <dialog class="detail-photo-modal" aria-label="Ürün fotoğrafı">
            <div class="detail-photo-toolbar">
               <button type="button" class="detail-photo-zoom" aria-pressed="false">Yakınlaştır</button>
               <form method="dialog"><button type="submit" autofocus>Kapat</button></form>
            </div>
            <div class="detail-photo-scroll" tabindex="0" role="region" aria-label="Fotoğraf ayrıntıları"></div>
         </dialog>

         <div class="detail-summary">
            <div class="detail-offer">
               <div class="detail-price"><?= $price > 0 ? Product::priceWithKdvFormatted($price) : 'Fiyat sor' ?></div>
               <?php if ($stock > 0): ?>
                  <span class="detail-stock">Stokta <?= $stock ?> adet</span>
               <?php else: ?>
                  <span class="detail-stock is-empty">Stokta yok</span>
               <?php endif; ?>
            </div>
            <?php if ($price > 0): ?>
               <div class="detail-kdv-note">KDV dahil (<?= Product::priceFormatted($price) ?> + <?= Product::kdvFormatted($price) ?> KDV)</div>
            <?php endif; ?>

            <div class="detail-actions">
               <?php if ($isPurchasable): ?>
                  <form class="detail-cart" method="post" action="index.php?route=cart/add">
                     <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                     <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                     <input type="number" class="form-control" name="quantity" aria-label="Adet" min="1" max="<?= $stock ?>" value="1" required>
                     <button class="tp-btn" type="submit">Sepete Ekle</button>
                  </form>
               <?php endif; ?>
               <a class="detail-support" data-product="<?= (int) $product['id'] ?>" href="<?= htmlspecialchars($supportUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                  <i class="fab fa-whatsapp" aria-hidden="true"></i><?= $supportLabel ?>
               </a>
               <?php if ($userId !== null): ?>
                  <form method="post" action="index.php?route=wishlist/toggle" class="js-wishlist-toggle" data-product-id="<?= (int) $product['id'] ?>">
                     <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                     <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                     <input type="hidden" name="return_to" value="index.php?route=product&amp;id=<?= (int) $product['id'] ?>">
                     <button class="detail-fav-btn" type="submit" aria-label="Favori">
                        <i class="js-wishlist-icon <?= !empty($isFavorite) ? 'fas' : 'far' ?> fa-heart" aria-hidden="true"></i>
                     </button>
                  </form>
               <?php else: ?>
                  <a class="detail-fav-btn" href="index.php?route=auth/login" aria-label="Favorilere eklemek için giriş yap">
                     <i class="far fa-heart" aria-hidden="true"></i>
                  </a>
               <?php endif; ?>
            </div>

            <?php require __DIR__ . '/../layouts/terms.php'; ?>
            <dl class="detail-info">
               <?php if ($partCodeValue !== ''): ?>
                  <dt>Parça kodu</dt><dd><code><?= htmlspecialchars($partCodeValue, ENT_QUOTES, 'UTF-8') ?></code></dd>
               <?php endif; ?>
               <?php if (!empty($product['brand'])): ?>
                  <dt>Marka</dt><dd><?= htmlspecialchars((string) $product['brand'], ENT_QUOTES, 'UTF-8') ?></dd>
               <?php endif; ?>
               <?php if (!empty($product['model'])): ?>
                  <dt>Model</dt><dd><?= htmlspecialchars((string) $product['model'], ENT_QUOTES, 'UTF-8') ?></dd>
               <?php endif; ?>
               <?php if (!empty($product['category_id']) && !empty($product['category_name'])): ?>
                  <dt>Kategori</dt><dd><a href="index.php?route=products&amp;category=<?= (int) $product['category_id'] ?>"><?= htmlspecialchars((string) $product['category_name'], ENT_QUOTES, 'UTF-8') ?></a></dd>
               <?php endif; ?>
               <?php if ($extraCodes !== []): ?>
                  <dt>Diğer kodlar</dt>
                  <dd><?= htmlspecialchars(implode(' · ', array_slice($extraCodes, 0, 12)), ENT_QUOTES, 'UTF-8') ?></dd>
               <?php endif; ?>
            </dl>
         </div>
      </div>

      <?php if (trim((string) ($product['description'] ?? '')) !== '' || $technicalRows !== []): ?>
         <div class="spec-wrap">
            <?php if (trim((string) ($product['description'] ?? '')) !== ''): ?>
               <section aria-labelledby="product-description-heading">
                  <h2 id="product-description-heading">Ürün açıklaması</h2>
                  <p><?= nl2br(htmlspecialchars((string) $product['description'], ENT_QUOTES, 'UTF-8')) ?></p>
               </section>
            <?php endif; ?>
            <?php if ($technicalRows !== []): ?>
               <table class="spec-table">
                  <caption>Ürün bilgisi</caption>
                  <tbody>
                     <?php foreach ($technicalRows as $row): ?>
                        <tr>
                           <th scope="row"><?= htmlspecialchars((string) $row['label'], ENT_QUOTES, 'UTF-8') ?></th>
                           <td><?= htmlspecialchars((string) $row['value'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                     <?php endforeach; ?>
                  </tbody>
               </table>
            <?php endif; ?>
         </div>
      <?php endif; ?>
      <?php require __DIR__ . '/related.php'; ?>
   </div>
</section>
