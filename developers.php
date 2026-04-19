<?php
require 'config.php';
// Public page - no login required

$pageTitle  = 'Developers';
$activePage = 'developers';
require 'includes/header.php';
?>

<style>
/* ===== DEVELOPERS PAGE ===== */
.dev-page-hero {
  background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0d9f6e22 100%);
  padding: 60px 20px;
  text-align: center;
  color: white;
  position: relative;
  overflow: hidden;
}
.dev-page-hero::before {
  content: '';
  position: absolute;
  top: -60px; right: -60px;
  width: 300px; height: 300px;
  background: radial-gradient(circle, rgba(13,159,110,0.15) 0%, transparent 70%);
  border-radius: 50%;
}
.dev-page-hero::after {
  content: '';
  position: absolute;
  bottom: -80px; left: -40px;
  width: 250px; height: 250px;
  background: radial-gradient(circle, rgba(13,159,110,0.10) 0%, transparent 70%);
  border-radius: 50%;
}
.dev-hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: rgba(13,159,110,0.2);
  border: 1px solid rgba(13,159,110,0.4);
  color: #4ade80;
  padding: 6px 16px;
  border-radius: 20px;
  font-size: 0.82rem;
  font-weight: 700;
  margin-bottom: 20px;
  letter-spacing: 0.5px;
}
.dev-hero-title {
  font-size: 2.2rem;
  font-weight: 800;
  margin-bottom: 12px;
  position: relative;
  z-index: 1;
}
.dev-hero-title span { color: #4ade80; }
.dev-hero-sub {
  font-size: 1rem;
  color: rgba(255,255,255,0.7);
  max-width: 500px;
  margin: 0 auto;
  line-height: 1.7;
  position: relative;
  z-index: 1;
}

/* DEVELOPER CARDS */
.dev-cards-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 32px;
  max-width: 900px;
  margin: 48px auto;
  padding: 0 20px;
}
.dev-card {
  background: var(--white);
  border: 1.5px solid var(--gray-200);
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 4px 24px rgba(0,0,0,0.07);
  transition: all 0.3s ease;
}
.dev-card:hover {
  box-shadow: 0 12px 40px rgba(0,0,0,0.12);
  transform: translateY(-4px);
  border-color: var(--primary);
}
.dev-card-top {
  background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
  padding: 32px 24px;
  text-align: center;
  position: relative;
}
.dev-card-top::after {
  content: '';
  position: absolute;
  bottom: 0; left: 50%;
  transform: translateX(-50%);
  width: 60px; height: 3px;
  background: var(--primary);
  border-radius: 2px;
}
.dev-photo-wrap {
  width: 110px; height: 110px;
  border-radius: 50%;
  margin: 0 auto 16px;
  position: relative;
}
.dev-photo-wrap img {
  width: 100%; height: 100%;
  object-fit: cover;
  border-radius: 50%;
  border: 3px solid var(--primary);
}
.dev-photo-fallback {
  width: 100%; height: 100%;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--primary) 0%, #0a7d57 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2.2rem;
  font-weight: 800;
  color: white;
  border: 3px solid rgba(255,255,255,0.2);
}
.dev-online-dot {
  position: absolute;
  bottom: 6px; right: 6px;
  width: 18px; height: 18px;
  background: #22c55e;
  border-radius: 50%;
  border: 2px solid white;
}
.dev-name {
  font-size: 1.2rem;
  font-weight: 800;
  color: white;
  margin-bottom: 4px;
}
.dev-role {
  font-size: 0.82rem;
  color: #4ade80;
  font-weight: 600;
  letter-spacing: 0.3px;
}

/* CARD BODY */
.dev-card-body { padding: 24px; }
.dev-desc {
  font-size: 0.88rem;
  color: var(--gray-600);
  line-height: 1.75;
  margin-bottom: 20px;
}

/* SKILLS */
.dev-skills { display: flex; flex-wrap: wrap; gap: 7px; margin-bottom: 20px; }
.dev-skill {
  background: var(--primary-light);
  color: var(--primary);
  font-size: 0.72rem;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 20px;
  border: 1px solid rgba(13,159,110,0.2);
}

/* STATS ROW */
.dev-stats {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
  margin-bottom: 20px;
  padding: 14px;
  background: var(--gray-50);
  border-radius: var(--radius);
}
.dev-stat { text-align: center; }
.dev-stat-val { font-size: 1.1rem; font-weight: 800; color: var(--primary); }
.dev-stat-lbl { font-size: 0.68rem; color: var(--gray-400); margin-top: 1px; }

/* SOCIAL LINKS */
.dev-socials { display: flex; gap: 8px; }
.dev-social-btn {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 9px 12px;
  border-radius: 8px;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
  border: 1.5px solid var(--gray-200);
  background: var(--white);
  color: var(--gray-600);
  transition: all 0.2s ease;
  text-decoration: none;
}
.dev-social-btn:hover { border-color: var(--primary); color: var(--primary); background: var(--primary-light); }

/* TEAM SECTION */
.team-section {
  background: var(--gray-50);
  padding: 48px 20px;
  text-align: center;
  border-top: 1px solid var(--gray-200);
}
.team-section h2 { margin-bottom: 8px; }
.team-section p  { color: var(--gray-500); font-size: 0.9rem; max-width: 500px; margin: 0 auto 32px; }
.team-values {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
  max-width: 800px;
  margin: 0 auto;
}
.team-val-card {
  background: var(--white);
  border: 1.5px solid var(--gray-200);
  border-radius: var(--radius-lg);
  padding: 20px 14px;
  text-align: center;
  transition: all 0.2s ease;
}
.team-val-card:hover { border-color: var(--primary); box-shadow: var(--shadow); }
.team-val-icon { font-size: 1.6rem; margin-bottom: 10px; }
.team-val-title { font-weight: 700; font-size: 0.88rem; margin-bottom: 4px; }
.team-val-desc  { font-size: 0.75rem; color: var(--gray-500); line-height: 1.5; }

@media(max-width: 700px) {
  .dev-cards-grid { grid-template-columns: 1fr; gap: 20px; }
  .team-values    { grid-template-columns: repeat(2, 1fr); }
  .dev-hero-title { font-size: 1.6rem; }
  .dev-stats      { grid-template-columns: repeat(3, 1fr); }
}
</style>

<!-- BACK -->
<div style="max-width:1200px;margin:16px auto;padding:0 20px;">
  <button onclick="history.back()" class="btn btn-outline btn-sm">← Back</button>
</div>

<!-- HERO -->
<div class="dev-page-hero">
  <div class="dev-hero-badge">💻 Meet the Team</div>
  <h1 class="dev-hero-title">The <span>Developers</span> Behind<br>HomeLandBD</h1>
  <p class="dev-hero-sub">
    A passionate team of developers who built HomeLandBD from the ground up —
    crafting a seamless real estate experience for Bangladesh.
  </p>
</div>

<!-- DEVELOPER CARDS -->
<div class="dev-cards-grid">

  <!-- ===== DEVELOPER 1: MD. ZAMIRUL ISLAM REYAD ===== -->
  <div class="dev-card">
    <div class="dev-card-top">
      <div class="dev-photo-wrap">
        <img src="/realestate/assets/images/dev_reyad.jpg"
             alt="Md. Zamirul Islam Reyad"
             onerror="this.style.display='none';this.nextElementSibling.style.display='flex';" />
        <div class="dev-photo-fallback" style="display:none;">ZR</div>
        <div class="dev-online-dot"></div>
      </div>
      <div class="dev-name">Md. Zamirul Islam Reyad</div>
      <div class="dev-role">⚡ Lead Developer & Project Architect</div>
    </div>

    <div class="dev-card-body">
      <p class="dev-desc">
        Reyad is the lead developer and architect of HomeLandBD. He designed the
        entire system structure, built the backend with PHP &amp; MySQL, and crafted
        the user-facing interfaces. With a strong passion for clean code and elegant
        design, he ensures every feature works seamlessly and efficiently.
        He specializes in full-stack web development and real estate technology solutions.
      </p>

      <div class="dev-stats">
        <div class="dev-stat">
          <div class="dev-stat-val">50+</div>
          <div class="dev-stat-lbl">Files Built</div>
        </div>
        <div class="dev-stat">
          <div class="dev-stat-val">7+</div>
          <div class="dev-stat-lbl">Pages Created</div>
        </div>
        <div class="dev-stat">
          <div class="dev-stat-val">100%</div>
          <div class="dev-stat-lbl">Dedicated</div>
        </div>
      </div>

      <div class="dev-skills">
        <span class="dev-skill">PHP</span>
        <span class="dev-skill">MySQL</span>
        <span class="dev-skill">HTML5</span>
        <span class="dev-skill">CSS3</span>
        <span class="dev-skill">JavaScript</span>
        <span class="dev-skill">UI/UX Design</span>
        <span class="dev-skill">Database Design</span>
        <span class="dev-skill">REST API</span>
      </div>

      <div class="dev-socials">
        <a href="#" class="dev-social-btn" onclick="showToast('GitHub coming soon!','success');return false;">
          💻 GitHub
        </a>
        <a href="#" class="dev-social-btn" onclick="showToast('LinkedIn coming soon!','success');return false;">
          🔗 LinkedIn
        </a>
        <a href="mailto:reyad@homelandbd.com" class="dev-social-btn">
          📧 Email
        </a>
      </div>
    </div>
  </div>

  <!-- ===== DEVELOPER 2: IMRAN MUNSHI ===== -->
  <div class="dev-card">
    <div class="dev-card-top">
      <div class="dev-photo-wrap">
        <img src="/realestate/assets/images/dev_imran.jpg"
             alt="Imran Munshi"
             onerror="this.style.display='none';this.nextElementSibling.style.display='flex';" />
        <div class="dev-photo-fallback" style="display:none;">IM</div>
        <div class="dev-online-dot"></div>
      </div>
      <div class="dev-name">Imran Munshi</div>
      <div class="dev-role">🎨 Frontend Developer & UI Designer</div>
    </div>

    <div class="dev-card-body">
      <p class="dev-desc">
        Imran is the frontend developer and UI designer of HomeLandBD. He focuses
        on creating beautiful, responsive, and user-friendly interfaces that make
        browsing properties a delightful experience. His eye for design and attention
        to detail ensures every page looks stunning across all devices.
        He specializes in modern CSS, animations, and user experience design.
      </p>

      <div class="dev-stats">
        <div class="dev-stat">
          <div class="dev-stat-val">30+</div>
          <div class="dev-stat-lbl">UI Screens</div>
        </div>
        <div class="dev-stat">
          <div class="dev-stat-val">100%</div>
          <div class="dev-stat-lbl">Responsive</div>
        </div>
        <div class="dev-stat">
          <div class="dev-stat-val">⭐⭐⭐</div>
          <div class="dev-stat-lbl">Quality</div>
        </div>
      </div>

      <div class="dev-skills">
        <span class="dev-skill">HTML5</span>
        <span class="dev-skill">CSS3</span>
        <span class="dev-skill">JavaScript</span>
        <span class="dev-skill">Responsive Design</span>
        <span class="dev-skill">UI/UX</span>
        <span class="dev-skill">Figma</span>
        <span class="dev-skill">Animations</span>
        <span class="dev-skill">Bootstrap</span>
      </div>

      <div class="dev-socials">
        <a href="#" class="dev-social-btn" onclick="showToast('GitHub coming soon!','success');return false;">
          💻 GitHub
        </a>
        <a href="#" class="dev-social-btn" onclick="showToast('LinkedIn coming soon!','success');return false;">
          🔗 LinkedIn
        </a>
        <a href="mailto:imran@homelandbd.com" class="dev-social-btn">
          📧 Email
        </a>
      </div>
    </div>
  </div>

</div>

<!-- TEAM VALUES SECTION -->
<div class="team-section">
  <h2>Our Development Values</h2>
  <p>The principles we follow while building HomeLandBD</p>
  <div class="team-values">
    <div class="team-val-card">
      <div class="team-val-icon">⚡</div>
      <div class="team-val-title">Performance</div>
      <div class="team-val-desc">Fast, optimized code that loads quickly on any device</div>
    </div>
    <div class="team-val-card">
      <div class="team-val-icon">🔒</div>
      <div class="team-val-title">Security</div>
      <div class="team-val-desc">Secure authentication, encrypted passwords, SQL injection safe</div>
    </div>
    <div class="team-val-card">
      <div class="team-val-icon">📱</div>
      <div class="team-val-title">Responsive</div>
      <div class="team-val-desc">Works beautifully on mobile, tablet and desktop</div>
    </div>
    <div class="team-val-card">
      <div class="team-val-icon">🧹</div>
      <div class="team-val-title">Clean Code</div>
      <div class="team-val-desc">Well-structured, readable and maintainable codebase</div>
    </div>
  </div>

  <!-- BUILT WITH -->
  <div style="margin-top:40px;">
    <div style="font-size:0.82rem;color:var(--gray-400);margin-bottom:14px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;">
      Built With
    </div>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
      <?php
      $stack = [
        ['🐘','PHP 8.2','Backend'],
        ['🗄','MySQL','Database'],
        ['🌐','HTML5','Structure'],
        ['🎨','CSS3','Styling'],
        ['⚡','JavaScript','Interactivity'],
        ['🔧','XAMPP','Server'],
      ];
      foreach ($stack as [$icon,$name,$desc]):
      ?>
      <div style="background:var(--white);border:1.5px solid var(--gray-200);border-radius:10px;padding:12px 16px;text-align:center;min-width:90px;">
        <div style="font-size:1.4rem;margin-bottom:4px;"><?= $icon ?></div>
        <div style="font-weight:700;font-size:0.82rem;"><?= $name ?></div>
        <div style="font-size:0.7rem;color:var(--gray-400);"><?= $desc ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php require 'includes/footer.php'; ?>
