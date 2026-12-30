<?php
use App\Models\Product;
use App\Support\OrderDelivery;
use App\Support\ProductSeo;
?>
<section class="cart-area pt-60 pb-80">
   <div class="container">
      <h1 class="h3 mb-3"><?= !$items && !empty($paymentOrder) ? 'Sipariş ödemesi' : 'Sepetim' ?></h1>
      <?php if (!$items && empty($paymentOrder)): ?>
         <p>Sepetiniz boş. <a href="index.php?route=products">Ürünlere dön</a></p>
      <?php elseif ($items): ?>
         <div class="mb-3">
            <table class="table cart-lines" aria-label="Sepetinizdeki ürünler">
               <thead>
                  <tr>
                     <th scope="col">Ürün</th>
                     <th scope="col">Parça kodu</th>
                     <th scope="col">Birim fiyat</th>
                     <th scope="col">Adet</th>
                     <th scope="col">Tutar</th>
                     <th scope="col"><span class="visually-hidden">İşlem</span></th>
                  </tr>
               </thead>
               <tbody>
                  <?php foreach ($items as $item): ?>
                     <?php $itemLabel = htmlspecialchars(ProductSeo::displayName($item['product']), ENT_QUOTES, 'UTF-8'); ?>
                     <tr>
                        <td><a href="index.php?route=product&amp;id=<?= (int) $item['product']['id'] ?>"><?= $itemLabel ?></a></td>
                        <td data-label="Parça kodu"><?= htmlspecialchars((string) ($item['product']['part_code'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td data-label="Birim fiyat">
                           <span><?= Product::priceWithKdvFormatted((float) $item['product']['price']) ?>
                           <br><small class="text-muted"><?= Product::priceFormatted((float) $item['product']['price']) ?> + KDV</small></span>
                        </td>
                        <td data-label="Adet">
                           <form method="post" action="index.php?route=cart/update" class="cart-quantity">
                              <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                              <input type="hidden" name="product_id" value="<?= (int) $item['product']['id'] ?>">
                              <input type="number" inputmode="numeric" min="0" aria-label="Adet, <?= $itemLabel ?>" max="<?= (int) $item['product']['stock'] ?>" class="form-control" name="quantity" value="<?= (int) $item['quantity'] ?>" required>
                              <button class="btn btn-sm btn-outline-primary" type="submit" aria-label="Güncelle, <?= $itemLabel ?>">Güncelle</button>
                           </form>
                        </td>
                        <td data-label="Tutar"><strong><?= Product::priceWithKdvFormatted((float) $item['lineTotal']) ?></strong></td>
                        <td class="cart-remove">
                           <form method="post" action="index.php?route=cart/remove">
                              <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                              <input type="hidden" name="product_id" value="<?= (int) $item['product']['id'] ?>">
                              <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Sil, <?= $itemLabel ?>">Sil</button>
                           </form>
                        </td>
                     </tr>
                  <?php endforeach; ?>
               </tbody>
            </table>
         </div>

         <div class="row g-3">
            <div class="col-lg-6 order-lg-last text-lg-end">
               <h2 class="h4">KDV dahil ürün toplamı <strong><?= Product::priceWithKdvFormatted((float) $total) ?></strong></h2>
               <p class="text-muted small">Ara toplam <?= Product::priceFormatted((float) $total) ?> + KDV <?= Product::kdvFormatted((float) $total) ?></p>
               <?php require __DIR__ . '/../layouts/terms.php'; ?>
            </div>
            <div class="col-lg-6">
               <?php if (empty($loggedUser)): ?>
                  <?php
                     $inquiry = ['Merhaba, sepetimdeki ürünlerin stok durumu ve kargo ücreti hakkında bilgi alabilir miyim?'];
                     foreach ($items as $item) {
                         $inquiry[] = sprintf('#%d %s (%d adet)', (int) $item['product']['id'],
                             ProductSeo::primaryCode($item['product']), (int) $item['quantity']);
                     }
                  ?>
                  <h2 class="h5">Sipariş vermek için giriş yapın</h2>
                  <div class="d-flex flex-wrap gap-2">
                     <a class="btn btn-dark" href="index.php?route=auth/login&amp;next=cart">Giriş Yap</a>
                     <a class="btn btn-outline-secondary" href="index.php?route=auth/register&amp;next=cart">Kayıt Ol</a>
                  </div>
                  <p class="text-muted small mt-2">Giriş yaptıktan sonra sepetinize döneceksiniz.</p>
                  <a class="btn cart-inquiry" href="https://wa.me/905359714587?text=<?= rawurlencode(implode("\n", $inquiry)) ?>" target="_blank" rel="noopener noreferrer nofollow">
                     <i class="fab fa-whatsapp" aria-hidden="true"></i> Üye olmadan WhatsApp’tan sor
                  </a>
                  <p class="text-muted small mt-2 mb-0">WhatsApp’ta ürün kodları ve adetleriyle bir mesaj taslağı açılır. Bu işlem sipariş oluşturmaz.</p>
               <?php else: ?>
                  <?php $errors = $delivery->errors ?? []; ?>
                  <h2 class="h5">Teslimat bilgileri</h2>
                  <p>Sipariş veren kişi <strong><?= htmlspecialchars((string) $loggedUser['full_name'], ENT_QUOTES, 'UTF-8') ?></strong></p>
                  <form method="post" action="index.php?route=cart/checkout" class="cart-checkout">
                     <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                     <div>
                        <label class="form-label" for="delivery-phone">Telefon numarası</label>
                        <input id="delivery-phone" class="form-control" type="tel" name="delivery_phone" required
                               autocomplete="shipping tel" maxlength="<?= OrderDelivery::MAX_PHONE_INPUT ?>" placeholder="05XX XXX XX XX"
                               value="<?= htmlspecialchars($delivery->phone ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                               <?= isset($errors['phone']) ? 'aria-invalid="true" aria-describedby="phone-error" autofocus' : '' ?>>
                        <?php if (isset($errors['phone'])): ?>
                           <p class="small mb-0 text-danger" id="phone-error"><?= htmlspecialchars($errors['phone'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                     </div>
                     <div>
                        <label class="form-label" for="delivery-address">Teslimat adresi</label>
                        <p class="small mb-1 text-muted" id="address-help">Mahalle, sokak, bina ve daire numarası ile ilçe ve ili yazın.</p>
                        <textarea id="delivery-address" class="form-control" name="delivery_address" rows="3" required
                                  autocomplete="shipping street-address" minlength="<?= OrderDelivery::MIN_ADDRESS ?>" maxlength="<?= OrderDelivery::MAX_ADDRESS ?>"
                                  aria-describedby="address-help<?= isset($errors['address']) ? ' address-error' : '' ?>"
                                  <?= isset($errors['address']) ? 'aria-invalid="true"' : '' ?>
                                  <?= array_key_first($errors) === 'address' ? 'autofocus' : '' ?>><?= htmlspecialchars($delivery->address ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                        <?php if (isset($errors['address'])): ?>
                           <p class="small mb-0 text-danger" id="address-error"><?= htmlspecialchars($errors['address'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                     </div>
                     <button class="tp-btn" type="submit">Siparişi Oluştur</button>
                  </form>
               <?php endif; ?>
            </div>
         </div>
      <?php endif; ?>

      <?php if (!empty($paymentOrder)): ?>
         <?php
            $orderStatus = (string) ($paymentOrder['status'] ?? '');
            $statusClass = 'secondary';
            $statusText = 'Bilinmiyor';
            if ($orderStatus === 'pending_payment') { $statusClass = 'warning text-dark'; $statusText = 'Ödeme Bekleniyor'; }
            if ($orderStatus === 'payment_notified') { $statusClass = 'info text-dark'; $statusText = 'Ödeme Bildirildi'; }
            if ($orderStatus === 'payment_rejected') { $statusClass = 'danger'; $statusText = 'Ödeme Reddedildi'; }
            if ($orderStatus === 'paid') { $statusClass = 'success'; $statusText = 'Ödeme Onaylandı'; }
            $needsPayment = in_array($orderStatus, ['pending_payment', 'payment_rejected'], true);
         ?>
         <div class="card mt-40" id="odeme">
            <div class="card-body">
               <h2 class="h4 mb-15">Havale / EFT ödeme bilgisi</h2>
               <p class="mb-2">
                  Sipariş No:
                  <strong>#<?= (int) $paymentOrder['id'] ?></strong>
                  <span class="badge bg-<?= $statusClass ?> ms-2"><?= $statusText ?></span>
               </p>
               <p class="mb-2">Tutar: <strong><?= Product::priceFormatted((float) $paymentOrder['total']) ?> + KDV</strong></p>
               <p class="mb-2">KDV dahil ürün toplamı <strong><?= Product::priceWithKdvFormatted((float) $paymentOrder['total']) ?></strong></p>
               <?php if (!empty($loggedUser) && !empty($paymentOrder['delivery_address'])): ?>
                  <details class="order-delivery">
                     <summary>Teslimat bilgileri</summary>
                     <p class="mb-1"><?= htmlspecialchars((string) $paymentOrder['delivery_address'], ENT_QUOTES, 'UTF-8') ?></p>
                     <p class="mb-1"><?= htmlspecialchars((string) ($paymentOrder['delivery_phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                  </details>
               <?php endif; ?>
               <?php if ($needsPayment): ?>
               <hr>
               <p class="mb-1"><strong>Banka:</strong> <?= htmlspecialchars((string) ($paymentConfig['bank_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></p>
               <p class="mb-1"><strong>Hesap Adı:</strong> <?= htmlspecialchars((string) ($paymentConfig['account_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></p>
               <p class="mb-1">
                  <strong>IBAN:</strong>
                  <code class="cart-iban">
                     <?= htmlspecialchars((string) ($paymentConfig['iban'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                  </code>
               </p>
               <div class="alert alert-warning mt-2 mb-0">
                  Havale veya EFT açıklamasına sipariş numaranızı <strong><?= (int) $paymentOrder['id'] ?></strong> olarak yazın.
               </div>
               <?php elseif (!empty($loggedUser)): ?>
                  <a class="btn btn-dark" href="index.php?route=account/orders">Siparişlerime dön</a>
               <?php endif; ?>
            </div>
         </div>

         <?php if ($needsPayment && !empty($loggedUser)): ?>
         <div class="card mt-20">
            <div class="card-body">
               <h2 class="h5 mb-15">Ödeme bildirimi</h2>
               <form method="post" action="index.php?route=cart/payment-notify" enctype="multipart/form-data">
                  <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="order_id" value="<?= (int) $paymentOrder['id'] ?>">
                  <div class="row g-3">
                     <div class="col-md-6">
                        <label class="form-label" for="payment-name">Ad soyad</label>
                        <input id="payment-name" class="form-control" type="text" autocomplete="name" name="customer_name" value="<?= htmlspecialchars((string) ($paymentOrder['customer_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                     </div>
                     <div class="col-md-6">
                        <label class="form-label" for="payment-proof">Dekont (isteğe bağlı)</label>
                        <input id="payment-proof" class="form-control" type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.webp,.pdf">
                     </div>
                     <div class="col-12">
                        <label class="form-label" for="payment-note">Not (isteğe bağlı)</label>
                        <textarea id="payment-note" class="form-control" name="payment_note" rows="3"><?= htmlspecialchars((string) ($paymentOrder['payment_note'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                     </div>
                  </div>
                  <div class="mt-15">
                     <button class="tp-btn" type="submit">Ödeme Yaptım</button>
                  </div>
               </form>
            </div>
         </div>
         <?php endif; ?>
         <?php if ($orderStatus !== 'paid' && empty($loggedUser)): ?>
         <div class="alert alert-warning mt-20 mb-0">
            Ödeme bildirimi göndermek için giriş yapmalısınız.
         </div>
         <?php endif; ?>
      <?php endif; ?>
   </div>
</section>
