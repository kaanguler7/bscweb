<?php
use App\Models\Product;
use App\Support\ProductImage;
use App\Support\ProductSeo;

$escapeCard = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
?>
<div class="shop-grid">
   <?php foreach ($products as $position => $card): ?>
      <?php
         $cardId = (int) $card['id'];
         $stocked = (int) $card['stock'] > 0;
         $cardTitle = ProductSeo::displayName($card);
         $price = (float) $card['price'];
      ?>
      <article class="shop-product-card">
         <a class="shop-product-link" href="index.php?route=product&amp;id=<?= $cardId ?>">
            <div class="shop-product-thumb">
               <img src="<?= $escapeCard(ProductImage::listingPath($card['image_path'] ?? null)) ?>" alt=""
                  loading="<?= $position < 2 ? 'eager' : 'lazy' ?>" decoding="async" width="320" height="220">
            </div>
            <div class="shop-product-info">
               <span class="shop-stock<?= !$stocked ? ' sold-out' : '' ?>"><?= $stocked ? 'Stokta' : 'Stokta yok' ?></span>
               <div class="shop-product-name"><?= $escapeCard($cardTitle) ?></div>
               <div class="shop-product-price">
                  <?= $price > 0 ? Product::priceWithKdvFormatted($price) : 'Fiyat sor' ?>
                  <?php if ($price > 0): ?><small>KDV dahil</small><?php endif; ?>
               </div>
            </div>
         </a>
         <?php if ($loggedUser !== null): ?>
            <?php $isFavorite = in_array($cardId, $favoriteIds ?? [], true); ?>
            <form method="post" action="index.php?route=wishlist/toggle" class="shop-fav-form js-wishlist-toggle" data-product-id="<?= $cardId ?>">
               <input type="hidden" name="_csrf" value="<?= $escapeCard($csrfToken) ?>">
               <input type="hidden" name="product_id" value="<?= $cardId ?>">
               <input type="hidden" name="return_to" value="index.php?route=<?= $currentRoute === 'home' ? 'home' : 'products' ?>">
               <button class="shop-fav-btn" type="submit" aria-label="<?= $escapeCard($cardTitle) ?> favori durumunu değiştir">
                  <i class="js-wishlist-icon <?= $isFavorite ? 'fas' : 'far' ?> fa-heart" aria-hidden="true"></i>
               </button>
            </form>
         <?php else: ?>
            <a class="shop-fav-btn shop-fav-form" href="index.php?route=auth/login" aria-label="<?= $escapeCard($cardTitle) ?> ürününü favorilere eklemek için giriş yap">
               <i class="far fa-heart" aria-hidden="true"></i>
            </a>
         <?php endif; ?>
      </article>
   <?php endforeach; ?>
</div>
