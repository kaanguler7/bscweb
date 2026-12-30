<?php use App\Models\Product; ?>
<section class="order-history pt-60 pb-80">
   <div class="container">
      <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-25">
         <h1 class="h3 mb-0">Siparişlerim</h1>
         <div class="text-muted">Hoş geldiniz, <?= htmlspecialchars((string) $user['full_name'], ENT_QUOTES, 'UTF-8') ?></div>
      </div>

      <?php if ($orders === []): ?>
         <div class="card">
            <div class="card-body">
               <p class="mb-0">Henüz siparişiniz bulunmuyor.</p>
            </div>
         </div>
      <?php else: ?>
         <?php foreach ($orders as $order): ?>
            <?php
               $status = (string) ($order['status'] ?? '');
               $badgeClass = 'bg-secondary';
               $badgeText = 'Bilinmiyor';
               if ($status === 'pending_payment') { $badgeClass = 'bg-warning text-dark'; $badgeText = 'Ödeme Bekleniyor'; }
               if ($status === 'payment_notified') { $badgeClass = 'bg-info text-dark'; $badgeText = 'Ödeme Bildirildi'; }
               if ($status === 'payment_rejected') { $badgeClass = 'bg-danger'; $badgeText = 'Ödeme Reddedildi'; }
               if ($status === 'paid') { $badgeClass = 'bg-success'; $badgeText = 'Ödendi'; }
            ?>
            <div class="card mb-20">
               <div class="card-body">
                  <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-2">
                     <h2 class="h5 mb-0">Sipariş #<?= (int) $order['id'] ?></h2>
                     <span class="badge <?= $badgeClass ?>"><?= $badgeText ?></span>
                  </div>
                  <div class="text-muted mb-2" style="font-size:14px;">
                     Tarih: <?= htmlspecialchars((string) $order['created_at'], ENT_QUOTES, 'UTF-8') ?>
                     &middot;
                     E-posta: <?= htmlspecialchars((string) ($order['customer_email'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                  </div>
                  <?php if (!empty($order['delivery_address'])): ?>
                     <details class="order-delivery">
                        <summary>Teslimat bilgileri</summary>
                        <p class="mb-1"><?= htmlspecialchars((string) $order['delivery_address'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="mb-1"><?= htmlspecialchars((string) ($order['delivery_phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                     </details>
                  <?php endif; ?>
                  <div>
                     <table class="table cart-lines" aria-label="Sipariş #<?= (int) $order['id'] ?> ürünleri">
                        <thead>
                           <tr>
                              <th scope="col">Ürün</th>
                              <th scope="col">Parça kodu</th>
                              <th scope="col">Adet</th>
                              <th scope="col">Birim fiyat</th>
                              <th scope="col">Tutar</th>
                           </tr>
                        </thead>
                        <tbody>
                           <?php foreach ($order['items'] as $item): ?>
                              <tr>
                                 <td><?= htmlspecialchars((string) $item['product_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                 <td data-label="Parça kodu"><?= htmlspecialchars((string) ($item['part_code'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                 <td data-label="Adet"><?= (int) $item['quantity'] ?></td>
                                 <td data-label="Birim fiyat"><?= Product::priceWithKdvFormatted((float) $item['unit_price']) ?></td>
                                 <td data-label="Tutar"><?= Product::priceWithKdvFormatted((float) $item['line_total']) ?></td>
                              </tr>
                           <?php endforeach; ?>
                        </tbody>
                     </table>
                  </div>
                  <div class="text-end"><strong>KDV dahil ürün toplamı <?= Product::priceWithKdvFormatted((float) $order['total']) ?></strong></div>
                  <?php if (in_array($status, ['pending_payment', 'payment_rejected'], true)): ?>
                     <a class="btn btn-dark mt-3" href="index.php?route=cart&amp;order_id=<?= (int) $order['id'] ?>#odeme">Ödemeye dön</a>
                  <?php endif; ?>
               </div>
            </div>
         <?php endforeach; ?>
      <?php endif; ?>
   </div>
</section>
