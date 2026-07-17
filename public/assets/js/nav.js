// ASSER

// dit bestand regelt de navigatiebalk met slider animatie, fisheye effect en badge polling
(function(){
  // thema meteen toepassen voordat de pagina zichtbaar wordt
  if (localStorage.getItem('vybe_theme')==='light') document.documentElement.classList.add('light');

  const dock   = document.getElementById('vd-dock');
  const slider = document.getElementById('vd-slider');
  const nav    = document.getElementById('vd-nav');

  // geeft een array terug van alle nav items
  const tabItems = () => [...nav.querySelectorAll('.vd-item')];

  // beweegt de gekleurde slider naar het actieve nav item met een veer animatie
  function moveSlider(el, animate = true) {
    if (!el) return;
    const dur = '0.55s cubic-bezier(0.25,1.15,0.5,1.25)';
    slider.style.transition = animate
      ? `transform ${dur}, height ${dur}, background 0.5s`
      : 'none';
    slider.style.height    = el.offsetHeight + 'px';
    slider.style.transform = `translateY(${el.offsetTop - 14}px)`;
    const glow = el.dataset.glow || 'rgba(255,255,255,0.15)';
    document.documentElement.style.setProperty('--vd-glow', glow);
  }

  // markeert het geklickte item als actief en navigeert naar de pagina na de slider animatie
  function setActive(el) {
    tabItems().forEach(i => i.classList.remove('active'));
    el.classList.add('active');
    moveSlider(el);

    el.classList.remove('jumping');
    void el.offsetWidth; // force reflow
    el.classList.add('jumping');
    setTimeout(() => el.classList.remove('jumping'), 600);

    /* Badges verbergen bij klikken */
    if (el.dataset.id === 'notifications') {
      const badge = document.getElementById('vd-notif-badge');
      if (badge) badge.classList.add('hidden');
    }
    if (el.dataset.id === 'messages') {
      const badge = document.getElementById('vd-msg-badge');
      if (badge) { badge.textContent = ''; badge.classList.add('hidden'); }
    }

    /* Navigeer naar pagina nadat de slider-animatie klaar is */
    const href = el.dataset.href;
    if (href) {
      const navigate = () => { window.location.href = href; };
      const timeout = setTimeout(navigate, 600);
      slider.addEventListener('transitionend', function onTransitionEnd(event) {
        if (event.target === slider && (event.propertyName === 'transform' || event.propertyName === 'height')) {
          clearTimeout(timeout);
          navigate();
        }
      }, { once: true });
    }
  }

  // gaussiaanse functie voor het fisheye vergrotingseffect
  function gaussian(dist, sigma) {
    return Math.exp(-(dist * dist) / (2 * sigma * sigma));
  }

  // klikken op een item markeert het als actief en navigeert
  tabItems().forEach(item => {
    item.addEventListener('click', () => setActive(item));
    item.setAttribute('tabindex', '0');
    item.setAttribute('role', 'button');
  });

  // fisheye effect dat items vergroot op basis van hoe dicht de muis erbij is
  dock.addEventListener('mousemove', e => {
    tabItems().forEach(item => {
      const r     = item.getBoundingClientRect();
      const cy    = r.top + r.height / 2;
      const dist  = Math.abs(e.clientY - cy);
      const scale = 1 + 0.38 * gaussian(dist, 70);
      item.style.transform = `scale(${scale})`;
    });
  });

  dock.addEventListener('mouseleave', () => {
    tabItems().forEach(item => { item.style.transform = 'scale(1)'; });
  });

  // pijltoetsen navigeren door de nav items, enter of spatie selecteert
  nav.addEventListener('keydown', e => {
    const items = tabItems();
    const idx   = items.indexOf(document.activeElement);
    if (idx === -1) return;
    if (e.key === 'ArrowDown') { e.preventDefault(); items[(idx + 1) % items.length].focus(); }
    if (e.key === 'ArrowUp')   { e.preventDefault(); items[(idx - 1 + items.length) % items.length].focus(); }
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); setActive(items[idx]); }
  });

  // slepen om de volgorde van nav items aan te passen
  let dragSrc = null;

  nav.addEventListener('dragstart', e => {
    dragSrc = e.target.closest('.vd-item');
    if (!dragSrc || dragSrc.dataset.id === 'more') { e.preventDefault(); return; }
    e.dataTransfer.effectAllowed = 'move';
    setTimeout(() => { if (dragSrc) dragSrc.style.opacity = '0.4'; }, 0);
  });

  nav.addEventListener('dragend', e => {
    const t = e.target.closest('.vd-item');
    if (t) t.style.opacity = '1';
    tabItems().forEach(i => i.classList.remove('drag-over-hint'));
    const active = nav.querySelector('.vd-item.active');
    if (active) moveSlider(active);
  });

  nav.addEventListener('dragover', e => {
    e.preventDefault();
    const over = e.target.closest('.vd-item');
    tabItems().forEach(i => i.classList.remove('drag-over-hint'));
    if (over && over !== dragSrc && over.dataset.id !== 'more') {
      e.dataTransfer.dropEffect = 'move';
      over.classList.add('drag-over-hint');
    } else {
      e.dataTransfer.dropEffect = 'none';
    }
  });

  nav.addEventListener('drop', e => {
    e.preventDefault();
    const over = e.target.closest('.vd-item');
    if (!over || over === dragSrc || !dragSrc || over.dataset.id === 'more') return;
    const items  = tabItems();
    const srcIdx = items.indexOf(dragSrc);
    const tgtIdx = items.indexOf(over);
    if (srcIdx < tgtIdx) nav.insertBefore(dragSrc, over.nextSibling);
    else                 nav.insertBefore(dragSrc, over);
    tabItems().forEach(i => i.classList.remove('drag-over-hint'));
    const active = nav.querySelector('.vd-item.active');
    if (active) moveSlider(active, true);
    saveNavOrder();
  });

  // slaat de volgorde van de nav items op in localstorage
  function saveNavOrder() {
    const order = tabItems().map(i => i.dataset.id);
    localStorage.setItem('vybe_nav_order', JSON.stringify(order));
  }

  // herstelt de opgeslagen volgorde van de nav items
  function restoreNavOrder() {
    const saved = localStorage.getItem('vybe_nav_order');
    if (!saved) return;
    try {
      const order = JSON.parse(saved);
      const sep   = nav.querySelector('.vd-sep');
      if (!sep) return;
      order.forEach(id => {
        const el = nav.querySelector(`.vd-item[data-id="${id}"]`);
        if (el && el.dataset.id !== 'more') nav.insertBefore(el, sep);
      });
    } catch(e) {}
  }

  // initialiseer de slider bij het laden van de pagina
  function initSlider() {
    restoreNavOrder();
    const active = nav.querySelector('.vd-item.active') || tabItems()[0];
    if (active) {
      moveSlider(active, false);
      requestAnimationFrame(() => { slider.style.opacity = '1'; });
    }
  }

  if (document.readyState === 'complete') {
    initSlider();
  } else {
    window.addEventListener('load', initSlider);
  }

  // toont of verbergt een badge op basis van het opgegeven aantal
  function updateBadge(id, count) {
    const el = document.getElementById(id);
    if (!el) return;
    if (count > 0) {
      el.textContent = count;
      el.classList.remove('hidden');
    } else {
      el.classList.add('hidden');
    }
  }

  // vraagt elke 30 seconden het aantal ongelezen berichten en notificaties op
  function pollUnread() {
    fetch('/pages/user.php?action=unread_counts', { credentials: 'same-origin' })
      .then(r => r.ok ? r.json() : null)
      .then(data => {
        if (!data) return;
        updateBadge('vd-notif-badge', data.notifications);
        updateBadge('vd-msg-badge', data.messages);
      })
      .catch(() => {});
  }

  setInterval(pollUnread, 30000);
})();
