(function () {
   var priceInput = document.getElementById('price-input');
   var wrap = document.getElementById('kdv-preview-wrap');
   var baseEl = document.getElementById('kdv-base');
   var amountEl = document.getElementById('kdv-amount');
   var totalEl = document.getElementById('kdv-total');

   if (!priceInput || !wrap) {
      return;
   }

   function formatTl(amount) {
      return amount.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ' TL';
   }

   function updateKdv() {
      var price = parseFloat(priceInput.value) || 0;
      if (price > 0) {
         wrap.style.display = '';
         var kdv = price * 0.20;
         var total = price + kdv;
         if (baseEl) {
            baseEl.textContent = formatTl(price);
         }
         if (amountEl) {
            amountEl.textContent = formatTl(kdv);
         }
         if (totalEl) {
            totalEl.textContent = formatTl(total);
         }
      } else {
         wrap.style.display = 'none';
      }
   }

   priceInput.addEventListener('input', updateKdv);
   updateKdv();

   var preview = document.getElementById('listing-preview');
   if (!preview || !priceInput.form) return;
   var form = priceInput.form;
   var fields = form.elements;
   function updatePreview() {
      var codes = fields.part_code.value.split(/[,;|]+/).map(function (s) { return s.trim(); }).filter(Boolean);
      var primary = codes.shift() || '';
      var category = fields.category_id.selectedOptions[0];
      var title = [primary, fields.brand.value, fields.model.value.trim(), category && category.dataset.label].filter(Boolean);
      var parts = [];
      if (title.length) parts.push(title.join(' '));
      if (codes.length) parts.push('Ek kodlar · ' + codes.join(', '));
      var text = fields.description.value.trim();
      if (!text) parts.push('Açıklama boş. Kayıtlı bilgilerden kısa bir metin hazırlanacak.');
      else if (text === fields.namedItem('name').value.trim()) parts.push('Açıklama ürün adıyla aynı. Bir etiket veya soket ayrıntısı ekleyin.');
      if (!fields.image.value && fields.image.required) parts.push('Fotoğraf seçilmedi.');
      preview.textContent = parts.join(' · ');
   }
   form.addEventListener('input', updatePreview);
   updatePreview();
})();
