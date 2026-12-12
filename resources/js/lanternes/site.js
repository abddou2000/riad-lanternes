// Interactions du thème « 02 Lanternes » (hors animations GSAP).
(() => {
    const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { rootMargin: '0px 0px -8% 0px' });
    document.querySelectorAll('.rv').forEach((el) => io.observe(el));

    // Carte « Explorer » : chargée seulement au clic (pas de cookies Google avant).
    document.querySelectorAll('.map-facade button').forEach((b) => b.addEventListener('click', () => {
        const f = b.closest('.map-facade');
        const q = encodeURIComponent(`${f.dataset.lat},${f.dataset.lng}`);
        const iframe = document.createElement('iframe');
        iframe.src = `https://maps.google.com/maps?q=${q}&z=16&output=embed`;
        iframe.loading = 'lazy';
        iframe.title = f.dataset.title || 'Plan';
        iframe.style.cssText = 'border:0;width:100%;height:100%';
        f.replaceChildren(iframe);
    }));

    // Menu mobile.
    const t = document.querySelector('[data-nav-toggle]');
    if (t) {
        const n = document.getElementById(t.getAttribute('aria-controls'));
        const close = () => { t.setAttribute('aria-expanded', 'false'); n.classList.remove('open'); };
        t.addEventListener('click', () => { const o = t.getAttribute('aria-expanded') === 'true'; t.setAttribute('aria-expanded', String(!o)); n.classList.toggle('open', !o); });
        n.querySelectorAll('a').forEach((a) => a.addEventListener('click', close));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
    }

    document.querySelectorAll('[data-year]').forEach((n) => { n.textContent = new Date().getFullYear(); });

    // Anti double-clic sur les formulaires qui écrivent.
    document.querySelectorAll('form[data-once]').forEach((f) => f.addEventListener('submit', () => {
        f.querySelectorAll('button[type=submit]').forEach((b) => { b.disabled = true; b.setAttribute('aria-busy', 'true'); });
    }));

    // Galerie chambre : vignettes → grande photo.
    document.querySelectorAll('[data-gallery]').forEach((g) => {
        const main = g.querySelector('[data-gallery-main]');
        g.querySelectorAll('[data-gallery-thumb]').forEach((th) => th.addEventListener('click', () => {
            main.src = th.dataset.src; main.srcset = th.dataset.srcset || ''; main.alt = th.dataset.alt || '';
            g.querySelectorAll('[data-gallery-thumb]').forEach((x) => x.setAttribute('aria-pressed', String(x === th)));
        }));
    });
})();
