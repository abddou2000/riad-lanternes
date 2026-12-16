// Page « Galerie » : filtres par rubrique + visionneuse plein écran (<dialog> natif).
(() => {
    const list = document.querySelector('[data-gal]');
    if (!list) return;
    const items = [...list.querySelectorAll('li')];
    const status = document.querySelector('[data-gal-status]');

    // Filtres : on masque les photos des autres rubriques (aria-pressed sur le bouton actif).
    const filters = document.querySelector('[data-gal-filters]');
    if (filters) {
        filters.addEventListener('click', (e) => {
            const b = e.target.closest('button[data-cat]');
            if (!b) return;
            const cat = b.dataset.cat;
            filters.querySelectorAll('button').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
            let n = 0;
            items.forEach((li) => { const show = !cat || li.dataset.cat === cat; li.hidden = !show; if (show) n++; });
            if (status) status.textContent = `${n} photo${n > 1 ? 's' : ''}`;
            if (window.ScrollTrigger) window.ScrollTrigger.refresh();
        });
    }

    // Visionneuse.
    const lb = document.querySelector('[data-lb]');
    if (!lb || typeof lb.showModal !== 'function') return; // très vieux navigateurs : pas d'agrandissement
    const img = lb.querySelector('[data-lb-img]');
    const cap = lb.querySelector('[data-lb-cap]');
    const num = lb.querySelector('[data-lb-n]');
    let visible = [];
    let i = 0;
    let opener = null;

    const show = (k) => {
        i = (k + visible.length) % visible.length;
        const b = visible[i];
        const thumb = b.querySelector('img');
        img.src = b.dataset.full;
        img.alt = thumb ? thumb.alt : '';
        cap.textContent = b.dataset.caption || b.dataset.catLabel || '';
        num.textContent = `${i + 1} / ${visible.length}`;
        // Précharge la suivante pour un défilement sans attente.
        const nx = visible[(i + 1) % visible.length];
        if (nx) { const pre = new Image(); pre.src = nx.dataset.full; }
    };
    const open = (b) => {
        visible = items.filter((li) => !li.hidden).map((li) => li.querySelector('.gal-it'));
        opener = b;
        show(visible.indexOf(b));
        lb.showModal();
        if (window.M && window.M.lenis) window.M.lenis.stop();
        document.documentElement.style.overflow = 'hidden';
    };
    const close = () => { if (lb.open) lb.close(); };
    lb.addEventListener('close', () => {
        if (window.M && window.M.lenis) window.M.lenis.start();
        document.documentElement.style.overflow = '';
        img.removeAttribute('src');
        if (opener) opener.focus();
    });

    list.addEventListener('click', (e) => { const b = e.target.closest('.gal-it'); if (b) open(b); });
    lb.querySelector('[data-lb-close]').addEventListener('click', close);
    lb.querySelector('[data-lb-prev]').addEventListener('click', () => show(i - 1));
    lb.querySelector('[data-lb-next]').addEventListener('click', () => show(i + 1));
    lb.addEventListener('click', (e) => { if (e.target === lb || e.target.tagName === 'FIGURE') close(); });
    lb.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight') { e.preventDefault(); show(i + 1); }
        if (e.key === 'ArrowLeft') { e.preventDefault(); show(i - 1); }
    });
    // Balayage sur mobile.
    let x0 = null;
    lb.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', (e) => {
        if (x0 === null) return;
        const dx = e.changedTouches[0].clientX - x0;
        if (Math.abs(dx) > 45) show(i + (dx < 0 ? 1 : -1));
        x0 = null;
    });
})();
