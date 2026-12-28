<?php
require 'config.php';
release_expired_reservations();

$hotels = db()->query("SELECT * FROM hotels WHERE status = 'available' ORDER BY expected_roi DESC")->fetchAll();
$stats  = db()->query("
    SELECT COUNT(*) AS n, ROUND(AVG(expected_roi),1) AS roi,
           COALESCE(SUM(total_shares * price_per_share),0) AS value,
           COALESCE(SUM(total_shares - sold_shares),0) AS left_shares,
           MIN(price_per_share) AS min_price
    FROM hotels WHERE status = 'available'")->fetch();

$pageTitle  = 'Hotel investment';
$activePage = 'invest';
require 'includes/header.php';
?>

<section class="page-head" style="border-bottom:0">
  <div class="wrap">
    <div class="crumbs"><a href="<?= url('index.php') ?>">Home</a><?= icon('chev-r', 14) ?><span>Invest</span></div>
    <div class="row between wrap-row" style="align-items:flex-end;gap:30px">
      <div>
        <h1>Own a share of a <em>working</em> hotel.</h1>
        <p class="lede">Shares start at <?= formatPrice((float)$stats['min_price']) ?>. Returns come from the hotel's operating profit and are paid yearly.</p>
      </div>
      <a href="#how" class="text-link">How it works <?= icon('arrow-r', 16) ?></a>
    </div>
  </div>
</section>

<section class="wrap">
  <div class="kpis reveal">
    <div class="kpi"><div class="k">Open hotels</div><div class="v num"><?= (int)$stats['n'] ?></div></div>
    <div class="kpi"><div class="k">Average expected yield</div><div class="v num"><?= (float)$stats['roi'] ?>%</div></div>
    <div class="kpi"><div class="k">Total asset value</div><div class="v num">৳<?= number_format((float)$stats['value'] / 1e7, 1) ?> Cr</div></div>
    <div class="kpi"><div class="k">Shares still available</div><div class="v num"><?= number_format((int)$stats['left_shares']) ?></div></div>
  </div>

  <div class="grid" style="margin-top:56px;gap:28px">
    <?php foreach ($hotels as $h):
      $left = (int)$h['total_shares'] - (int)$h['sold_shares'];
      $pct  = $h['total_shares'] ? round($h['sold_shares'] / $h['total_shares'] * 100) : 0;
      $amen = json_decode($h['amenities'] ?? '[]', true) ?: []; ?>
      <article class="h-card reveal">
        <a href="<?= url('hotel-detail.php?id=' . (int)$h['id']) ?>" class="p-media"><img src="<?= e(imageFor($h, 'hotel')) ?>" alt="<?= e($h['name']) ?>" loading="lazy"><span class="p-tag"><?= e($h['location']) ?></span></a>
        <div class="h-body">
          <h3><a href="<?= url('hotel-detail.php?id=' . (int)$h['id']) ?>"><?= e($h['name']) ?></a></h3>
          <p class="muted" style="margin-top:10px"><?= e(mb_strimwidth((string)$h['description'], 0, 170, '…')) ?></p>
          <div class="h-metrics">
            <div><div class="k">Per share</div><div class="v num"><?= shortPrice((float)$h['price_per_share']) ?></div></div>
            <div><div class="k">Expected yield</div><div class="v num" style="color:var(--forest-3)"><?= (float)$h['expected_roi'] ?>%</div></div>
            <div><div class="k">Shares left</div><div class="v num"><?= number_format($left) ?></div></div>
          </div>
          <div class="progress"><i style="width:<?= $pct ?>%"></i></div>
          <p class="small muted" style="margin-top:8px"><?= $pct ?>% of <?= number_format((int)$h['total_shares']) ?> shares owned</p>
          <div class="tags"><?php foreach ($amen as $a): ?><span class="tag"><?= e($a) ?></span><?php endforeach; ?></div>
          <div class="h-foot">
            <a class="btn btn-primary" href="<?= url('hotel-detail.php?id=' . (int)$h['id'] . '#invest') ?>">Invest <?= icon('arrow-r', 16, 'ic-move') ?></a>
            <a class="btn btn-ghost" href="<?= url('hotel-detail.php?id=' . (int)$h['id']) ?>">Details</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
    <?php if (!$hotels): ?><div class="empty"><div class="ring"><?= icon('hotel', 28) ?></div><h3>No hotels are open right now</h3><p>New offerings are added every few months.</p></div><?php endif; ?>
  </div>

  <div id="how" class="section-sm" style="margin-top:60px">
    <p class="eyebrow">How it works</p>
    <div class="steps" style="margin-top:22px">
      <div class="step"><div class="n">01</div><h3>Reserve shares</h3><p>Pick a hotel and the number of shares. Your reservation is held for 48 hours.</p></div>
      <div class="step"><div class="n">02</div><h3>Pay and confirm</h3><p>Pay by bKash, Nagad or bank transfer with your reference code. We confirm within one working day.</p></div>
      <div class="step"><div class="n">03</div><h3>Receive returns</h3><p>Profit is distributed yearly in proportion to your shares. Track it from your profile.</p></div>
    </div>
    <p class="small muted" style="margin-top:28px;max-width:80ch"><?= icon('info', 15) ?> Expected yields are projections, not guarantees. This is a portfolio demo – no real money is collected.</p>
  </div>
</section>

<?php require 'includes/footer.php'; ?>
