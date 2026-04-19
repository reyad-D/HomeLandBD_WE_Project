<?php
require 'config.php';
// Public page - no login required

$pageTitle  = 'About HomeLandBD';
$activePage = 'about';
require 'includes/header.php';
?>

<style>
/* ===== ABOUT PAGE STYLES ===== */
.about-hero {
  background: linear-gradient(135deg, #0f172a 0%, #1e293b 60%, #0d9f6e22 100%);
  padding: 70px 20px 60px;
  text-align: center;
  color: white;
  position: relative;
  overflow: hidden;
}
.about-hero::before {
  content: '';
  position: absolute;
  top: -80px; right: -80px;
  width: 350px; height: 350px;
  background: radial-gradient(circle, rgba(13,159,110,0.18) 0%, transparent 70%);
  border-radius: 50%;
}
.about-hero::after {
  content: '';
  position: absolute;
  bottom: -60px; left: -60px;
  width: 280px; height: 280px;
  background: radial-gradient(circle, rgba(13,159,110,0.12) 0%, transparent 70%);
  border-radius: 50%;
}
.about-hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: rgba(13,159,110,0.2);
  border: 1px solid rgba(13,159,110,0.4);
  color: #4ade80;
  padding: 6px 18px;
  border-radius: 20px;
  font-size: 0.82rem;
  font-weight: 700;
  margin-bottom: 22px;
  letter-spacing: 0.5px;
  position: relative; z-index:1;
}
.about-hero h1 {
  font-size: 2.4rem;
  font-weight: 800;
  margin-bottom: 16px;
  position: relative; z-index:1;
}
.about-hero h1 span { color: #4ade80; }
.about-hero p {
  font-size: 1rem;
  color: rgba(255,255,255,0.75);
  max-width: 580px;
  margin: 0 auto 32px;
  line-height: 1.8;
  position: relative; z-index:1;
}
.hero-stats {
  display: flex;
  gap: 40px;
  justify-content: center;
  flex-wrap: wrap;
  position: relative; z-index:1;
}
.hstat-item { text-align: center; }
.hstat-item .num { font-size: 1.8rem; font-weight: 800; color: #4ade80; }
.hstat-item .lbl { font-size: 0.78rem; color: rgba(255,255,255,0.6); margin-top: 3px; }

/* SECTIONS */
.about-section {
  max-width: 1100px;
  margin: 0 auto;
  padding: 56px 20px;
}
.about-section-title {
  text-align: center;
  margin-bottom: 40px;
}
.about-section-title h2 { font-size: 1.7rem; margin-bottom: 8px; }
.about-section-title p  { color: var(--gray-500); font-size: 0.95rem; max-width: 520px; margin: 0 auto; }
.section-divider { border: none; border-top: 1px solid var(--gray-200); margin: 0; }

/* MISSION CARD */
.mission-card {
  background: linear-gradient(135deg, var(--primary-light) 0%, #f0fdf9 100%);
  border: 1.5px solid rgba(13,159,110,0.2);
  border-radius: 20px;
  padding: 40px;
  text-align: center;
  max-width: 780px;
  margin: 0 auto 56px;
}
.mission-icon { font-size: 2.5rem; margin-bottom: 16px; }
.mission-card h3 { font-size: 1.2rem; color: var(--primary); margin-bottom: 14px; }
.mission-card p { font-size: 0.95rem; color: var(--gray-600); line-height: 1.85; }

/* SERVICES GRID */
.services-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 20px;
}
.service-card {
  background: var(--white);
  border: 1.5px solid var(--gray-200);
  border-radius: 16px;
  padding: 28px;
  transition: all 0.25s ease;
  display: flex;
  gap: 18px;
  align-items: flex-start;
}
.service-card:hover {
  border-color: var(--primary);
  box-shadow: 0 8px 28px rgba(13,159,110,0.1);
  transform: translateY(-3px);
}
.svc-icon-box {
  width: 52px; height: 52px;
  border-radius: 14px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.4rem;
  flex-shrink: 0;
}
.svc-title { font-size: 1rem; font-weight: 700; margin-bottom: 8px; }
.svc-desc  { font-size: 0.85rem; color: var(--gray-500); line-height: 1.7; }
.svc-features { margin-top: 12px; display: flex; flex-wrap: wrap; gap: 6px; }
.svc-feat {
  background: var(--gray-100);
  color: var(--gray-600);
  font-size: 0.72rem;
  font-weight: 600;
  padding: 3px 9px;
  border-radius: 20px;
}

/* WHY US GRID */
.why-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
}
.why-card {
  background: var(--white);
  border: 1.5px solid var(--gray-200);
  border-radius: 14px;
  padding: 24px;
  text-align: center;
  transition: all 0.25s ease;
}
.why-card:hover { border-color: var(--primary); box-shadow: var(--shadow); }
.why-icon { font-size: 2rem; margin-bottom: 14px; }
.why-title { font-weight: 700; font-size: 0.95rem; margin-bottom: 8px; }
.why-desc  { font-size: 0.82rem; color: var(--gray-500); line-height: 1.6; }

/* HOW IT WORKS */
.steps-row {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 20px;
  position: relative;
}
.steps-row::before {
  content: '';
  position: absolute;
  top: 28px; left: calc(12.5% + 14px);
  right: calc(12.5% + 14px);
  height: 2px;
  background: linear-gradient(90deg, var(--primary), #4ade80);
  border-radius: 2px;
  z-index: 0;
}
.step-item { text-align: center; position: relative; z-index: 1; }
.step-num {
  width: 56px; height: 56px;
  border-radius: 50%;
  background: var(--primary);
  color: white;
  font-size: 1.1rem;
  font-weight: 800;
  display: flex; align-items: center; justify-content: center;
  margin: 0 auto 14px;
  border: 4px solid white;
  box-shadow: 0 0 0 2px var(--primary);
}
.step-title { font-weight: 700; font-size: 0.88rem; margin-bottom: 6px; }
.step-desc  { font-size: 0.78rem; color: var(--gray-500); line-height: 1.5; }

/* CTA SECTION */
.cta-section {
  background: linear-gradient(135deg, #0d9f6e 0%, #0a7d57 100%);
  padding: 56px 20px;
  text-align: center;
  color: white;
}
.cta-section h2 { font-size: 1.8rem; font-weight: 800; margin-bottom: 12px; }
.cta-section p  { opacity: 0.85; font-size: 0.95rem; max-width: 480px; margin: 0 auto 28px; }
.cta-btns { display: flex; gap: 14px; justify-content: center; flex-wrap: wrap; }
.cta-btn {
  padding: 12px 28px;
  border-radius: 10px;
  font-weight: 700;
  font-size: 0.92rem;
  cursor: pointer;
  border: none;
  text-decoration: none;
  transition: all 0.2s ease;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}
.cta-btn-white { background: white; color: var(--primary); }
.cta-btn-white:hover { background: var(--gray-100); transform: translateY(-2px); }
.cta-btn-outline { background: transparent; color: white; border: 2px solid rgba(255,255,255,0.5); }
.cta-btn-outline:hover { background: rgba(255,255,255,0.1); transform: translateY(-2px); }

@media(max-width:900px) {
  .services-grid { grid-template-columns: 1fr; }
  .why-grid      { grid-template-columns: repeat(2,1fr); }
  .steps-row     { grid-template-columns: repeat(2,1fr); }
  .steps-row::before { display: none; }
  .about-hero h1 { font-size: 1.7rem; }
}
@media(max-width:600px) {
  .why-grid  { grid-template-columns: 1fr; }
  .steps-row { grid-template-columns: 1fr; }
  .hero-stats { gap: 24px; }
}
</style>

<!-- BACK -->
<div style="max-width:1200px;margin:16px auto;padding:0 20px;">
  <button onclick="history.back()" class="btn btn-outline btn-sm">← Back</button>
</div>

<!-- ===== HERO ===== -->
<div class="about-hero">
  <div class="about-hero-badge">🏠 About Us</div>
  <h1>Welcome to <span>HomeLandBD</span></h1>
  <p>
    Bangladesh's trusted digital platform for buying, selling, developing,
    and investing in real estate — all in one place, with confidence and ease.
  </p>
  <div class="hero-stats">
    <div class="hstat-item"><div class="num">10K+</div><div class="lbl">Happy Customers</div></div>
    <div class="hstat-item"><div class="num">5K+</div><div class="lbl">Properties Listed</div></div>
    <div class="hstat-item"><div class="num">৳2000 Cr+</div><div class="lbl">Transactions</div></div>
    <div class="hstat-item"><div class="num">98%</div><div class="lbl">Satisfaction Rate</div></div>
    <div class="hstat-item"><div class="num">4</div><div class="lbl">Core Services</div></div>
  </div>
</div>

<!-- ===== MISSION ===== -->
<div class="about-section">
  <div class="mission-card">
    <div class="mission-icon">🎯</div>
    <h3>Our Mission</h3>
    <p>
      At <strong>HomeLandBD</strong>, our mission is to make real estate accessible, transparent,
      and seamless for everyone in Bangladesh. Whether you are a first-time homebuyer, a seasoned
      investor, or a property developer, we provide the tools, technology, and trust you need to
      make smart real estate decisions — all from one powerful platform.
    </p>
  </div>

  <!-- ===== OUR SERVICES ===== -->
  <div class="about-section-title">
    <h2>Our Core Services</h2>
    <p>Everything you need for your real estate journey, all under one roof</p>
  </div>

  <div class="services-grid">

    <!-- BUY -->
    <div class="service-card">
      <div class="svc-icon-box" style="background:#dcfce7;color:#16a34a;">🏠</div>
      <div>
        <div class="svc-title">Buy Property</div>
        <div class="svc-desc">
          Browse thousands of verified property listings across Bangladesh.
          Find your dream home, investment property, or commercial space with
          advanced search filters and detailed property information.
        </div>
        <div class="svc-features">
          <span class="svc-feat">Advanced Filters</span>
          <span class="svc-feat">Verified Listings</span>
          <span class="svc-feat">Property Details</span>
          <span class="svc-feat">Contact Agent</span>
        </div>
      </div>
    </div>

    <!-- SELL -->
    <div class="service-card">
      <div class="svc-icon-box" style="background:#dbeafe;color:#2563eb;">💰</div>
      <div>
        <div class="svc-title">Sell Property</div>
        <div class="svc-desc">
          List your property and reach thousands of potential buyers instantly.
          Upload photos, set your price, and manage all your listings from
          one easy-to-use dashboard.
        </div>
        <div class="svc-features">
          <span class="svc-feat">Easy Listing</span>
          <span class="svc-feat">Photo Upload</span>
          <span class="svc-feat">Reach Buyers</span>
          <span class="svc-feat">Manage Listings</span>
        </div>
      </div>
    </div>

    <!-- DEVELOPMENT -->
    <div class="service-card">
      <div class="svc-icon-box" style="background:#fef3c7;color:#d97706;">🏗</div>
      <div>
        <div class="svc-title">Property Development</div>
        <div class="svc-desc">
          Connect with professional developers and construction services.
          Submit development requests, browse active projects, and find
          expert partners for construction, renovation, interior design, and more.
        </div>
        <div class="svc-features">
          <span class="svc-feat">Construction</span>
          <span class="svc-feat">Renovation</span>
          <span class="svc-feat">Interior Design</span>
          <span class="svc-feat">Solar & Green</span>
          <span class="svc-feat">Architecture</span>
        </div>
      </div>
    </div>

    <!-- INVEST -->
    <div class="service-card">
      <div class="svc-icon-box" style="background:#ede9fe;color:#7c3aed;">📈</div>
      <div>
        <div class="svc-title">Hotel Investment</div>
        <div class="svc-desc">
          Earn passive income by investing in premium hotel shares.
          Browse hotel investment opportunities, calculate your returns
          with our ROI calculator, and grow your wealth effortlessly.
        </div>
        <div class="svc-features">
          <span class="svc-feat">Hotel Shares</span>
          <span class="svc-feat">Passive Income</span>
          <span class="svc-feat">ROI Calculator</span>
          <span class="svc-feat">Secure Investment</span>
        </div>
      </div>
    </div>

  </div>
</div>

<hr class="section-divider" />

<!-- ===== WHY CHOOSE US ===== -->
<div class="about-section">
  <div class="about-section-title">
    <h2>Why Choose HomeLandBD?</h2>
    <p>We are built differently — here is what sets us apart</p>
  </div>

  <div class="why-grid">
    <div class="why-card">
      <div class="why-icon">✅</div>
      <div class="why-title">Verified Listings</div>
      <div class="why-desc">Every property is reviewed and verified before going live to ensure accuracy and legitimacy.</div>
    </div>
    <div class="why-card">
      <div class="why-icon">🔒</div>
      <div class="why-title">100% Secure</div>
      <div class="why-desc">Your data and transactions are protected with industry-standard encryption and security practices.</div>
    </div>
    <div class="why-card">
      <div class="why-icon">📱</div>
      <div class="why-title">Mobile Friendly</div>
      <div class="why-desc">Fully responsive design that works beautifully on smartphones, tablets, and desktops.</div>
    </div>
    <div class="why-card">
      <div class="why-icon">💡</div>
      <div class="why-title">Smart Search</div>
      <div class="why-desc">Powerful filters let you find exactly what you need — by location, type, price, size and more.</div>
    </div>
    <div class="why-card">
      <div class="why-icon">🤝</div>
      <div class="why-title">Trusted Network</div>
      <div class="why-desc">Connected with thousands of buyers, sellers, developers and investors across Bangladesh.</div>
    </div>
    <div class="why-card">
      <div class="why-icon">📊</div>
      <div class="why-title">Transparent Data</div>
      <div class="why-desc">Real-time investment stats, ROI calculations, and property details — no hidden information.</div>
    </div>
  </div>
</div>

<hr class="section-divider" />

<!-- ===== HOW IT WORKS ===== -->
<div class="about-section">
  <div class="about-section-title">
    <h2>How It Works</h2>
    <p>Get started with HomeLandBD in just 4 simple steps</p>
  </div>

  <div class="steps-row">
    <div class="step-item">
      <div class="step-num">1</div>
      <div class="step-title">Create Account</div>
      <div class="step-desc">Register for free and set up your personal profile in under a minute.</div>
    </div>
    <div class="step-item">
      <div class="step-num">2</div>
      <div class="step-title">Browse & Search</div>
      <div class="step-desc">Explore thousands of properties and investment opportunities with smart filters.</div>
    </div>
    <div class="step-item">
      <div class="step-num">3</div>
      <div class="step-title">Connect & Inquire</div>
      <div class="step-desc">Contact property owners or agents directly through our secure platform.</div>
    </div>
    <div class="step-item">
      <div class="step-num">4</div>
      <div class="step-title">Close the Deal</div>
      <div class="step-desc">Complete your transaction with confidence and move into your new property!</div>
    </div>
  </div>
</div>

<!-- ===== CTA ===== -->
<div class="cta-section">
  <h2>Ready to Get Started?</h2>
  <p>Join thousands of satisfied customers who trust HomeLandBD for their real estate needs.</p>
  <div class="cta-btns">
    <a href="buy.php" class="cta-btn cta-btn-white">🏠 Browse Properties</a>
    <a href="invest.php" class="cta-btn cta-btn-outline">📈 Start Investing</a>
  </div>
</div>

<?php require 'includes/footer.php'; ?>
