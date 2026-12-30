<?php
use App\Support\ProductSeo;

$escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
$hasQuery = (string) $query !== '';
$pageNumber = (int) $pagination['page'];
$pageCount = (int) $pagination['totalPages'];
$activeFilters = count($selectedBrands) + (int) $inStockOnly + (int) ($selectedCategory !== null);
$resetUrl = 'index.php?route=products' . ($hasQuery ? '&q=' . urlencode($query) : '');
$pageUrl = static function (int $page) use ($query, $selectedCategory, $selectedBrands, $inStockOnly): string {
    $params = ['route' => 'products'];
    if ($selectedCategory !== null) $params['category'] = $selectedCategory;
    if ($page > 1) $params['page'] = $page;
    if ((string) $query !== '') $params['q'] = $query;
    if ($selectedBrands) $params['brands'] = $selectedBrands;
    if ($inStockOnly) $params['in_stock'] = 1;
    return 'index.php?' . http_build_query($params);
};
?>
<section class="container shop-area">
   <nav class="shop-path" aria-label="Sayfa konumu">
      <a href="./">Ana sayfa</a>
      <?php if ($categoryBreadcrumb || $hasQuery || $pageNumber > 1): ?>
         / <a href="index.php?route=products">Ürünler</a>
      <?php endif; ?>
      <?php foreach ($categoryBreadcrumb as $crumb): ?>
         / <a href="index.php?route=products&amp;category=<?= (int) $crumb['id'] ?>"><?= $escape($crumb['name']) ?></a>
      <?php endforeach; ?>
   </nav>
   <h1><?= $escape($listingHeading) ?></h1>
   <?php if (!$hasQuery && $pageNumber === 1): ?>
      <p class="shop-intro"><?= $escape($categoryIntro) ?></p>
   <?php endif; ?>

   <div class="shop-layout">
      <details class="shop-filters">
         <summary>Filtreler<?= $activeFilters ? ' (' . $activeFilters . ')' : '' ?></summary>
         <form id="shop-filter-form" method="get" action="index.php">
            <input type="hidden" name="route" value="products">
            <?php if ($hasQuery): ?>
               <input type="hidden" name="q" value="<?= $escape($query) ?>">
            <?php endif; ?>
            <label for="shop-category">Kategori</label>
            <select id="shop-category" class="form-select" name="category">
               <option value="">Tüm kategoriler</option>
               <?php foreach ($categories as $category): ?>
                  <option value="<?= (int) $category['id'] ?>" <?= $selectedCategory === (int) $category['id'] ? 'selected' : '' ?>>
                     <?= $escape(ProductSeo::categoryLabel($category['name'])) ?>
                  </option>
               <?php endforeach; ?>
            </select>
            <label class="brand-item">
               <input type="checkbox" name="in_stock" value="1" <?= $inStockOnly ? 'checked' : '' ?>>
               Yalnızca stoktakiler
            </label>
            <?php if ($brandFacets): ?>
               <fieldset>
                  <legend>Marka</legend>
                  <div class="brand-list">
                     <?php foreach ($brandFacets as $facet): ?>
                        <?php $brand = (string) $facet['brand']; ?>
                        <label class="brand-item">
                           <input type="checkbox" name="brands[]" value="<?= $escape($brand) ?>" <?= in_array($brand, $selectedBrands, true) ? 'checked' : '' ?>>
                           <span><?= $escape($brand) ?> (<?= (int) $facet['count'] ?>)</span>
                        </label>
                     <?php endforeach; ?>
                  </div>
               </fieldset>
            <?php endif; ?>
            <button class="btn btn-dark w-100" type="submit">Filtreleri uygula</button>
         </form>
      </details>
      <div class="shop-results">
         <div class="shop-count">
            <span><?= (int) $pagination['total'] ?> ürün<?= $pageCount > 1 ? ' · Sayfa ' . $pageNumber . '/' . $pageCount : '' ?></span>
            <?php if ($activeFilters): ?><a href="<?= $escape($resetUrl) ?>">Filtreleri temizle</a><?php endif; ?>
         </div>
         <?php if (!$products): ?>
            <h2 class="h5">Eşleşen ürün bulunamadı</h2>
            <p>Kart etiketindeki kodu tek başına arayın veya TV modelini deneyin.</p>
            <a class="btn btn-outline-dark" href="index.php?route=products">Tüm ürünler</a>
            <a class="btn btn-dark" href="index.php?route=contact">Parça sor</a>
         <?php else: ?>
            <?php require __DIR__ . '/cards.php'; ?>
         <?php endif; ?>
         <?php if ($pageCount > 1): ?>
            <nav class="shop-pages" aria-label="Ürün sayfaları">
               <?php if ($pageNumber > 1): ?>
                  <a href="<?= $escape($pageUrl($pageNumber - 1)) ?>" aria-label="Önceki sayfa">&laquo;</a>
               <?php endif; ?>
               <?php for ($i = max(1, $pageNumber - 2); $i <= min($pageCount, $pageNumber + 2); $i++): ?>
                  <?php if ($i === $pageNumber): ?>
                     <span aria-current="page"><?= $i ?></span>
                  <?php else: ?>
                     <a href="<?= $escape($pageUrl($i)) ?>"><?= $i ?></a>
                  <?php endif; ?>
               <?php endfor; ?>
               <?php if ($pageNumber < $pageCount): ?>
                  <a href="<?= $escape($pageUrl($pageNumber + 1)) ?>" aria-label="Sonraki sayfa">&raquo;</a>
               <?php endif; ?>
            </nav>
         <?php endif; ?>
      </div>
   </div>
</section>
