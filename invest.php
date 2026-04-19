<?php
require 'config.php';

$hotels = db()->query("SELECT * FROM hotels ORDER BY id")->fetchAll();

$pageTitle  = 'Investment Opportunities';
$activePage = 'invest';
require 'includes/header.php';
?>

<style>
.invest-page-wrap { max-width: 1400px; margin: 0 auto; padding: 24px 20px 60px; }

/* How it works banner */
.invest-how-banner {
  background: linear-gradient(135deg,#f0fdf4,#e0f7ef);
  border: 1.5px solid #6ee7b7;
  border-radius: 14px;
  padding: 22px 28px;
  margin-bottom: 32px;
  display: flex;
  gap: 32px;
  align-items: flex-start;
  flex-wrap: wrap;
}
.invest-how-banner h2 { font-size: 1rem; font-weight: 800; color: #065f46; margin-bottom: 6px; }
.invest-how-banner p  { font-size: .84rem; color: #047857; line-height: 1.6; margin: 0; max-width: 680px; }
.invest-how-steps {
  display: flex; gap: 20px; flex-wrap: wrap; margin-top: 14px;
}
.invest-how-step {
  display: flex; align-items: center; gap: 8px;
  font-size: .8rem; color: #065f46; font-weight: 600;
}
.invest-step-dot {
  width: 22px; height: 22px; border-radius: 50%;
  background: #0d9f6e; color: #fff;
  font-size: .72rem; font-weight: 800;
  display: flex; align-items: center; justify-content: center; flex-shrink: 0;
}

.invest-section-title { font-size: 1.3rem; font-weight: 800; color: #1a1a2e; margin-bottom: 6px; }
.invest-section-sub   { font-size: .88rem; color: #6b7280; margin-bottom: 24px; }

.invest-card-grid {
  display: grid; grid-template-columns: repeat(3,1fr); gap: 24px;
}
@media(max-width:900px){ .invest-card-grid { grid-template-columns: repeat(2,1fr); } }
@media(max-width:560px){ .invest-card-grid { grid-template-columns: 1fr; } }

.invest-card {
  background: #fff; border-radius: 14px;
  box-shadow: 0 2px 12px rgba(0,0,0,.07);
  overflow: hidden; cursor: pointer;
  transition: transform .18s, box-shadow .18s;
  text-decoration: none; display: block; color: inherit;
}
.invest-card:hover { transform: translateY(-4px); box-shadow: 0 8px 28px rgba(0,0,0,.13); }
.invest-card-img   { width: 100%; height: 210px; object-fit: cover; display: block; }
.invest-card-body  { padding: 18px 20px 20px; }
.invest-card-name  { font-size: 1.05rem; font-weight: 700; color: #1a1a2e; margin-bottom: 4px; }
.invest-card-loc   { font-size: .84rem; color: #6b7280; margin-bottom: 10px; }
.invest-card-stars { display:flex; align-items:center; gap:6px; font-size:.88rem; font-weight:600; color:#374151; margin-bottom:10px; }
.invest-card-stars .stars { color: #f59e0b; letter-spacing: 1px; }
.invest-card-roi   { font-size: .82rem; color: #0d9f6e; font-weight: 700; }

.invest-empty { grid-column:1/-1; text-align:center; padding:60px 20px; color:var(--gray-400); }
.invest-empty div { font-size:3rem; margin-bottom:12px; }
</style>

<div class="invest-page-wrap">

  <!-- How it works banner -->
  <div class="invest-how-banner">
    <div style="flex:1;min-width:260px;">
      <h2>🤝 How HomeLandBD Investment Works</h2>
      <p>We are a <strong>trusted middleman</strong> between hotel companies and investors. Hotels list their available shares on our platform. You express your interest by booking — and we connect you directly with the hotel company to complete the deal.</p>
      <div class="invest-how-steps">
        <div class="invest-how-step"><div class="invest-step-dot">1</div> Browse hotels</div>
        <div class="invest-how-step"><div class="invest-step-dot">2</div> Submit booking interest</div>
        <div class="invest-how-step"><div class="invest-step-dot">3</div> We connect you</div>
        <div class="invest-how-step"><div class="invest-step-dot">4</div> Earn returns</div>
      </div>
    </div>
  </div>

  <div class="invest-section-title">Investment Opportunities</div>
  <div class="invest-section-sub">Click any hotel to view share details and submit your booking interest</div>

  <div class="invest-card-grid">
    <?php if (empty($hotels)): ?>
      <div class="invest-empty">
        <div>🏨</div>
        <p>No investment opportunities available right now.</p>
      </div>
    <?php else: ?>
      <?php foreach ($hotels as $i => $h):
        $imgNum  = ($i % 4) + 1;
        $imgSrc  = !empty($h['image']) ? e($h['image']) : 'assets/images/h' . $imgNum . '.png';
        $roi     = (float)$h['expected_roi'];
        $stars   = $roi >= 14 ? 5 : ($roi >= 11 ? 4 : 3);
        $starStr = str_repeat('★', $stars) . str_repeat('☆', 5 - $stars);
        $label   = $stars === 5 ? '5 Star' : ($stars === 4 ? '4 Star' : '3 Star');
        $avail   = $h['total_shares'] - $h['sold_shares'];
      ?>
        <a class="invest-card" href="hotel-detail.php?id=<?= $h['id'] ?>">
          <img class="invest-card-img"
               src="<?= $imgSrc ?>"
               alt="<?= e($h['name']) ?>"
               onerror="this.src='assets/images/h1.png'" />
          <div class="invest-card-body">
            <div class="invest-card-name"><?= e($h['name']) ?></div>
            <div class="invest-card-loc">📍 <?= e($h['location']) ?></div>
            <div class="invest-card-stars">
              <span class="stars"><?= $starStr ?></span>
              <span><?= $label ?></span>
            </div>
            <div class="invest-card-roi">
              ROI: <?= $roi ?>% &nbsp;·&nbsp; ৳<?= number_format((float)$h['price_per_share'],0) ?>/share &nbsp;·&nbsp; <?= number_format($avail) ?> left
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

</div>

<?php require 'includes/footer.php'; ?>
