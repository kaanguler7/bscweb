(function () {
   const input = document.getElementById('global-search-input');
   const resultsBox = document.getElementById('global-search-results');
   if (!input || !resultsBox) return;

   input.setAttribute('aria-controls', resultsBox.id);
   input.setAttribute('aria-expanded', 'false');
   let debounceTimer;
   let controller;

   function closeSuggestions() {
      clearTimeout(debounceTimer);
      if (controller) controller.abort();
      resultsBox.classList.remove('is-open');
      resultsBox.replaceChildren();
      input.setAttribute('aria-expanded', 'false');
   }

   async function suggest(query) {
      controller = new AbortController();
      const signal = controller.signal;
      try {
         const response = await fetch('index.php?route=search/suggest&q=' + encodeURIComponent(query), { signal });
         if (!response.ok) return;
         const { items } = await response.json();
         if (signal.aborted || input.value.trim() !== query || !Array.isArray(items) || !items.length) return;

         const links = items.map((item) => {
            const link = document.createElement('a');
            link.className = 'global-search-item';
            link.href = item.url;
            const title = document.createElement('span');
            title.textContent = item.title;
            const type = document.createElement('span');
            type.className = 'global-search-type';
            type.textContent = [item.type, item.meta].filter(Boolean).join(' · ');
            link.append(title, type);
            return link;
         });
         resultsBox.replaceChildren(...links);
         resultsBox.classList.add('is-open');
         resultsBox.scrollTop = 0;
         input.setAttribute('aria-expanded', 'true');
      } catch {
         // Search submission remains available when suggestions cannot load.
         if (!signal.aborted) closeSuggestions();
      }
   }

   input.addEventListener('input', () => {
      closeSuggestions();
      const query = input.value.trim();
      if (query.length >= 2) debounceTimer = setTimeout(() => suggest(query), 220);
   });

   input.addEventListener('keydown', (event) => {
      if (event.isComposing) return;
      if (event.key === 'Escape') closeSuggestions();
      if (event.key === 'ArrowDown' && resultsBox.firstElementChild) {
         event.preventDefault();
         resultsBox.firstElementChild.focus();
      }
   });
   if (input.form) input.form.addEventListener('submit', closeSuggestions);

   resultsBox.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
         closeSuggestions();
         input.focus();
      } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
         event.preventDefault();
         const next = event.key === 'ArrowUp'
            ? (event.target.previousElementSibling || input)
            : (event.target.nextElementSibling || event.target);
         next.focus();
      }
   });
   for (const eventName of ['click', 'focusin']) {
      document.addEventListener(eventName, (event) => {
         if (event.target !== input && !resultsBox.contains(event.target)) closeSuggestions();
      });
   }
})();
