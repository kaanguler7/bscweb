(() => {
   const link = document.querySelector('.detail-support, .cart-inquiry');
   const token = document.querySelector('meta[name="support-token"]');
   if (!link || !token || !navigator.sendBeacon) return;
   link.addEventListener('click', () => {
      const body = new URLSearchParams({ _csrf: token.content, product_id: link.dataset.product || '0' });
      navigator.sendBeacon('index.php?route=contact/whatsapp-click', body);
   });
})();
