<?php
require 'config.php';

// The 8 development services from the original HomeLandBD, plus project types used on the board
$services = [
    ['Construction',          'crane',    'Full build projects, from foundation to handover'],
    ['Renovation',            'edit',     'Remodel, repair and upgrade an existing building'],
    ['Interior Design',       'sofa',     'Layout, finishes and furnishing that transform a space'],
    ['Landscaping',           'compass',  'Gardens, rooftops and outdoor beautification'],
    ['Electrical & Plumbing', 'layers',   'MEP systems, wiring, water and drainage'],
    ['Solar Installation',    'percent',  'Rooftop solar and green-energy retrofits'],
    ['Security Systems',      'shield',   'CCTV, access control and smart security'],
    ['Architecture',          'grid',     'Design, drawings and RAJUK planning approval'],
];
$devTypes  = array_merge(array_column($services, 0), ['Residential Building', 'Commercial Complex', 'Joint Venture']);
$timelines = ['Under 6 months','6–12 months','12–18 months','18–24 months','24+ months'];

$tab     = in_array($_GET['tab'] ?? '', ['submit','mine'], true) ? $_GET['tab'] : 'browse';
if ($tab === 'mine' && !isLoggedIn()) requireLogin();
$errors  = [];
$preType = in_array($_GET['type'] ?? '', $devTypes, true) ? $_GET['type'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();
    require_csrf();
    $action = $_POST['action'] ?? 'submit';

    // ---- Express interest in someone else's project ----
    if ($action === 'interest') {
        $rid = (int)($_POST['request_id'] ?? 0);
        $r = db()->prepare("SELECT user_id FROM development_requests WHERE id = ? AND status IN ('pending','reviewing','approved')");
        $r->execute([$rid]);
        $owner = $r->fetchColumn();
        if ($owner === false)                              flash('error', 'That project is no longer open.');
        elseif ((int)$owner === (int)$_SESSION['user_id']) flash('error', 'This is your own project.');
        else {
            $msg = mb_substr(trim($_POST['message'] ?? ''), 0, 500);
            db()->prepare('INSERT IGNORE INTO dev_interests (request_id, user_id, message) VALUES (?,?,?)')->execute([$rid, $_SESSION['user_id'], $msg ?: null]);
            flash('success', 'Your interest was sent. The owner can now see your contact details.');
        }
        redirect('development.php#p' . $rid);
    }

    // ---- Submit a new request ----
    deny_demo('development.php');
    $tab = 'submit';
    $in = [
        'title'       => trim($_POST['title'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'dev_type'    => in_array($_POST['dev_type'] ?? '', $devTypes, true) ? $_POST['dev_type'] : '',
        'budget'      => (float)str_replace(',', '', $_POST['budget'] ?? '0'),
        'timeline'    => in_array($_POST['timeline'] ?? '', $timelines, true) ? $_POST['timeline'] : '',
        'address'     => trim($_POST['address'] ?? ''),
        'city'        => trim($_POST['city'] ?? ''),
        'state'       => trim($_POST['state'] ?? ''),
        'land_area'   => max(0, (int)($_POST['land_area'] ?? 0)),
    ];
    if ($in['title'] === '' || mb_strlen($in['title']) > 200) $errors[] = 'Add a project title.';
    if ($in['description'] === '')                             $errors[] = 'Describe the project in a few lines.';
    if (!$in['dev_type'])                                      $errors[] = 'Choose the type of project.';
    if ($in['budget'] < 10000)                                 $errors[] = 'Enter an approximate budget in taka.';
    if (!$in['timeline'])                                      $errors[] = 'Choose a timeline.';
    if ($in['address'] === '' || $in['city'] === '')           $errors[] = 'Address and city are required.';
    if (mb_strlen($in['description']) > 5000)                  $errors[] = 'Description is too long.';

    [$docs, $docErrors] = save_uploaded_docs('documents');
    $errors = array_merge($errors, $docErrors);

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO development_requests (user_id,title,description,dev_type,budget,timeline,address,city,state,land_area) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute(array_merge([(int)$_SESSION['user_id']], array_values($in)));
        $rid = (int)$pdo->lastInsertId();
        $ins = $pdo->prepare('INSERT INTO dev_documents (request_id, original_name, stored_name, mime, size_bytes) VALUES (?,?,?,?,?)');
        foreach ($docs as $d) $ins->execute(array_merge([$rid], $d));
        $pdo->commit();
        flash('success', 'Request submitted' . ($docs ? ' with ' . count($docs) . ' document' . (count($docs) > 1 ? 's' : '') : '') . '. Our team will review it within two working days.');
        redirect('development.php?tab=mine');
    }
    delete_doc_files(array_column($docs, 1));   // validation failed: don't keep orphan files
}

$uid = isLoggedIn() ? (int)$_SESSION['user_id'] : 0;
if ($tab === 'mine') {
    $s = db()->prepare('SELECT dr.*, (SELECT COUNT(*) FROM dev_interests i WHERE i.request_id = dr.id) AS interests FROM development_requests dr WHERE user_id = ? ORDER BY created_at DESC');
    $s->execute([$uid]);
    $projects = $s->fetchAll();
    // documents and interested people for my own requests
    $ids = array_column($projects, 'id') ?: [0];
    $in  = implode(',', array_map('intval', $ids));
    $docsBy = []; foreach (db()->query("SELECT * FROM dev_documents WHERE request_id IN ($in) ORDER BY id") as $d) $docsBy[$d['request_id']][] = $d;
    $intBy  = []; foreach (db()->query("SELECT i.*, u.first_name, u.last_name, u.email, u.phone FROM dev_interests i JOIN users u ON u.id = i.user_id WHERE i.request_id IN ($in) ORDER BY i.created_at DESC") as $i) $intBy[$i['request_id']][] = $i;
} else {
    $s = db()->prepare("SELECT dr.*, u.first_name,
            (SELECT COUNT(*) FROM dev_interests i WHERE i.request_id = dr.id) AS interests,
            (SELECT COUNT(*) FROM dev_interests i WHERE i.request_id = dr.id AND i.user_id = ?) AS mine_interest
        FROM development_requests dr JOIN users u ON u.id = dr.user_id
        WHERE dr.status IN ('pending','reviewing','approved') ORDER BY dr.created_at DESC LIMIT 30");
    $s->execute([$uid]);
    $projects = $s->fetchAll();
}
$v = fn($k) => e((string)($_POST[$k] ?? ''));
$selType = $_POST['dev_type'] ?? $preType;

$pageTitle  = 'Development';
$activePage = 'dev';
require 'includes/header.php';
?>

<section class="page-head">
  <div class="wrap">
    <div class="crumbs"><a href="<?= url('index.php') ?>">Home</a><?= icon('chev-r', 14) ?><span>Development</span></div>
    <h1>Have land? Let's <em>build</em> on it.</h1>
    <p class="lede">Request construction, renovation or design work, or post a joint-venture project. Builders, architects and contractors review the board every week.</p>
  </div>
</section>

<section class="wrap" style="padding-top:44px">
  <p class="eyebrow">Development services</p>
  <div class="svc-grid">
    <?php foreach ($services as [$name, $ic, $sub]): ?>
      <a class="svc-tile reveal" href="<?= url('development.php?tab=submit&type=' . urlencode($name)) ?>#form">
        <span class="svc-ic"><?= icon($ic, 22) ?></span>
        <span><strong><?= e($name) ?></strong><span class="small muted"><?= e($sub) ?></span></span>
        <?= icon('arrow-r', 16, 'svc-go') ?>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<div style="margin-top:70px"><?= build_scene('Joint-venture development, step by step') ?></div>

<section class="wrap" style="padding-top:56px" id="form">
  <nav class="tabs">
    <a href="<?= url('development.php') ?>" class="<?= $tab === 'browse' ? 'active' : '' ?>">Project board</a>
    <?php if (isLoggedIn()): ?><a href="<?= url('development.php?tab=mine') ?>" class="<?= $tab === 'mine' ? 'active' : '' ?>">My requests</a><?php endif; ?>
    <a href="<?= url('development.php?tab=submit') ?>" class="<?= $tab === 'submit' ? 'active' : '' ?>">Submit a request</a>
  </nav>

  <?php if ($tab === 'submit'): ?>
    <?php if (!isLoggedIn()): ?>
      <div class="empty"><div class="ring"><?= icon('lock', 26) ?></div><h3>Sign in to submit a request</h3><p>We need a way to contact you about your project.</p>
        <a class="btn btn-primary" href="<?= url('auth.php?redirect=' . urlencode('development.php?tab=submit' . ($preType ? '&type=' . $preType : ''))) ?>">Sign in</a></div>
    <?php else: ?>
      <div class="split">
        <form class="panel" method="post" action="<?= url('development.php?tab=submit') ?>" enctype="multipart/form-data" data-once>
          <?= csrf_field() ?>
          <?= errors_box($errors) ?>
          <h3 class="form-section">Project details</h3>
          <div class="field"><label for="d-title">Project title <span class="req">*</span></label><input class="input" id="d-title" name="title" maxlength="200" required value="<?= $v('title') ?>" placeholder="e.g. 6-storey residential building on 5 katha"></div>
          <div class="field"><label for="d-desc">Project description <span class="req">*</span></label><textarea class="textarea" id="d-desc" name="description" maxlength="5000" required placeholder="Plot size, road width, what you'd like built, approvals already done…"><?= $v('description') ?></textarea></div>
          <div class="form-grid fg-2">
            <div class="field"><label for="d-type">Development type <span class="req">*</span></label><select class="select" id="d-type" name="dev_type" required><option value="">Choose…</option><?php foreach ($devTypes as $t): ?><option <?= $selType === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="d-time">Project timeline <span class="req">*</span></label><select class="select" id="d-time" name="timeline" required><option value="">Choose…</option><?php foreach ($timelines as $t): ?><option <?= ($_POST['timeline'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
          </div>
          <div class="form-grid fg-2">
            <div class="field"><label for="d-budget">Estimated budget (৳) <span class="req">*</span></label><input class="input num" id="d-budget" name="budget" inputmode="numeric" required value="<?= $v('budget') ?>" placeholder="45000000"></div>
            <div class="field"><label for="d-land">Land area (sqft)</label><input class="input" type="number" id="d-land" name="land_area" min="0" value="<?= $v('land_area') ?>"></div>
          </div>
          <h3 class="form-section">Location details</h3>
          <div class="field"><label for="d-addr">Street address <span class="req">*</span></label><input class="input" id="d-addr" name="address" required value="<?= $v('address') ?>"></div>
          <div class="form-grid fg-2">
            <div class="field"><label for="d-city">City <span class="req">*</span></label><input class="input" id="d-city" name="city" required value="<?= $v('city') ?>"></div>
            <div class="field"><label for="d-state">Division</label><input class="input" id="d-state" name="state" value="<?= $v('state') ?>"></div>
          </div>
          <h3 class="form-section">Supporting documents</h3>
          <div class="drop" tabindex="0" role="button" id="docDrop">
            <?= icon('doc', 26) ?>
            <strong>Upload land documents, surveys or plans</strong>
            <span class="small">PDF, JPG, PNG or WebP · up to 5 files · 10MB each · only you and our team can open them</span>
          </div>
          <input type="file" id="docInput" name="documents[]" multiple accept="application/pdf,image/jpeg,image/png,image/webp" hidden>
          <ul class="doc-list" id="docList"></ul>
          <button class="btn btn-primary btn-lg" type="submit" style="margin-top:22px">Submit development request <?= icon('arrow-r', 18, 'ic-move') ?></button>
        </form>
        <aside class="panel" style="background:var(--cream);border-color:var(--sand)">
          <h3 style="margin-bottom:14px">What happens next</h3>
          <div class="list-rows small">
            <p style="padding:12px 0"><strong>1. Review</strong><br><span class="muted">We check your details and documents, and may call you within two working days.</span></p>
            <p style="padding:12px 0"><strong>2. Matching</strong><br><span class="muted">Your request appears on the project board for vetted developers.</span></p>
            <p style="padding:12px 0"><strong>3. Proposals</strong><br><span class="muted">Interested partners press “Express interest”. You see their contact details under My requests.</span></p>
          </div>
        </aside>
      </div>
    <?php endif; ?>

  <?php else: ?>
    <?php if (!$projects): ?>
      <div class="empty"><div class="ring"><?= icon('crane', 28) ?></div><h3><?= $tab === 'mine' ? 'You have no requests yet' : 'No projects yet' ?></h3><p>Be the first to submit a development request.</p><a class="btn btn-primary" href="<?= url('development.php?tab=submit') ?>">Submit a request</a></div>
    <?php else: ?>
      <div class="grid g-2">
        <?php foreach ($projects as $p): $own = $uid && (int)$p['user_id'] === $uid; ?>
          <article class="panel reveal" id="p<?= (int)$p['id'] ?>">
            <div class="row between" style="margin-bottom:14px"><span class="badge"><?= e($p['dev_type']) ?></span><?= status_badge($p['status']) ?></div>
            <h3 style="font-size:1.5rem"><?= e($p['title']) ?></h3>
            <p class="p-loc" style="margin-top:8px"><?= icon('pin', 15) ?> <?= e(trim($p['address'] . ', ' . $p['city'], ', ')) ?></p>
            <?php if ($p['description']): ?><p class="muted" style="margin-top:14px"><?= e(mb_strimwidth($p['description'], 0, 220, '…')) ?></p><?php endif; ?>
            <div class="h-metrics" style="margin-bottom:0">
              <div><div class="k">Budget</div><div class="v num" style="font-size:1.15rem"><?= shortPrice((float)$p['budget']) ?></div></div>
              <div><div class="k">Timeline</div><div class="v" style="font-size:1.15rem"><?= e($p['timeline']) ?></div></div>
              <div><div class="k">Land</div><div class="v num" style="font-size:1.15rem"><?= $p['land_area'] ? number_format((int)$p['land_area']) . ' sqft' : '—' ?></div></div>
            </div>

            <?php if ($tab === 'mine'): ?>
              <?php if (!empty($docsBy[$p['id']])): ?>
                <p class="label" style="margin-top:18px">Documents</p>
                <ul class="doc-list"><?php foreach ($docsBy[$p['id']] as $d): ?><li><a href="<?= url('doc.php?id=' . (int)$d['id']) ?>" target="_blank" rel="noopener"><?= icon('doc', 15) ?> <?= e($d['original_name']) ?></a><span class="muted"><?= number_format($d['size_bytes'] / 1024 / 1024, 1) ?> MB</span></li><?php endforeach; ?></ul>
              <?php endif; ?>
              <p class="label" style="margin-top:18px">Interested developers (<?= (int)$p['interests'] ?>)</p>
              <?php if (empty($intBy[$p['id']])): ?><p class="small muted">No one yet – most projects get their first response within a week.</p>
              <?php else: ?><div class="list-rows small"><?php foreach ($intBy[$p['id']] as $i):
                if (is_demo_user()) $i = array_merge($i, ['last_name' => '', 'email' => '', 'phone' => '', 'message' => '']); ?>
                <div style="padding:10px 0"><strong><?= e($i['first_name'] . ' ' . $i['last_name']) ?></strong> · <?php if ($i['email']): ?><a class="text-link" style="border:0" href="mailto:<?= e($i['email']) ?>"><?= e($i['email']) ?></a><?php else: ?><span class="muted">contact details hidden</span><?php endif; ?><?= $i['phone'] ? ' · ' . e($i['phone']) : '' ?><?php if ($i['message']): ?><br><span class="muted"><?= e($i['message']) ?></span><?php endif; ?></div>
              <?php endforeach; ?></div><?php endif; ?>
            <?php endif; ?>

            <div class="row between" style="margin-top:18px;padding-top:14px;border-top:1px solid var(--line);flex-wrap:wrap">
              <span class="small muted">Posted <?= date('j M Y', strtotime($p['created_at'])) ?><?= $tab !== 'mine' ? ' by ' . e($p['first_name']) : '' ?> · <?= (int)$p['interests'] ?> interested</span>
              <?php if ($tab !== 'mine'): ?>
                <?php if ($own): ?><span class="badge">Your project</span>
                <?php elseif (!empty($p['mine_interest'])): ?><span class="badge badge-ok">Interest sent</span>
                <?php elseif (!isLoggedIn()): ?><a class="btn btn-ghost btn-sm" href="<?= url('auth.php?redirect=development.php') ?>">Express interest</a>
                <?php else: ?><button class="btn btn-primary btn-sm" data-open="interestModal" data-rid="<?= (int)$p['id'] ?>" data-title="<?= e($p['title']) ?>">Express interest</button><?php endif; ?>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>

<?php if (isLoggedIn() && $tab === 'browse'): ?>
<div class="modal" id="interestModal" aria-hidden="true" role="dialog" aria-labelledby="intTitle">
  <form class="modal-box" method="post" action="<?= url('development.php') ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="interest"><input type="hidden" name="request_id" id="intRid">
    <div class="modal-head"><div><p class="eyebrow">Express interest</p><h3 id="intTitle"></h3></div><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x', 18) ?></button></div>
    <p class="muted small" style="margin-bottom:16px">The project owner will see your name, email and phone number.</p>
    <div class="field"><label for="intMsg">Short message (optional)</label><textarea class="textarea" id="intMsg" name="message" maxlength="500" style="min-height:100px" placeholder="Your company, similar projects you've done, how soon you could start…"></textarea></div>
    <div class="row"><button class="btn btn-primary" type="submit">Send interest</button><button class="btn btn-ghost" type="button" data-close>Cancel</button></div>
  </form>
</div>
<?php endif; ?>

<?php
$extraJs = <<<'JS'
<script>
document.querySelectorAll('[data-rid]').forEach(b => b.addEventListener('click', () => {
  document.getElementById('intRid').value = b.dataset.rid;
  document.getElementById('intTitle').textContent = b.dataset.title;
}));
(function () {
  const drop = document.getElementById('docDrop'), input = document.getElementById('docInput'), list = document.getElementById('docList');
  if (!drop) return;
  const ok = /^(application\/pdf|image\/(jpeg|png|webp))$/;
  const render = () => {
    list.innerHTML = '';
    const files = Array.from(input.files);
    if (files.length > 5) toast('Up to 5 documents, please', 'error');
    files.forEach(f => {
      const li = document.createElement('li');
      const bad = !ok.test(f.type) || f.size > 10 * 1024 * 1024;
      li.textContent = f.name;
      const s = document.createElement('span'); s.className = bad ? 'err' : 'muted';
      s.textContent = bad ? (f.size > 10 * 1024 * 1024 ? 'over 10MB' : 'not allowed') : (f.size / 1048576).toFixed(1) + ' MB';
      li.appendChild(s); list.appendChild(li);
    });
  };
  drop.addEventListener('click', () => input.click());
  drop.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); } });
  input.addEventListener('change', render);
  ['dragenter','dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('drag'); }));
  ['dragleave','drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('drag'); }));
  drop.addEventListener('drop', e => { input.files = e.dataTransfer.files; render(); });
})();
</script>
JS;
require 'includes/footer.php';
