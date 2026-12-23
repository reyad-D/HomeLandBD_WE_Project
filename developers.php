<?php
require 'config.php';

// ---- Edit your details here. Empty links are hidden. ----
$dev = [
    'name'     => 'Md. Zamirul Islam Reyad',
    'photo'    => 'assets/img/reyad.jpg',
    'intro'    => 'I designed and built HomeLandBD end to end — the database, the PHP back end, the admin panel, the security layer and this v2 redesign.',
    'bio'      => 'I studied Computer Science and Engineering at Daffodil International University. My work sits between building software and breaking it: full-stack web development on one side, software quality assurance on the other — manual and automated testing, plus real-world crowdtesting with uTest/Applause. That is why every feature on this site ships with automated checks, and why the security work goes all the way down to the database.',
    'facts'    => [
        ['Education', 'B.Sc. in CSE, Daffodil International University'],
        ['Based in',  'Bangladesh'],
        ['Focus',     'Full-stack web · QA automation · AI automation'],
        ['Languages', 'Bengali, English'],
    ],
    'skills'   => [
        'Build' => ['PHP 8', 'MySQL / MariaDB', 'JavaScript', 'HTML & CSS', 'REST APIs', 'Git'],
        'Test'  => ['Manual testing', 'Selenium', 'Playwright', 'pytest', 'Bug reporting', 'Crowdtesting'],
        'Secure'=> ['Two-factor auth', 'CSRF & CSP', 'Least-privilege DB', 'Audit trails'],
    ],
    'github'   => '',
    'linkedin' => '',
    'cv'       => '',
    'email'    => 'reyad@homelandbd.com',
];

$team = [
    [
        'initials' => 'IM', 'name' => 'Imran Munshi', 'role' => 'Front-end developer · UI design (v1)',
        'bio'  => 'Designed and built the original interface, page layouts and responsive behaviour for the first version of the site.',
        'skills' => ['HTML5', 'CSS3', 'JavaScript', 'Responsive design', 'Figma'],
    ],
];

$built = [
    ['12+', 'database tables', 'with foreign keys, CHECK rules and indexes'],
    ['77',  'automated checks', 'run against every release'],
    ['2FA', 'admin sign-in', 'TOTP codes plus one-time recovery codes'],
    ['0',   'frameworks', 'plain PHP and SQL, every layer written by hand'],
];

$pageTitle  = 'Developer';
$activePage = 'developers';
require 'includes/header.php';
?>
<section class="dev-hero">
  <div class="wrap dev-grid">
    <div class="dev-photo-wrap reveal">
      <figure class="dev-photo tilt">
        <img src="<?= asset($dev['photo']) ?>" alt="Portrait of <?= e($dev['name']) ?>" width="720" height="960">
        <figcaption class="dev-badge"><?= icon('code', 16) ?> Lead developer</figcaption>
      </figure>
    </div>

    <div class="dev-copy">
      <div class="crumbs"><a href="<?= url('index.php') ?>">Home</a><?= icon('chev-r', 14) ?><span>Developer</span></div>
      <p class="eyebrow">The person behind HomeLandBD</p>
      <h1 class="dev-name" data-words><?= e($dev['name']) ?></h1>
      <p class="lede"><?= e($dev['intro']) ?></p>

      <dl class="dev-facts reveal">
        <?php foreach ($dev['facts'] as [$k, $v]): ?>
          <div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div>
        <?php endforeach; ?>
      </dl>

      <div class="row wrap-row" style="margin-top:28px">
        <?php if ($dev['email']): ?><a class="btn btn-primary" data-magnetic href="mailto:<?= e($dev['email']) ?>"><?= icon('mail', 16) ?> Get in touch</a><?php endif; ?>
        <?php if ($dev['github']): ?><a class="btn btn-ghost" href="<?= e($dev['github']) ?>" target="_blank" rel="noopener"><?= icon('github', 16) ?> GitHub</a><?php endif; ?>
        <?php if ($dev['linkedin']): ?><a class="btn btn-ghost" href="<?= e($dev['linkedin']) ?>" target="_blank" rel="noopener"><?= icon('linkedin', 16) ?> LinkedIn</a><?php endif; ?>
        <?php if ($dev['cv']): ?><a class="btn btn-ghost" href="<?= e($dev['cv']) ?>" target="_blank" rel="noopener">Download CV</a><?php endif; ?>
      </div>
    </div>
  </div>
</section>

<section class="section-sm">
  <div class="wrap dev-two">
    <div class="reveal">
      <p class="eyebrow">About me</p>
      <p class="prose dev-bio"><?= e($dev['bio']) ?></p>
    </div>
    <div class="dev-skills">
      <?php $i = 0; foreach ($dev['skills'] as $group => $list): ?>
        <div class="dev-skill reveal reveal-d<?= $i++ ?>">
          <h3><?= e($group) ?></h3>
          <div class="tags"><?php foreach ($list as $s): ?><span class="tag"><?= e($s) ?></span><?php endforeach; ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section-sm">
  <div class="wrap">
    <p class="eyebrow">In this project</p>
    <h2 style="margin-bottom:36px">What I built.</h2>
    <div class="dev-stats">
      <?php foreach ($built as $n => [$big, $label, $sub]): ?>
        <div class="dev-stat reveal reveal-d<?= $n ?>"><strong><?= e($big) ?></strong><span><?= e($label) ?></span><small><?= e($sub) ?></small></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section-sm">
  <div class="wrap">
    <p class="eyebrow">Under the hood</p>
    <h2 style="margin-bottom:40px">What's inside v2</h2>
    <div class="grid g-3">
      <?php foreach ([
        ['layers', 'Stack', 'PHP 8 · MySQL/MariaDB (InnoDB) · PDO · vanilla JavaScript · CSS with custom properties. No framework, no build step.'],
        ['shield', 'Security', 'Two-factor admin sign-in, sessions locked to the browser, CSRF tokens, a strict content policy, rate-limited logins and Argon2id passwords.'],
        ['grid', 'Database', 'Least-privilege users, triggers that protect the last super admin, a change log even phpMyAdmin can\'t skip, and a hash-chained audit log.'],
        ['upload', 'Safe uploads', 'Images are checked by their real content, re-encoded with GD and stored under random names in a folder where scripts can\'t run.'],
        ['wallet', 'Transactions', 'Share purchases run inside a database transaction with row locking, so two buyers can never take the same shares.'],
        ['eye', 'Accessible motion', 'Scroll and 3D effects respect "reduce motion", keyboard focus is visible, and every icon has a label.'],
      ] as [$ic, $t, $d]): ?>
        <div class="reveal"><div style="color:var(--brass);margin-bottom:14px"><?= icon($ic, 28) ?></div><h3><?= $t ?></h3><p class="muted" style="margin-top:8px"><?= $d ?></p></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section-sm">
  <div class="wrap">
    <p class="eyebrow">Also contributed</p>
    <div class="grid g-2" style="gap:28px;margin-top:20px">
      <?php foreach ($team as $t): ?>
        <article class="panel reveal">
          <div class="profile-hero" style="margin-bottom:18px"><span class="avatar"><?= e($t['initials']) ?></span><div><h3 style="font-size:1.4rem"><?= e($t['name']) ?></h3><p class="muted small" style="margin-top:4px"><?= e($t['role']) ?></p></div></div>
          <p class="muted"><?= e($t['bio']) ?></p>
          <div class="tags" style="margin-top:16px"><?php foreach ($t['skills'] as $s): ?><span class="tag"><?= e($s) ?></span><?php endforeach; ?></div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
