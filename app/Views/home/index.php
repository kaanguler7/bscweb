<?php
use App\Support\ProductSeo;
$escapeHome = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
?>
<div class="container home-store">
   <section class="home-intro">
      <div>
         <h1>TV yedek parçaları</h1>
         <p>Parça koduyla arayın, televizyon modelinizle karşılaştırın.</p>
         <a href="index.php?route=products">Tüm ürünleri incele &rarr;</a>
      </div>
      <ul class="home-terms">
         <li>17.00’ye kadar verilen siparişler aynı gün kargoya teslim edilir.</li>
         <li>Kargo ücretini alıcı teslimatta öder.</li>
         <li>İade süresi 14 gündür.</li>
      </ul>
   </section>
   <nav aria-label="Kategoriler" class="home-categories">
      <?php foreach ($categories as $category): ?>
         <a href="index.php?route=products&amp;category=<?= (int) $category['id'] ?>"><?= $escapeHome(ProductSeo::categoryLabel($category['name'])) ?></a>
      <?php endforeach; ?>
   </nav>
   <?php if ($products): ?>
      <section>
         <div class="home-section-title">
            <h2>Stoktaki parçalar</h2>
            <a href="index.php?route=products&amp;in_stock=1">Tümünü gör &rarr;</a>
         </div>
         <?php require __DIR__ . '/../product/cards.php'; ?>
      </section>
   <?php endif; ?>
   <?php if ($directory): ?>
      <section class="home-directory">
         <h2>Markaya göre parça kodları</h2>
         <p>Kartın üzerindeki kodu ve TV modelini karşılaştırmak için markayı seçin.</p>
         <?php foreach ($directory as $brand => $group): ?>
            <details>
               <summary><?= $escapeHome((string) $brand) ?> (<?= count($group) ?>)</summary>
               <ul>
                  <?php foreach ($group as $part): ?>
                     <li><a href="index.php?route=product&amp;id=<?= (int) $part['id'] ?>"><?= $escapeHome(ProductSeo::displayName($part)) ?><?= (int) $part['stock'] < 1 ? ' (Stokta yok)' : '' ?></a></li>
                  <?php endforeach; ?>
               </ul>
            </details>
         <?php endforeach; ?>
         <a href="index.php?route=products" class="d-inline-block mt-3">Tüm ürünleri incele &rarr;</a>
      </section>
   <?php endif; ?>
</div>
