<?php if (!empty($shopMetrics)): ?>
<details class="card p-3 mb-4">
   <summary class="fw-bold">Son 28 günde ürün görüntüleme ve satışlar</summary>
   <p class="mt-3">
      Sonuçsuz arama sayısı <strong><?= (int) $shopMetrics[0]['no_results'] ?></strong>.
      Misafir sepetinde WhatsApp tıklaması <strong><?= (int) $shopMetrics[0]['whatsapp_click'] ?></strong>.
      Ürün satırlarında olay sayıları gösterilir. Bir kişi birden çok işlem yapabilir.
   </p>
   <div class="table-responsive">
      <table class="table table-sm">
         <thead><tr>
            <th>İlan</th><th>Parça kodu</th><th>Görüntüleme</th><th>Sepete ekleme</th>
            <th>WhatsApp tıklaması</th><th>Sipariş oluşturma</th><th>Ödemesi onaylanan</th>
         </tr></thead>
         <tbody>
            <?php foreach ($shopMetrics as $metric): ?>
               <?php if ((int) $metric['product_id'] === 0) continue; ?>
               <tr>
                  <td><a href="index.php?route=product&amp;id=<?= (int) $metric['product_id'] ?>">#<?= (int) $metric['product_id'] ?></a></td>
                  <td><?= htmlspecialchars((string) $metric['part_code'], ENT_QUOTES, 'UTF-8') ?></td>
                  <?php foreach (['view_item', 'add_to_cart', 'whatsapp_click', 'begin_checkout', 'paid'] as $field): ?>
                     <td><?= (int) $metric[$field] ?></td>
                  <?php endforeach; ?>
               </tr>
            <?php endforeach; ?>
         </tbody>
      </table>
   </div>
   <small>İlk dört ölçüm yayından itibaren sayılır. Son sütun, bu ürünü içeren ve dönem içinde ödemesi onaylanan farklı siparişleri gösterir. Birden fazla ürün içeren bir sipariş birden fazla satırda görünebilir.</small>
</details>
<?php endif; ?>
