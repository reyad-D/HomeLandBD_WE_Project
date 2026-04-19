// shared-nav.js — injects navbar + drawer into every page

function injectNav(activePage) {
  const navHTML = `
  <!-- DRAWER OVERLAY -->
  <div class="drawer-overlay" id="drawerOverlay"></div>
  <!-- SIDE DRAWER -->
  <div class="side-drawer" id="sideDrawer">
    <div class="drawer-header">
      <a href="index.html" class="navbar-logo">
        <img src="/realestate/assets/logo/logo.jpg" alt="HomeLandBD" style="height:36px;object-fit:contain;" /> HomeLandBD
      </a>
      <button id="drawerClose" style="background:none;border:none;font-size:1.4rem;cursor:pointer;color:var(--gray-500);">✕</button>
    </div>
    <nav class="drawer-nav">
      <a href="home.html" class="${activePage==='home'?'active':''}">🏠 Home</a>
      <a href="buy.html" class="${activePage==='buy'?'active':''}">🔍 Buy Property</a>
      <a href="sell.html" class="${activePage==='sell'?'active':''}">💰 Sell Property</a>
      <a href="development.html" class="${activePage==='dev'?'active':''}">🏗 Development</a>
      <a href="invest.html" class="${activePage==='invest'?'active':''}">📈 Invest</a>
    </nav>
    <div style="border-top:1px solid var(--gray-200);margin-top:24px;padding-top:16px;">
      <a href="auth.html" class="btn btn-outline btn-full">← Sign Out</a>
    </div>
  </div>

  <!-- NAVBAR -->
  <nav class="navbar">
    <div class="navbar-inner">
      <button class="hamburger-btn" id="drawerBtn">☰</button>
      <a href="home.html" class="navbar-logo">
        <img src="/realestate/assets/logo/logo.jpg" alt="HomeLandBD" style="height:36px;object-fit:contain;" />
        HomeLandBD
      </a>
      <div class="navbar-search">
        <span class="search-icon">🔍</span>
        <input type="text" placeholder="Search properties, cities..." />
      </div>
      <div class="navbar-actions">
        <button class="icon-btn" title="Notifications" onclick="showToast('No new notifications','success')">🔔</button>
        <button class="icon-btn" title="Profile" onclick="window.location.href='auth.html'">👤</button>
      </div>
    </div>
  </nav>`;

  document.body.insertAdjacentHTML('afterbegin', navHTML);
}
