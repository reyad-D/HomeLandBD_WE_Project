/* ===== APP.JS - Shared utilities for HomeLandBD ===== */

// ---- Toast Notification ----
function showToast(msg, type = 'success') {
  let t = document.getElementById('toast');
  if (!t) {
    t = document.createElement('div');
    t.id = 'toast';
    t.className = 'toast';
    document.body.appendChild(t);
  }
  t.className = `toast ${type}`;
  t.innerHTML = `<span>${type === 'success' ? '✅' : '❌'}</span> ${msg}`;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 3000);
}

// ---- Drawer ----
function initDrawer() {
  const btn = document.getElementById('drawerBtn');
  const drawer = document.getElementById('sideDrawer');
  const overlay = document.getElementById('drawerOverlay');
  const closeBtn = document.getElementById('drawerClose');

  function open() {
    drawer && drawer.classList.add('open');
    overlay && overlay.classList.add('open');
  }
  function close() {
    drawer && drawer.classList.remove('open');
    overlay && overlay.classList.remove('open');
  }
  btn && btn.addEventListener('click', open);
  overlay && overlay.addEventListener('click', close);
  closeBtn && closeBtn.addEventListener('click', close);
}

// ---- Wishlist toggle ----
function initWishlistBtns() {
  document.querySelectorAll('.wishlist-btn').forEach(btn => {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      this.classList.toggle('active');
      this.textContent = this.classList.contains('active') ? '❤️' : '🤍';
      showToast(this.classList.contains('active') ? 'Added to wishlist!' : 'Removed from wishlist');
    });
  });
}

// ---- Property card click ----
function initPropertyCards() {
  document.querySelectorAll('.property-card').forEach(card => {
    card.addEventListener('click', function () {
      showToast('Opening property details...', 'success');
    });
  });
}

// ---- Auth page tabs ----
function initAuthTabs() {
  const tabs = document.querySelectorAll('.auth-tab');
  const loginForm = document.getElementById('loginForm');
  const registerForm = document.getElementById('registerForm');
  tabs.forEach(tab => {
    tab.addEventListener('click', function () {
      tabs.forEach(t => t.classList.remove('active'));
      this.classList.add('active');
      if (this.dataset.tab === 'login') {
        loginForm && (loginForm.style.display = 'block');
        registerForm && (registerForm.style.display = 'none');
      } else {
        loginForm && (loginForm.style.display = 'none');
        registerForm && (registerForm.style.display = 'block');
      }
    });
  });
}

// ---- Password toggle ----
function initPwToggle() {
  document.querySelectorAll('.pw-toggle').forEach(btn => {
    btn.addEventListener('click', function () {
      const inp = this.previousElementSibling;
      if (inp.type === 'password') {
        inp.type = 'text';
        this.textContent = '🙈';
      } else {
        inp.type = 'password';
        this.textContent = '👁';
      }
    });
  });
}

// ---- Filter bar ----
function initFilters() {
  const searchInp = document.querySelector('.filter-search input');
  const cards = document.querySelectorAll('.property-card');
  if (searchInp) {
    searchInp.addEventListener('input', function () {
      const q = this.value.toLowerCase();
      cards.forEach(c => {
        const name = c.querySelector('.property-name')?.textContent.toLowerCase() || '';
        const loc = c.querySelector('.property-location')?.textContent.toLowerCase() || '';
        c.style.display = (name.includes(q) || loc.includes(q)) ? '' : 'none';
      });
    });
  }

  const typeSelect = document.getElementById('typeFilter');
  const priceSelect = document.getElementById('priceFilter');

  function applyFilters() {
    const type = typeSelect ? typeSelect.value : '';
    const price = priceSelect ? priceSelect.value : '';
    cards.forEach(card => {
      let show = true;
      if (type) {
        const badge = card.querySelector('.prop-badge')?.textContent.toLowerCase() || '';
        if (!badge.includes(type)) show = false;
      }
      if (price && show) {
        const priceText = card.querySelector('.property-price')?.textContent.replace(/[^0-9]/g, '') || '0';
        const p = parseInt(priceText);
        if (price === '0-300000' && p > 300000) show = false;
        if (price === '300000-700000' && (p < 300000 || p > 700000)) show = false;
        if (price === '700000+' && p < 700000) show = false;
      }
      card.style.display = show ? '' : 'none';
    });
  }
  typeSelect && typeSelect.addEventListener('change', applyFilters);
  priceSelect && priceSelect.addEventListener('change', applyFilters);
}

// ---- Tab panes ----
function initTabPanes() {
  const tabs = document.querySelectorAll('.tab-item');
  tabs.forEach(tab => {
    tab.addEventListener('click', function () {
      const group = this.closest('.tab-group') || document;
      group.querySelectorAll('.tab-item').forEach(t => t.classList.remove('active'));
      this.classList.add('active');
      const paneId = this.dataset.pane;
      document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
      document.getElementById(paneId) && document.getElementById(paneId).classList.add('active');
    });
  });
}

// ---- Modal ----
function openModal(id) {
  const m = document.getElementById(id);
  m && m.classList.add('open');
}
function closeModal(id) {
  const m = document.getElementById(id);
  m && m.classList.remove('open');
}
function initModals() {
  document.querySelectorAll('[data-modal-open]').forEach(btn => {
    btn.addEventListener('click', () => openModal(btn.dataset.modalOpen));
  });
  document.querySelectorAll('[data-modal-close]').forEach(btn => {
    btn.addEventListener('click', () => closeModal(btn.dataset.modalClose));
  });
  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function (e) {
      if (e.target === this) this.classList.remove('open');
    });
  });
}

// ---- Navbar search navigate ----
function initNavbarSearch() {
  const inp = document.querySelector('.navbar-search input');
  if (inp) {
    inp.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && this.value.trim()) {
        window.location.href = `buy.html?q=${encodeURIComponent(this.value.trim())}`;
      }
    });
  }
}

// ---- Init all ----
document.addEventListener('DOMContentLoaded', function () {
  initDrawer();
  initWishlistBtns();
  initPropertyCards();
  initPwToggle();
  initFilters();
  initTabPanes();
  initModals();
  initNavbarSearch();
});
