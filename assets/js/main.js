/* ============================================================
   AKURE DELIGHT EATERY — Main JS
   ============================================================ */

const BASE_URL   = document.querySelector('meta[name="base-url"]')?.content || '';
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';

// ── Cart badge update ─────────────────────────────────────────
function updateCartBadge(count) {
    document.querySelectorAll('#cartBadge, #cartBadgeMobile').forEach(el => {
        if (el) {
            el.textContent = count;
            el.closest('.btn-cart')?.classList.add('cart-pulse');
            setTimeout(() => el.closest('.btn-cart')?.classList.remove('cart-pulse'), 400);
        }
    });
}

// ── Toast notification ────────────────────────────────────────
function showToast(msg, type = 'success') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.style.cssText = 'position:fixed;bottom:5rem;right:1.5rem;z-index:9999;display:flex;flex-direction:column;gap:.5rem;pointer-events:none;';
        document.body.appendChild(container);
    }
    const colors = { success: '#16a34a', error: '#dc2626', info: '#2563eb', warning: '#d97706' };
    const icons  = { success: 'check-circle-fill', error: 'x-circle-fill', info: 'info-circle-fill', warning: 'exclamation-triangle-fill' };
    const bg = colors[type] || colors.info;
    const icon = icons[type] || icons.info;
    const toast = document.createElement('div');
    toast.style.cssText = `background:${bg};color:#fff;padding:.65rem 1.1rem;border-radius:12px;font-size:.875rem;font-weight:600;box-shadow:0 4px 20px rgba(0,0,0,.2);display:flex;align-items:center;gap:.6rem;max-width:300px;pointer-events:auto;transition:opacity .3s,transform .3s;`;
    toast.innerHTML = `<i class="bi bi-${icon}" style="flex-shrink:0;font-size:1rem;"></i><span>${msg}</span>`;
    container.appendChild(toast);
    // Animate out
    setTimeout(() => { toast.style.opacity = '0'; toast.style.transform = 'translateX(20px)'; }, 2700);
    setTimeout(() => toast.remove(), 3000);
}

// Inject base animation
const _style = document.createElement('style');
_style.textContent = `
#toast-container > div { animation: toastIn .25s ease both; }
@keyframes toastIn { from { opacity:0; transform:translateX(20px); } to { opacity:1; transform:none; } }
`;
document.head.appendChild(_style);

// ── Soup modal helper (for home/favourites pages) ──────────────
function showMainSoupModal(btn, id, name, price, qty, qtyEl, original, soupTypes, onSelect) {
    let modal = document.getElementById('mainSoupModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'mainSoupModal';
        modal.className = 'modal fade';
        modal.tabIndex = -1;
        modal.innerHTML = `<div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header border-0 pb-2">
              <div>
                <h5 class="modal-title fw-700 mb-0" id="mainSoupLabel"></h5>
                <div class="text-muted small mt-1">Select your soup type to continue</div>
              </div>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body py-3"><div id="mainSoupOpts" class="d-flex flex-wrap gap-2"></div></div>
            <div class="modal-footer border-0 pt-0">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-primary fw-700 px-4" id="mainSoupConfirm" disabled>
                <i class="bi bi-cart-plus me-1"></i>Add to Cart
              </button>
            </div>
          </div>
        </div>`;
        document.body.appendChild(modal);
    }
    document.getElementById('mainSoupLabel').textContent = name;
    document.getElementById('mainSoupConfirm').disabled = true;
    const wrap = document.getElementById('mainSoupOpts');
    wrap.innerHTML = '';
    let chosen = null;
    soupTypes.forEach(type => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'btn btn-outline-primary';
        b.textContent = type;
        b.style.cssText = 'border-radius:50px;padding:.35rem 1rem;font-weight:600;font-size:.88rem;';
        b.addEventListener('click', () => {
            wrap.querySelectorAll('button').forEach(x => { x.classList.remove('btn-primary'); x.classList.add('btn-outline-primary'); });
            b.classList.remove('btn-outline-primary'); b.classList.add('btn-primary');
            chosen = type;
            document.getElementById('mainSoupConfirm').disabled = false;
        });
        wrap.appendChild(b);
    });
    const bsModal = new bootstrap.Modal(modal);
    document.getElementById('mainSoupConfirm').onclick = () => {
        if (!chosen) return;
        bsModal.hide();
        modal.addEventListener('hidden.bs.modal', function h() {
            modal.removeEventListener('hidden.bs.modal', h);
            onSelect(chosen);
        });
    };
    modal.addEventListener('hidden.bs.modal', function h2() {
        modal.removeEventListener('hidden.bs.modal', h2);
        if (!chosen) { btn.disabled = false; btn.innerHTML = original; btn.style.background = ''; }
    });
    bsModal.show();
}

function doAddToCart(btn, id, name, price, qty, qtyEl, original, soupType) {
    fetch(BASE_URL + '/api/cart-action', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-csrf-token': CSRF_TOKEN },
        body: JSON.stringify({ action: 'set', id: parseInt(id), price: parseFloat(price), qty, soup_type: soupType || '' })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            updateCartBadge(data.cart_count);
            if (qtyEl) qtyEl.value = '1';
            btn.innerHTML = '<i class="bi bi-check-lg"></i>';
            btn.style.background = '#16a34a';
            const label = soupType ? name + ' (' + soupType + ')' : name;
            const total = qty > 1 ? ' — ₦' + (parseFloat(price) * qty).toLocaleString('en-NG', {minimumFractionDigits:2}) : '';
            showToast((qty > 1 ? qty + '× ' : '') + label + ' added to cart!' + total, 'success');
            setTimeout(() => { btn.disabled = false; btn.innerHTML = original; btn.style.background = ''; }, 1800);
        } else {
            btn.disabled = false; btn.innerHTML = original;
            showToast(data.message || 'Could not add to cart.', 'error');
        }
    })
    .catch(() => { btn.disabled = false; btn.innerHTML = original; showToast('Network error.', 'error'); });
}

// ── Add to cart ───────────────────────────────────────────────
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.add-to-cart');
    if (!btn) return;
    e.preventDefault();
    const { id, name, price, qtyinput } = btn.dataset;
    const soupRaw  = (btn.dataset.soupTypes || '').trim();
    const soupList = soupRaw ? soupRaw.split(',').map(s => s.trim()).filter(Boolean) : [];

    // Read qty from a linked input (data-qtyinput="elementId") or default to 1
    const qtyEl  = qtyinput ? document.getElementById(qtyinput) : null;
    const qty    = Math.max(1, parseInt(qtyEl?.value || '1'));

    btn.disabled = true;
    const original = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>';

    if (soupList.length) {
        showMainSoupModal(btn, id, name, price, qty, qtyEl, original, soupList, (chosen) => {
            doAddToCart(btn, id, name, price, qty, qtyEl, original, chosen);
        });
        return;
    }

    doAddToCart(btn, id, name, price, qty, qtyEl, original, null);
});

// ── Cart qty controls ─────────────────────────────────────────
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.qty-btn');
    if (!btn) return;
    const { action, id } = btn.dataset;
    const qtyEl = document.getElementById('qty-' + id);
    let qty = parseInt(qtyEl?.textContent || '1');
    if (action === 'inc') qty++;
    else qty = Math.max(0, qty - 1);

    fetch(BASE_URL + '/api/cart-action', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=update&id=${id}&qty=${qty}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            updateCartBadge(data.cart_count);
            if (qty === 0) {
                const row = document.getElementById('cart-row-' + id);
                if (row) { row.style.opacity = '0'; row.style.transform = 'scale(.95)'; setTimeout(() => row.remove(), 250); }
            } else if (qtyEl) {
                qtyEl.textContent = qty;
            }
            const fmt = v => '₦' + parseFloat(v).toLocaleString('en-NG', {minimumFractionDigits:2});
            const subEl = document.getElementById('summarySubtotal');
            const totEl = document.getElementById('summaryTotal');
            if (subEl) subEl.textContent = fmt(data.cart_total);
            if (totEl) totEl.textContent = fmt(data.cart_total);
        }
    });
});

// ── Remove from cart ──────────────────────────────────────────
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.btn-remove-cart');
    if (!btn) return;
    const id = btn.dataset.id;
    fetch(BASE_URL + '/api/cart-action', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=remove&id=${id}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            updateCartBadge(data.cart_count);
            const row = document.getElementById('cart-row-' + id);
            if (row) { row.style.opacity = '0'; row.style.transform = 'scale(.95)'; setTimeout(() => row.remove(), 250); }
            const fmt2 = v => '₦' + parseFloat(v).toLocaleString('en-NG', {minimumFractionDigits:2});
            const subEl2 = document.getElementById('summarySubtotal');
            const totEl2 = document.getElementById('summaryTotal');
            if (subEl2) subEl2.textContent = fmt2(data.cart_total);
            if (totEl2) totEl2.textContent = fmt2(data.cart_total);
        }
    });
});

// ── Promo code validation ─────────────────────────────────────
const promoBtn = document.getElementById('applyPromo');
if (promoBtn) {
    promoBtn.addEventListener('click', function () {
        const code = document.getElementById('promoCode').value.trim();
        if (!code) return;
        promoBtn.disabled = true;
        promoBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

        fetch(BASE_URL + '/api/cart-action', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=promo&code=${encodeURIComponent(code)}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
        })
        .then(r => r.json())
        .then(data => {
            promoBtn.disabled = false;
            promoBtn.innerHTML = 'Apply';
            const el = document.getElementById('promoResult');
            if (data.success) {
                el.className = 'mt-2 small text-success';
                el.textContent = '✓ ' + data.message;
                const discRow = document.getElementById('discountRow');
                if (discRow) discRow.style.display = '';
                const discEl = document.getElementById('discountAmt');
                if (discEl) discEl.textContent = '-₦' + parseFloat(data.discount).toLocaleString('en-NG', {minimumFractionDigits:2});
                const totalEl = document.getElementById('summaryTotal');
                if (totalEl) totalEl.textContent = '₦' + parseFloat(data.new_total).toLocaleString('en-NG', {minimumFractionDigits:2});
                showToast('Promo code applied!', 'success');
            } else {
                el.className = 'mt-2 small text-danger';
                el.textContent = '✗ ' + data.message;
            }
        });
    });
}

// ── Navbar: scroll shrink + active link + hamburger ──────────
(function () {
    const nav = document.getElementById('mainNav');
    if (!nav) return;

    // Scroll class
    const onScroll = () => nav.classList.toggle('nav-scrolled', window.scrollY > 40);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // Active link — match current path
    const path = window.location.pathname;
    nav.querySelectorAll('.nav-link:not(.dropdown-toggle)').forEach(link => {
        try {
            const href = link.getAttribute('href') || '';
            const lp   = href.startsWith('http') ? new URL(href).pathname : href;
            if (lp === '/' ? path === '/' : (lp.length > 1 && path.startsWith(lp))) {
                link.classList.add('nav-active');
                // Also highlight parent dropdown toggle if inside one
                link.closest('.dropdown')?.querySelector('.dropdown-toggle')?.classList.add('nav-active');
            }
        } catch {}
    });

    // Hamburger aria-expanded → animate lines
    const toggler = nav.querySelector('.navbar-toggler');
    const menu    = document.getElementById('navMenu');
    if (toggler && menu) {
        menu.addEventListener('show.bs.collapse',  () => toggler.setAttribute('aria-expanded','true'));
        menu.addEventListener('hide.bs.collapse',  () => toggler.setAttribute('aria-expanded','false'));
    }
})();

// ── Home page qty stepper (featured / favourites cards) ──────
document.addEventListener('click', function (e) {
    const dec = e.target.closest('.home-qty-dec');
    const inc = e.target.closest('.home-qty-inc');
    if (!dec && !inc) return;
    const id      = (dec || inc).dataset.id;
    const hidden  = document.getElementById('hqty-' + id);
    const display = document.getElementById('hqty-display-' + id);
    if (!hidden) return;
    let v = parseInt(hidden.value) || 1;
    if (inc) v = Math.min(v + 1, 20);
    if (dec) v = Math.max(v - 1, 1);
    hidden.value = v;
    if (display) display.textContent = v;
});

// ── Back to top ───────────────────────────────────────────────
(function () {
    const btn = document.getElementById('backToTop');
    if (!btn) return;
    window.addEventListener('scroll', () => {
        btn.classList.toggle('visible', window.scrollY > 300);
    }, { passive: true });
    btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
})();

// ── Admin sidebar toggle (mobile) ─────────────────────────────
const sidebarToggle = document.getElementById('sidebarToggle');
const sidebarOverlay = document.getElementById('sidebarOverlay');

function closeSidebar() {
    document.getElementById('adminSidebar')?.classList.remove('open');
    sidebarOverlay?.classList.remove('show');
    document.body.style.overflow = '';
}

if (sidebarToggle) {
    sidebarToggle.addEventListener('click', () => {
        const isOpen = document.getElementById('adminSidebar')?.classList.toggle('open');
        sidebarOverlay?.classList.toggle('show', isOpen);
        document.body.style.overflow = isOpen ? 'hidden' : '';
    });
}

if (sidebarOverlay) {
    sidebarOverlay.addEventListener('click', closeSidebar);
}

// ── Confirm delete ────────────────────────────────────────────
document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-confirm]');
    if (!btn) return;
    if (!confirm(btn.dataset.confirm)) e.preventDefault();
});

// ── Image preview on file select ─────────────────────────────
const imageInput = document.getElementById('itemImage');
if (imageInput) {
    imageInput.addEventListener('change', function () {
        const preview = document.getElementById('imagePreview');
        if (!preview || !this.files[0]) return;
        preview.src = URL.createObjectURL(this.files[0]);
        preview.style.display = 'block';
    });
}

// ── Active nav link highlight ─────────────────────────────────
(function () {
    const path = window.location.pathname;
    document.querySelectorAll('#mainNav .nav-link').forEach(link => {
        const href = link.getAttribute('href') || '';
        if (href && path.endsWith(href.split('/').pop())) {
            link.classList.add('active');
        }
    });
})();

// ── Animate elements on scroll (Intersection Observer) ────────
(function () {
    const els = document.querySelectorAll('.menu-card, .review-card, .stat-card, .feature-icon-box');
    if (!els.length || !window.IntersectionObserver) return;
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animationPlayState = 'running';
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });
    els.forEach(el => {
        el.style.opacity = '0';
        el.style.animation = 'fadeUp .4s ease forwards paused';
        observer.observe(el);
    });

    const style = document.createElement('style');
    style.textContent = '@keyframes fadeUp{from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:none}}';
    document.head.appendChild(style);
})();

// ── data-animate scroll reveal (about page) ───────────────────
(function () {
    const els = document.querySelectorAll('[data-animate]');
    if (!els.length || !window.IntersectionObserver) return;
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });
    els.forEach(el => observer.observe(el));
})();

// Favourite toggle (delegated)
document.addEventListener('click', async function(e) {
  const btn = e.target.closest('.fav-btn');
  if (!btn) return;
  e.preventDefault();
  const csrf = btn.dataset.csrf;
  const itemId = btn.dataset.id;
  if (!csrf || !itemId) return;
  try {
    const r = await fetch(BASE_URL + '/api/favourite', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'x-csrf-token': csrf },
      body: JSON.stringify({ item_id: itemId })
    });
    const d = await r.json();
    if (d.loginRequired) {
      window.location.href = BASE_URL + '/login?redirect=' + encodeURIComponent(window.location.pathname);
      return;
    }
    if (d.success) {
      const icon = btn.querySelector('i');
      if (d.favourited) { icon.className = 'bi bi-heart-fill text-danger'; btn.classList.add('active'); }
      else { icon.className = 'bi bi-heart'; btn.classList.remove('active'); }
      if (window.showToast) window.showToast(d.message, d.favourited ? 'success' : 'info');
    }
  } catch {}
});
