<?php
require 'config.php';

// ---- Filters (all optional, all validated) ----
$types  = ['villa','apartment','house','commercial','land'];
$prices = [
    ''            => 'Any price',
    '0-5000000'   => 'Under ৳50 Lakh',
    '5000000-20000000'  => '৳50 Lakh – 2 Cr',
    '20000000-80000000' => '৳2 Cr – 8 Cr',
    '80000000-'   => 'Above ৳8 Cr',
];
$sorts = ['new' => 'Newest first', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'area_desc' => 'Largest first'];

$q     = mb_substr(trim($_GET['q'] ?? ''), 0, 80);
$type  = in_array($_GET['type'] ?? '', $types, true) ? $_GET['type'] : '';
$price = array_key_exists($_GET['price'] ?? '', $prices) ? ($_GET['price'] ?? '') : '';
$beds  = max(0, min(6, (int)($_GET['beds'] ?? 0)));
$sort  = array_key_exists($_GET['sort'] ?? '', $sorts) ? $_GET['sort'] : 'new';
$page  = max(1, (int)($_GET['page'] ?? 1));
$per   = 12;

$where  = ["status = 'available'"];
$params = [];
if ($q !== '') {
    $where[] = '(title LIKE ? OR city LIKE ? OR address LIKE ? OR state LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
}
if ($type) { $where[] = 'type = ?'; $params[] = $type; }
if ($price) {
    [$min, $max] = array_map('intval', explode('-', $price . '-'));
    if ($min) { $where[] = 'price >= ?'; $params[] = $min; }
    if ($max) { $where[] = 'price < ?';  $params[] = $max; }
}
if ($beds) { $where[] = 'bedrooms >= ?'; $params[] = $beds; }

$order = match ($sort) {
    'price_asc'  => 'price ASC',
    'price_desc' => 'price DESC',
    'area_desc'  => 'area DESC',
    default      => 'featured DESC, created_at DESC',
};
$whereSql = implode(' AND ', $where);

$count = db()->prepare("SELECT COUNT(*) FROM properties WHERE $whereSql");
$count->execute($params);
$total = (int)$count->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$page  = min($page, $pages);

$stmt = db()->prepare("SELECT * FROM properties WHERE $whereSql ORDER BY $order LIMIT $per OFFSET " . (($page - 1) * $per));
$stmt->execute($params);
$props  = $stmt->fetchAll();
$wished = wished_ids();

$state = compact('q','type','price','beds','sort');
$qs = fn(array $over) => url('buy.php?' . http_build_query(array_filter(array_merge($state, $over), fn($v) => $v !== '' && $v !== 0 && $v !== null && $v !== 'new')));
$hasFilters = $q || $type || $price || $beds;

$pageTitle  = 'Buy property';
$activePage = 'buy';
require 'includes/header.php';
?>

<section class="page-head">
  <div class="wrap">
    <div class="crumbs"><a href="<?= url('index.php') ?>">Home</a><?= icon('chev-r', 14) ?><span>Buy</span></div>
    <h1><?= $q ? 'Property in <em>' . e($q) . '</em>' : 'Property for sale' ?></h1>
    <p class="lede">Homes, land and commercial space from owners across Bangladesh. Every listing shows the asking price up front.</p>
  </div>
</section>

<section class="wrap" style="padding-top:32px">
  <form class="filters" method="get" action="<?= url('buy.php') ?>" id="filterForm">
    <label class="f-search"><?= icon('search', 18) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="City, area or keyword" aria-label="Search"></label>
    <select name="type" aria-label="Type" data-autosubmit>
      <option value="">All types</option>
      <?php foreach ($types as $t): ?><option value="<?= $t ?>" <?= $type === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?>
    </select>
    <select name="price" aria-label="Price" data-autosubmit>
      <?php foreach ($prices as $k => $label): ?><option value="<?= $k ?>" <?= $price === $k ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
    </select>
    <select name="beds" aria-label="Bedrooms" data-autosubmit>
      <option value="">Any beds</option>
      <?php foreach ([1,2,3,4,5] as $n): ?><option value="<?= $n ?>" <?= $beds === $n ? 'selected' : '' ?>><?= $n ?>+ beds</option><?php endforeach; ?>
    </select>
    <input type="hidden" name="sort" value="<?= e($sort) ?>">
    <button class="btn btn-primary" type="submit">Search</button>
  </form>

  <div class="result-bar">
    <span><strong style="color:var(--ink)"><?= number_format($total) ?></strong> <?= $total === 1 ? 'property' : 'properties' ?><?php if ($hasFilters): ?> · <a href="<?= url('buy.php') ?>" class="text-link" style="font-weight:500">Clear filters</a><?php endif; ?></span>
    <form method="get" action="<?= url('buy.php') ?>" class="row">
      <?php foreach (compact('q','type','price','beds') as $k => $v) if ($v !== '' && $v !== 0): ?><input type="hidden" name="<?= $k ?>" value="<?= e((string)$v) ?>"><?php endif; ?>
      <label for="sort" class="small">Sort</label>
      <select id="sort" name="sort" class="select" style="height:40px;width:auto;border-radius:999px" data-autosubmit>
        <?php foreach ($sorts as $k => $label): ?><option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
      </select>
    </form>
  </div>

  <div class="chips" style="margin:-8px 0 34px">
    <a href="<?= $qs(['type' => '', 'page' => null]) ?>" class="chip <?= $type === '' ? 'active' : '' ?>">All</a>
    <?php foreach ($types as $t): ?>
      <a href="<?= $qs(['type' => $t, 'page' => null]) ?>" class="chip <?= $type === $t ? 'active' : '' ?>"><?= ucfirst($t) ?></a>
    <?php endforeach; ?>
  </div>

  <?php if (!$props): ?>
    <div class="empty">
      <div class="ring"><?= icon('search', 28) ?></div>
      <h3>Nothing matches those filters</h3>
      <p>Try a nearby area, a wider price range or fewer bedrooms.</p>
      <a href="<?= url('buy.php') ?>" class="btn btn-primary">Show all properties</a>
    </div>
  <?php else: ?>
    <div class="cards">
      <?php foreach ($props as $p) echo property_card($p, in_array((int)$p['id'], $wished, true), 'reveal'); ?>
    </div>

    <?php if ($pages > 1): ?>
      <nav class="row" style="justify-content:center;margin-top:56px" aria-label="Pages">
        <?php if ($page > 1): ?><a class="icon-btn" href="<?= $qs(['page' => $page - 1]) ?>" aria-label="Previous page"><?= icon('arrow-l', 18) ?></a><?php endif; ?>
        <?php for ($i = 1; $i <= $pages; $i++): ?>
          <a class="chip <?= $i === $page ? 'active' : '' ?>" href="<?= $qs(['page' => $i]) ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($page < $pages): ?><a class="icon-btn" href="<?= $qs(['page' => $page + 1]) ?>" aria-label="Next page"><?= icon('arrow-r', 18) ?></a><?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>

<?php
require 'includes/footer.php';
