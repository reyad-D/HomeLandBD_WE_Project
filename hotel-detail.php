<?php
require 'config.php';
release_expired_reservations();

$id = (int)($_GET['id'] ?? 0);
$s  = db()->prepare('SELECT * FROM hotels WHERE id = ?');
$s->execute([$id]);
$hotel = $s->fetch();
if (!$hotel) { flash('error', 'Hotel not found.'); redirect('invest.php'); }

$amen  = json_decode($hotel['amenities'] ?? '[]', true) ?: [];
$left  = (int)$hotel['total_shares'] - (int)$hotel['sold_shares'];
$pct   = $hotel['total_shares'] ? round($hotel['sold_shares'] / $hotel['total_shares'] * 100) : 0;
$price = (float)$hotel['price_per_share'];
$roi   = (float)$hotel['expected_roi'];
$open  = $hotel['status'] === 'available' && $left > 0;

$mine = null;
if (isLoggedIn()) {
    $m = db()->prepare("SELECT COALESCE(SUM(shares),0) AS shares, COALESCE(SUM(total_amount),0) AS amount FROM investments WHERE user_id = ? AND hotel_id = ? AND payment_status <> 'failed'");
    $m->execute([$_SESSION['user_id'], $id]);
    $mine = $m->fetch();
}

$recent = db()->prepare("SELECT u.first_name, u.last_name, i.shares, i.created_at FROM investments i JOIN users u ON u.id = i.user_id WHERE i.hotel_id = ? AND i.payment_status <> 'failed' ORDER BY i.created_at DESC LIMIT 5");
$recent->execute([$id]);
$recent = $recent->fetchAll();

$others = db()->prepare("SELECT * FROM hotels WHERE id <> ? AND status = 'available' ORDER BY expected_roi DESC LIMIT 2");
$others->execute([$id]);
$others = $others->fetchAll();

$pageTitle  = $hotel['name'];
$activePage = 'invest';
require 'includes/header.php';
?>

<section class="wrap" style="padding-top:28px">
  <div class="crumbs"><a href="<?= url('index.php') ?>">Home</a><?= icon('chev-r', 14) ?><a href="<?= url('invest.php') ?>">Invest</a><?= icon('chev-r', 14) ?><span><?= e($hotel['name']) ?></span></div>
  <div class="gallery" style="grid-template-columns:1fr;height:min(60vh,560px)">
    <div><img src="<?= e(imageFor($hotel, 'hotel')) ?>" alt="<?= e($hotel['name']) ?>"></div>
  </div>

  <div class="detail-head">
    <div>
      <div class="row" style="gap:8px;margin-bottom:14px"><span class="badge"><?= e($hotel['location']) ?></span><?= status_badge($open ? 'available' : 'closed') ?></div>
      <h1 class="display-sm"><?= e($hotel['name']) ?></h1>
    </div>
    <div class="detail-side">
      <div class="detail-price num"><?= $roi ?>%</div>
      <p class="muted small" style="margin-top:8px">expected yearly return</p>
    </div>
  </div>

  <div class="split">
    <div>
      <div class="specs reveal">
        <div class="spec"><div class="k">Per share</div><div class="v num"><?= shortPrice($price) ?></div></div>
        <div class="spec"><div class="k">Total shares</div><div class="v num"><?= number_format((int)$hotel['total_shares']) ?></div></div>
        <div class="spec"><div class="k">Shares left</div><div class="v num"><?= number_format($left) ?></div></div>
        <div class="spec"><div class="k">Asset value</div><div class="v num">৳<?= number_format($price * $hotel['total_shares'] / 1e7, 1) ?> Cr</div></div>
      </div>
      <div style="margin-top:22px"><div class="progress"><i style="width:<?= $pct ?>%"></i></div><p class="small muted" style="margin-top:8px"><?= $pct ?>% of shares already owned</p></div>

      <h2 class="form-section" style="font-size:1.6rem">About the hotel</h2>
      <div class="prose"><?= nl2br(e((string)$hotel['description'])) ?></div>

      <?php if ($amen): ?>
        <h2 class="form-section" style="font-size:1.6rem">Facilities</h2>
        <div class="tags"><?php foreach ($amen as $a): ?><span class="tag" style="font-size:.9rem;padding:8px 14px"><?= e($a) ?></span><?php endforeach; ?></div>
      <?php endif; ?>

      <h2 class="form-section" style="font-size:1.6rem">Investment details</h2>
      <div class="facts">
        <div class="fact"><span>Price per share</span><span class="num"><?= formatPrice($price) ?></span></div>
        <div class="fact"><span>Expected annual return</span><span class="num"><?= $roi ?>%</span></div>
        <div class="fact"><span>Total shares</span><span class="num"><?= number_format((int)$hotel['total_shares']) ?></span></div>
        <div class="fact"><span>Shares sold</span><span class="num"><?= number_format((int)$hotel['sold_shares']) ?></span></div>
        <div class="fact"><span>Total hotel value</span><span class="num"><?= formatPrice($price * $hotel['total_shares']) ?></span></div>
        <div class="fact"><span>Capital raised</span><span class="num"><?= formatPrice($price * $hotel['sold_shares']) ?></span></div>
        <div class="fact"><span>Funded</span><span class="num"><?= $pct ?>%</span></div>
        <div class="fact"><span>Minimum investment</span><span class="num"><?= formatPrice($price) ?> (1 share)</span></div>
      </div>

      <?php if ($mine && $mine['shares'] > 0): ?>
        <h2 class="form-section" style="font-size:1.6rem">Your investment</h2>
        <div class="specs">
          <div class="spec"><div class="k">Shares owned</div><div class="v num"><?= number_format((int)$mine['shares']) ?></div></div>
          <div class="spec"><div class="k">Amount invested</div><div class="v num"><?= shortPrice((float)$mine['amount']) ?></div></div>
          <div class="spec"><div class="k">Est. per year</div><div class="v num"><?= shortPrice($mine['amount'] * $roi / 100) ?></div></div>
          <div class="spec"><div class="k">Ownership</div><div class="v num"><?= rtrim(rtrim(number_format($mine['shares'] / max(1, $hotel['total_shares']) * 100, 3), '0'), '.') ?>%</div></div>
        </div>
      <?php endif; ?>

      <h2 class="form-section" style="font-size:1.6rem">Recent investors</h2>
      <?php if ($recent): ?>
        <div class="table-wrap"><table class="table"><thead><tr><th>Investor</th><th>Shares</th><th>Date</th></tr></thead><tbody>
          <?php foreach ($recent as $r): ?>
            <tr><td><?= e(mb_substr($r['first_name'], 0, 1) . '*** ' . mb_substr($r['last_name'], 0, 1) . '.') ?></td><td class="num"><?= number_format((int)$r['shares']) ?></td><td class="muted"><?= date('j M Y', strtotime($r['created_at'])) ?></td></tr>
          <?php endforeach; ?>
        </tbody></table></div>
      <?php else: ?><p class="muted">Be the first to invest in this hotel.</p><?php endif; ?>
    </div>

    <aside class="sticky" id="invest">
      <div class="panel">
        <h3 style="margin-bottom:4px">Reserve shares</h3>
        <p class="small muted" style="margin-bottom:20px"><?= formatPrice($price) ?> per share · <?= number_format($left) ?> left</p>
        <?php if ($mine && $mine['shares'] > 0): ?>
          <div class="notice notice-ok" style="margin-bottom:18px"><?= icon('check', 17) ?> You own <?= number_format((int)$mine['shares']) ?> shares (<?= formatPrice((float)$mine['amount']) ?>).</div>
        <?php endif; ?>

        <?php if (!$open): ?>
          <p class="muted">This offering is closed.</p>
        <?php else: ?>
          <label class="label" for="shareCount">Number of shares</label>
          <div class="stepper" style="margin:8px 0 18px">
            <button type="button" data-step="-1" aria-label="Fewer shares">−</button>
            <input type="number" id="shareCount" value="1" min="1" max="<?= min($left, 1000) ?>" inputmode="numeric">
            <button type="button" data-step="1" aria-label="More shares">+</button>
          </div>
          <div class="calc">
            <div class="row-k"><span>You invest</span><b id="cTotal" class="num"></b></div>
            <div class="row-k"><span>Expected per year</span><b id="cYear" class="num"></b></div>
            <div class="row-k"><span>Expected per month</span><b id="cMonth" class="num"></b></div>
            <div class="row-k"><span>Value after 5 years*</span><b id="cFive" class="num"></b></div>
          </div>
          <p class="label" style="margin:20px 0 8px">Pay with</p>
          <div class="pay-opts">
            <?php foreach (['bKash','Nagad','Bank Transfer'] as $i => $m): ?>
              <label class="pay-opt"><input type="radio" name="pay" value="<?= $m ?>" <?= $i === 0 ? 'checked' : '' ?>><span><?= $m ?></span></label>
            <?php endforeach; ?>
          </div>
          <?php if (isLoggedIn()): ?>
            <button class="btn btn-primary btn-lg btn-block" id="investBtn" style="margin-top:20px">Reserve shares</button>
          <?php else: ?>
            <a class="btn btn-primary btn-lg btn-block" style="margin-top:20px" href="<?= url('auth.php?redirect=' . urlencode('hotel-detail.php?id=' . $id)) ?>">Sign in to invest</a>
          <?php endif; ?>
          <p class="small muted" style="margin-top:12px">* Simple return, not compounded. Projections only.</p>
        <?php endif; ?>
        <button class="btn btn-ghost btn-block" style="margin-top:12px" data-copy-link><?= icon('share', 16) ?> Share this opportunity</button>
      </div>
    </aside>
  </div>
</section>

<?php if ($others): ?>
<section class="section-sm" style="margin-top:60px;border-top:1px solid var(--line)">
  <div class="wrap">
    <h2 style="margin:30px 0 30px">Other open hotels</h2>
    <div class="grid g-2">
      <?php foreach ($others as $o): ?>
        <a class="p-card reveal" href="<?= url('hotel-detail.php?id=' . (int)$o['id']) ?>">
          <div class="p-media"><img src="<?= e(imageFor($o, 'hotel')) ?>" alt="" loading="lazy"><span class="p-tag"><?= e($o['location']) ?></span></div>
          <div class="p-body"><div class="p-top"><h3 class="p-title"><?= e($o['name']) ?></h3><span class="p-price num"><?= (float)$o['expected_roi'] ?>%</span></div><div class="p-loc"><?= formatPrice((float)$o['price_per_share']) ?> per share</div></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="modal" id="doneModal" aria-hidden="true" role="dialog" aria-labelledby="doneTitle">
  <div class="modal-box">
    <div class="modal-head"><div><p class="eyebrow">Reservation received</p><h3 id="doneTitle" class="display-sm" style="font-size:2rem">Shares reserved</h3></div><button class="icon-btn" data-close aria-label="Close"><?= icon('x', 18) ?></button></div>
    <p class="muted" id="doneMsg"></p>
    <div class="calc" style="margin:20px 0">
      <div class="row-k"><span>Reference</span><b id="dRef" class="num"></b></div>
      <div class="row-k"><span>Amount</span><b id="dAmt" class="num"></b></div>
      <div class="row-k"><span>Method</span><b id="dMethod"></b></div>
    </div>
    <p class="small muted">Use the reference as the payment note. Status changes to “paid” once our team confirms. Demo site – please don't send real money.</p>
    <div class="row" style="margin-top:22px"><a href="<?= url('profile.php#investments') ?>" class="btn btn-primary">View my investments</a><button class="btn btn-ghost" data-close>Close</button></div>
  </div>
</div>

<?php
$cfg = json_encode(['price' => $price, 'roi' => $roi, 'max' => min($left, 1000), 'id' => $id]);
$extraJs = <<<JS
<script>
(function () {
  const C = $cfg;
  const inp = document.getElementById('shareCount');
  if (!inp) return;
  const tk = n => '৳' + Math.round(n).toLocaleString('en-IN');
  const clamp = () => { let v = parseInt(inp.value, 10) || 1; v = Math.max(1, Math.min(C.max, v)); inp.value = v; return v; };
  const calc = () => {
    const n = clamp(), total = n * C.price, year = total * C.roi / 100;
    cTotal.textContent = tk(total); cYear.textContent = tk(year); cMonth.textContent = tk(year / 12); cFive.textContent = tk(total + year * 5);
  };
  document.querySelectorAll('[data-step]').forEach(b => b.addEventListener('click', () => { inp.value = (parseInt(inp.value, 10) || 1) + Number(b.dataset.step); calc(); }));
  inp.addEventListener('input', () => { if (inp.value !== '') calc(); });
  inp.addEventListener('blur', calc);
  calc();
  const btn = document.getElementById('investBtn');
  if (btn) btn.addEventListener('click', async () => {
    btn.classList.add('is-loading');
    try {
      const pay = document.querySelector('input[name=pay]:checked').value;
      const r = await postJSON('api/invest.php', { hotel_id: C.id, shares: clamp(), payment: pay });
      doneMsg.textContent = r.shares + ' share' + (r.shares > 1 ? 's' : '') + ' in ' + r.hotel + ' are held for you for ' + r.hours + (r.hours > 1 ? ' hours.' : ' hour.');
      dRef.textContent = r.reference; dAmt.textContent = r.total; dMethod.textContent = r.method;
      openModal('doneModal');
      document.getElementById('doneModal').addEventListener('click', e => { if (e.target.closest('[data-close]') || e.target.id === 'doneModal') location.reload(); }, { once: true });
    } catch (e) { if (e.message !== 'auth') toast(e.message, 'error'); }
    finally { btn.classList.remove('is-loading'); }
  });
})();
</script>
JS;
require 'includes/footer.php';
