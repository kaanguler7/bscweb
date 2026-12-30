<?php
use App\Support\ProductSeo;

$escapeProductText = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<?php if (!empty($productTrail)): ?>
<nav class="mt-4 mb-3" aria-label="Ürün konumu">
   <ol class="breadcrumb d-flex flex-wrap gap-2 mb-0" itemscope itemtype="https://schema.org/BreadcrumbList">
      <?php foreach ($productTrail as $position => $crumb): ?>
         <li class="breadcrumb-item text-break" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
            <?php if (isset($crumb['url'])): ?>
               <a class="text-decoration-underline" itemprop="item" href="<?= $escapeProductText($crumb['url']) ?>"><span itemprop="name"><?= $escapeProductText($crumb['name']) ?></span></a>
            <?php else: ?>
               <span aria-current="page" itemprop="name"><?= $escapeProductText($crumb['name']) ?></span>
            <?php endif; ?>
            <meta itemprop="position" content="<?= $position + 1 ?>">
         </li>
      <?php endforeach; ?>
   </ol>
</nav>
<?php endif; ?>

<?php if (!empty($relatedProducts)): ?>
<section class="mt-4" aria-labelledby="related-parts-heading">
   <h2 class="h5" id="related-parts-heading">Aynı model veya parça koduyla listelenen ürünler</h2>
   <p>Bu parçalar farklı görevlerde kullanılabilir. Siparişten önce parça numarasını ve bağlantılarını karşılaştırın.</p>
   <ul class="row g-3 list-unstyled">
      <?php foreach ($relatedProducts as $related): ?>
         <li class="col-md-6 col-lg-4">
            <a class="d-block h-100 p-3 border rounded text-break" href="index.php?route=product&amp;id=<?= (int) $related['id'] ?>">
               <small class="d-block text-muted"><?= !empty($related['same_code']) ? 'Aynı parça kodu' : 'Aynı TV modeli' ?></small>
               <strong class="text-decoration-underline"><?= $escapeProductText(ProductSeo::displayName($related)) ?></strong>
            </a>
         </li>
      <?php endforeach; ?>
   </ul>
</section>
<?php endif; ?>
<?php if (!empty($product['id']) && ProductSeo::sku($product) !== ($product['part_code'] ?? '')): ?>
<p class="mt-3 small text-muted">Mağaza kodu: <?= $escapeProductText(ProductSeo::sku($product)) ?></p>
<?php endif; ?>
