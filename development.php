<?php
require 'config.php';
requireLogin();

$errors  = [];
$tab     = $_GET['tab'] ?? 'browse';

// ---- Handle Submit Request ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tab     = 'submit';
    $title    = trim($_POST['title']       ?? '');
    $desc     = trim($_POST['description'] ?? '');
    $devType  = trim($_POST['dev_type']    ?? '');
    $budget   = trim($_POST['budget']      ?? '');
    $timeline = trim($_POST['timeline']    ?? '');
    $addr     = trim($_POST['address']     ?? '');
    $city     = trim($_POST['city']        ?? '');
    $state    = trim($_POST['state']       ?? '');
    $landArea = (int)($_POST['land_area']  ?? 0);

    if (!$title)   $errors[] = 'Project title is required.';
    if (!$devType) $errors[] = 'Development type is required.';
    if (!$budget || !is_numeric($budget)) $errors[] = 'Valid budget is required.';
    if (!$timeline) $errors[] = 'Project timeline is required.';
    if (!$addr || !$city) $errors[] = 'Address and city are required.';

    if (empty($errors)) {
        $stmt = db()->prepare("
            INSERT INTO development_requests
              (user_id, title, description, dev_type, budget, timeline,
               address, city, state, land_area)
            VALUES (?,?,?,?,?,?,?,?,?,?)
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $title, $desc, $devType, (float)$budget,
            $timeline, $addr, $city, $state, $landArea
        ]);
        flash('success', 'Development request submitted! We\'ll review it shortly. 🏗');
        redirect('development.php?tab=browse');
    }
}

// ---- Browse projects ----
$projects = db()->query(
    "SELECT dr.*, u.first_name, u.last_name
     FROM development_requests dr
     JOIN users u ON u.id = dr.user_id
     ORDER BY dr.created_at DESC LIMIT 20"
)->fetchAll();

$pageTitle  = 'Property Development';
$activePage = 'dev';
require 'includes/header.php';
?>

<main class="main-content">

  <!-- SERVICES GRID -->
  <h2 style="margin-bottom:16px;">Development Services</h2>
  <div class="dev-services">
    <?php
    $services = [
      ['🏗','Construction','Full build projects','#fee2e2','#dc2626'],
      ['🔧','Renovation','Remodel & upgrade','#fef3c7','#d97706'],
      ['🛋','Interior Design','Space transformation','#ede9fe','#7c3aed'],
      ['🌿','Landscaping','Outdoor beautification','#dcfce7','#16a34a'],
      ['⚡','Electrical & Plumbing','MEP systems','#fef9c3','#ca8a04'],
      ['☀','Solar Installation','Green energy','#ffedd5','#ea580c'],
      ['🔒','Security Systems','Smart security','#f1f5f9','#475569'],
      ['📐','Architecture','Design & planning','#dbeafe','#2563eb'],
    ];
    foreach ($services as [$icon,$name,$sub,$bg,$color]):
    ?>
      <div class="dev-service-item"
           onclick="document.querySelector('[data-pane=submit]') && document.querySelector('[data-pane=submit]').click(); document.getElementById('devTypeSelect').value='<?= $name ?>'; showToast('<?= $name ?> selected','success')">
        <div class="dev-svc-icon" style="background:<?= $bg ?>;color:<?= $color ?>"><?= $icon ?></div>
        <div><div class="dev-svc-name"><?= $name ?></div><div class="dev-svc-sub"><?= $sub ?></div></div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- PAGE HEADER -->
  <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;">
    <button class="back-btn" onclick="history.back()">←</button>
    <div>
      <div class="page-title">Property Development</div>
      <div class="page-sub">Request or post development projects</div>
    </div>
  </div>

  <!-- TABS -->
  <div class="tab-bar tab-group">
    <div class="tab-item <?= $tab==='browse'?'active':'' ?>" data-pane="browsePane">Browse Projects</div>
    <div class="tab-item <?= $tab==='submit'?'active':'' ?>" data-pane="submitPane" data-pane-trigger>Submit Request</div>
  </div>

  <!-- BROWSE PANE -->
  <div class="tab-pane <?= $tab==='browse'?'active':'' ?>" id="browsePane">
    <?php if (empty($projects)): ?>
      <div style="text-align:center;padding:50px;color:var(--gray-500);">
        <div style="font-size:2.5rem;margin-bottom:12px;">🏗</div>
        <h3>No projects yet</h3>
        <p style="margin-top:8px;">Be the first to submit a development request!</p>
      </div>
    <?php else: ?>
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:20px;">
        <?php foreach ($projects as $proj): ?>
          <div style="border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:18px;background:white;transition:all 0.2s ease;"
               onmouseover="this.style.boxShadow='0 8px 24px rgba(0,0,0,0.1)'"
               onmouseout="this.style.boxShadow=''">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
              <span style="font-weight:700;font-size:0.95rem;"><?= e($proj['title']) ?></span>
              <?php
                $statusColors = [
                  'pending'   => ['#fef3c7','#b45309'],
                  'reviewing' => ['#dbeafe','#2563eb'],
                  'approved'  => ['#dcfce7','#16a34a'],
                  'rejected'  => ['#fee2e2','#dc2626'],
                ];
                [$sbg, $scolor] = $statusColors[$proj['status']] ?? ['#f3f4f6','#374151'];
              ?>
              <span style="background:<?= $sbg ?>;color:<?= $scolor ?>;font-size:0.72rem;font-weight:700;padding:2px 8px;border-radius:20px;">
                <?= ucfirst(e($proj['status'])) ?>
              </span>
            </div>
            <div style="font-size:0.78rem;color:var(--gray-500);margin-bottom:6px;">
              📍 <?= e($proj['city'] . ', ' . $proj['state']) ?> &nbsp;•&nbsp; <?= e($proj['dev_type']) ?>
            </div>
            <?php if ($proj['description']): ?>
              <div style="font-size:0.82rem;color:var(--gray-600);margin-bottom:10px;line-height:1.5;">
                <?= e(substr($proj['description'], 0, 100)) ?><?= strlen($proj['description']) > 100 ? '...' : '' ?>
              </div>
            <?php endif; ?>
            <div style="display:flex;justify-content:space-between;font-size:0.8rem;margin-bottom:10px;">
              <span style="color:var(--gray-500);">Budget:</span>
              <span style="font-weight:700;color:var(--primary);"><?= formatPrice((float)$proj['budget']) ?></span>
            </div>
            <div style="font-size:0.75rem;color:var(--gray-400);">
              By <?= e($proj['first_name'] . ' ' . $proj['last_name']) ?> •
              <?= date('M j, Y', strtotime($proj['created_at'])) ?>
            </div>
            <?php if ($proj['user_id'] != $_SESSION['user_id']): ?>
              <button class="btn btn-outline btn-sm btn-full" style="margin-top:12px;"
                      onclick="showToast('Interest sent to project owner!','success')">
                Express Interest
              </button>
            <?php else: ?>
              <div style="margin-top:12px;text-align:center;font-size:0.75rem;color:var(--gray-400);">Your project</div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- SUBMIT PANE -->
  <div class="tab-pane <?= $tab==='submit'?'active':'' ?>" id="submitPane">
    <div class="dev-form-box">

      <?php if ($errors): ?>
        <div style="background:#fef2f2;border:1.5px solid #fecaca;border-radius:8px;padding:12px 14px;margin-bottom:20px;">
          <?php foreach ($errors as $err): ?>
            <div style="color:#dc2626;font-size:0.85rem;">⚠ <?= e($err) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="form-title">🏗 Development Request Form</div>
      <div class="form-sub">Submit your land or property for development consideration</div>

      <form method="POST" action="development.php" enctype="multipart/form-data">

        <h4 style="margin-bottom:14px;">Project Details</h4>

        <div class="form-group">
          <label class="form-label">Project Title <span>*</span></label>
          <input type="text" name="title" class="form-input"
                 placeholder="e.g. Mixed-Use Development Project"
                 value="<?= e($_POST['title'] ?? '') ?>" required />
        </div>

        <div class="form-group">
          <label class="form-label">Project Description <span>*</span></label>
          <textarea name="description" class="form-input form-textarea"
                    placeholder="Describe your development project in detail..."><?= e($_POST['description'] ?? '') ?></textarea>
        </div>

        <div class="form-row cols-2">
          <div class="form-group">
            <label class="form-label">Development Type <span>*</span></label>
            <select name="dev_type" id="devTypeSelect" class="form-input form-select" required>
              <option value="">Select type</option>
              <?php
              $devTypes = ['Construction','Renovation','Interior Design','Landscaping',
                           'Electrical & Plumbing','Solar Installation','Security Systems','Architecture'];
              foreach ($devTypes as $dt):
              ?>
                <option value="<?= $dt ?>" <?= ($_POST['dev_type']??'')===$dt?'selected':'' ?>><?= $dt ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Estimated Budget (BDT ৳) <span>*</span></label>
            <input type="number" name="budget" class="form-input"
                   placeholder="e.g. 11000000" min="1"
                   value="<?= e($_POST['budget'] ?? '') ?>" required />
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Project Timeline <span>*</span></label>
          <input type="text" name="timeline" class="form-input"
                 placeholder="e.g. 18 months"
                 value="<?= e($_POST['timeline'] ?? '') ?>" required />
        </div>

        <h4 class="section-divider">Location Details</h4>

        <div class="form-group">
          <label class="form-label">Street Address <span>*</span></label>
          <input type="text" name="address" class="form-input"
                 placeholder="e.g. 123 Development Way"
                 value="<?= e($_POST['address'] ?? '') ?>" required />
        </div>

        <div class="form-row cols-3">
          <div class="form-group">
            <label class="form-label">City <span>*</span></label>
            <input type="text" name="city" class="form-input"
                   placeholder="e.g. Seattle"
                   value="<?= e($_POST['city'] ?? '') ?>" required />
          </div>
          <div class="form-group">
            <label class="form-label">State</label>
            <input type="text" name="state" class="form-input"
                   placeholder="e.g. WA"
                   value="<?= e($_POST['state'] ?? '') ?>" />
          </div>
          <div class="form-group">
            <label class="form-label">Land Area (sqft)</label>
            <input type="number" name="land_area" class="form-input"
                   placeholder="e.g. 50000" min="0"
                   value="<?= e($_POST['land_area'] ?? '') ?>" />
          </div>
        </div>

        <h4 class="section-divider">Supporting Documents</h4>
        <div class="upload-area" onclick="document.getElementById('docInput').click()">
          <div class="upload-icon">⬆</div>
          <div class="upload-text">Upload land documents, surveys, or plans</div>
          <div class="upload-hint">PDF, JPG, PNG up to 20MB each</div>
          <button type="button" class="btn btn-outline btn-sm">Select Files</button>
        </div>
        <input type="file" id="docInput" name="documents[]" multiple style="display:none"
               onchange="showToast(this.files.length+' file(s) selected','success')" />

        <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:24px;">
          + Submit Development Request
        </button>
      </form>
    </div>
  </div>

</main>

<?php require 'includes/footer.php'; ?>
