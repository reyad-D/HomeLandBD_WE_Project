<?php
require 'config.php';
if (isLoggedIn()) redirect('home.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>HomeLandBD – Your Gateway to Real Estate Success</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="styles.css" />
  <style>
    .landing-nav {
      height:56px; background:white; border-bottom:1px solid #e5e7eb;
      display:flex; align-items:center; justify-content:space-between;
      padding:0 32px; position:sticky; top:0; z-index:100;
    }
    .hero-badge {
      display:inline-block; background:#dcfce7; color:#15803d;
      font-size:0.78rem; font-weight:700; padding:5px 14px;
      border-radius:20px; margin-bottom:18px;
    }
    .landing-hero { padding:80px 20px 60px; }
    .landing-hero h1 { font-size:2.8rem; }
    .hero-btns { display:flex; gap:12px; justify-content:center; flex-wrap:wrap; }
    .stats-row { display:flex; gap:40px; justify-content:center; margin-top:48px; flex-wrap:wrap; }
    .stat-item { text-align:center; }
    .stat-item .num { font-size:1.8rem; font-weight:800; color:var(--primary); }
    .stat-item .lbl { font-size:0.8rem; color:var(--gray-500); margin-top:2px; }
  </style>
</head>
<body>

<nav class="landing-nav">
  <a href="index.php" class="navbar-logo">
    <img src="/realestate/assets/logo/logo.jpg" alt="HomeLandBD" style="height:36px;object-fit:contain;" onerror="this.style.display='none'" /> HomeLandBD
  </a>
  <a href="auth.php" class="btn btn-primary">Get Started →</a>
</nav>

<section class="landing-hero text-center">
  <div class="hero-badge">🏡 Trusted by 10,000+ customers</div>
  <h1>Your Gateway to <span class="text-primary">Real Estate</span><br>Success</h1>
  <p style="color:var(--gray-600);max-width:480px;margin:16px auto 28px;font-size:1rem;">
    Buy, sell, develop, and invest in properties with confidence. Join thousands of satisfied customers.
  </p>
  <div class="hero-btns">
    <a href="auth.php?redirect=home.php" class="btn btn-primary btn-lg">Start Your Journey →</a>
    <a href="auth.php?redirect=buy.php" class="btn btn-outline btn-lg">Explore Properties</a>
  </div>
  <div class="stats-row">
    <div class="stat-item"><div class="num">10K+</div><div class="lbl">Happy Customers</div></div>
    <div class="stat-item"><div class="num">5K+</div><div class="lbl">Properties Listed</div></div>
    <div class="stat-item"><div class="num">৳2000 Cr+</div><div class="lbl">Transactions</div></div>
    <div class="stat-item"><div class="num">98%</div><div class="lbl">Satisfaction</div></div>
  </div>
</section>

<div class="landing-divider"></div>

<section style="padding:48px 20px;text-align:center;">
  <h2 style="margin-bottom:8px;">Everything You Need in Real Estate</h2>
  <p style="color:var(--gray-500);margin-bottom:36px;">Four powerful ways to grow your portfolio</p>
  <div class="landing-features">
    <a href="auth.php?redirect=buy.php" class="feature-card" style="text-decoration:none;color:inherit;">
      <div class="feat-icon" style="background:#dcfce7;color:#16a34a;margin:0 auto 14px;">🏠</div>
      <h3>Buy Property</h3>
      <p>Find your dream home from our curated listings across the country.</p>
    </a>
    <a href="auth.php?redirect=sell.php" class="feature-card" style="text-decoration:none;color:inherit;">
      <div class="feat-icon" style="background:#dbeafe;color:#2563eb;margin:0 auto 14px;">🏗</div>
      <h3>Sell Property</h3>
      <p>List your property and reach thousands of potential buyers.</p>
    </a>
    <a href="auth.php?redirect=development.php" class="feature-card" style="text-decoration:none;color:inherit;">
      <div class="feat-icon" style="background:#fef3c7;color:#d97706;margin:0 auto 14px;">🏚</div>
      <h3>Development</h3>
      <p>Request or post development projects with expert partners.</p>
    </a>
    <a href="auth.php?redirect=invest.php" class="feature-card" style="text-decoration:none;color:inherit;">
      <div class="feat-icon" style="background:#ede9fe;color:#7c3aed;margin:0 auto 14px;">📈</div>
      <h3>Invest</h3>
      <p>Invest in hotel shares and earn passive income.</p>
    </a>
  </div>
</section>

<div class="landing-divider"></div>
<footer class="footer">© <?= date('Y') ?> HomeLandBD. All rights reserved.</footer>

<div id="toast" class="toast"></div>
<script src="app.js"></script>
</body>
</html>
