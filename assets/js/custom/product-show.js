(function () {
   const link = document.querySelector('.detail-image-wrap');
   const dialog = document.querySelector('.detail-photo-modal');
   if (!link || !dialog || typeof dialog.showModal !== 'function') return;

   const viewer = dialog.querySelector('.detail-photo-scroll');
   const zoom = dialog.querySelector('.detail-photo-zoom');
   const photo = link.querySelector('img');
   if (!viewer || !zoom || !photo) return;

   function magnify(active) {
      viewer.classList.toggle('is-enlarged', active);
      zoom.setAttribute('aria-pressed', String(active));
      zoom.textContent = active ? 'Küçült' : 'Yakınlaştır';
      viewer.scrollLeft = (viewer.scrollWidth - viewer.clientWidth) / 2;
      viewer.scrollTop = (viewer.scrollHeight - viewer.clientHeight) / 2;
   }

   link.setAttribute('aria-haspopup', 'dialog');
   link.addEventListener('click', function (event) {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      if (!viewer.firstElementChild) {
         const expanded = new Image();
         expanded.alt = photo.alt;
         expanded.src = link.href;
         viewer.appendChild(expanded);
      }
      dialog.showModal();
      magnify(false);
   });

   zoom.addEventListener('click', function () {
      magnify(!viewer.classList.contains('is-enlarged'));
   });
})();
