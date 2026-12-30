(() => {
   const filters = document.querySelector('.shop-filters');
   if (!filters) return;
   const desktop = window.matchMedia('(min-width: 1200px)');
   filters.open = desktop.matches;
   desktop.addEventListener('change', event => { filters.open = event.matches; });
})();
