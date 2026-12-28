<?php
// includes/components.php – reusable markup

function property_location(array $p): string {
    $parts = array_map('trim', explode(',', (string)($p['address'] ?? '')));
    $area  = end($parts) ?: '';
    $city  = $p['city'] ?? '';
    return ($area && strcasecmp($area, $city) !== 0) ? "$area, $city" : $city;
}

function property_card(array $p, bool $wished = false, string $extraClass = ''): string {
    $id     = (int)$p['id'];
    $href   = url('property-detail.php?id=' . $id);
    $img    = e(imageFor($p));
    $title  = e($p['title']);
    $loc    = e(property_location($p));
    $status = $p['status'] ?? 'available';
    $tag    = $status === 'available' ? ucfirst($p['type']) : ucfirst($status);
    $sold   = $status === 'available' ? '' : ' sold';
    $specs  = [];
    if ((int)$p['bedrooms'])  $specs[] = icon('bed', 16)  . (int)$p['bedrooms'] . ' bd';
    if ((int)$p['bathrooms']) $specs[] = icon('bath', 16) . (int)$p['bathrooms'] . ' ba';
    if ((int)$p['area'])      $specs[] = icon('area', 15) . number_format((int)$p['area']) . ' sqft';
    $specHtml = implode('', array_map(fn($s) => "<span>$s</span>", $specs));
    $wishCls  = $wished ? 'wish on' : 'wish';
    $label    = $wished ? 'Remove from saved' : 'Save property';
    $pressed  = $wished ? 'true' : 'false';
    $price    = shortPrice((float)$p['price']);
    $heart    = icon('heart', 18);
    $pin      = icon('pin', 15);
    return <<<HTML
<article class="p-card $extraClass">
  <a href="$href" class="p-media" aria-label="$title">
    <img src="$img" alt="" loading="lazy">
    <span class="p-tag$sold">$tag</span>
  </a>
  <button class="$wishCls" data-wish="$id" aria-label="$label" aria-pressed="$pressed">$heart</button>
  <a href="$href" class="p-body">
    <div class="p-top"><h3 class="p-title">$title</h3><span class="p-price num">$price</span></div>
    <div class="p-loc">$pin$loc</div>
    <div class="p-specs">$specHtml</div>
  </a>
</article>
HTML;
}

/** IDs of properties the current user has saved. */
function wished_ids(): array {
    if (!isLoggedIn()) return [];
    $s = db()->prepare('SELECT property_id FROM wishlist WHERE user_id = ?');
    $s->execute([$_SESSION['user_id']]);
    return array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
}

function status_badge(string $status): string {
    $map = [
        'available' => 'ok', 'approved' => 'ok', 'paid' => 'ok', 'active' => 'ok', 'contacted' => 'ok',
        'pending' => 'warn', 'reviewing' => 'info', 'new' => 'info',
        'sold' => 'err', 'rejected' => 'err', 'failed' => 'err', 'closed' => '', 'blocked' => 'err', 'refunded' => '',
        'archived' => '', 'cancelled' => '', 'requested' => 'info', 'confirmed' => 'ok', 'visited' => 'ok',
    ];
    $cls = isset($map[$status]) && $map[$status] ? 'badge badge-' . $map[$status] : 'badge';
    return '<span class="' . $cls . '">' . e($status) . '</span>';
}

function errors_box(array $errors): string {
    if (!$errors) return '';
    $items = implode('', array_map(fn($e) => '<li>' . e($e) . '</li>', $errors));
    return '<div class="notice notice-err" role="alert">' . icon('info', 18) . '<ul>' . $items . '</ul></div>';
}

// ---------- Isometric building that constructs itself on scroll ----------
function iso_pt(float $x, float $y, float $z): string {
    $c = 0.8660254; // cos 30°
    return round(($x - $y) * $c, 1) . ',' . round(($x + $y) * 0.5 - $z, 1);
}
function iso_poly(array $pts, string $cls, string $extra = ''): string {
    return '<polygon class="' . $cls . '" points="' . implode(' ', array_map(fn($p) => iso_pt(...$p), $pts)) . '"' . $extra . '/>';
}

/** Returns the SVG for a tower of $floors floors; each floor is a <g class="fl"> the JS reveals in order. */
function build_scene_svg(int $floors = 12): string {
    $W = 130; $D = 96; $H = 21;
    $svg = '';
    // site plot (draws first)
    $pad = 34;
    $svg .= '<g class="plot">' . iso_poly([[-$pad, -$pad, 0], [$W + $pad, -$pad, 0], [$W + $pad, $D + $pad, 0], [-$pad, $D + $pad, 0]], 'plot-base');
    for ($i = 1; $i < 6; $i++) {
        $x = -$pad + ($W + 2 * $pad) * $i / 6; $y = -$pad + ($D + 2 * $pad) * $i / 6;
        $svg .= '<line class="plot-grid" x1="' . explode(',', iso_pt($x, -$pad, 0))[0] . '" y1="' . explode(',', iso_pt($x, -$pad, 0))[1] . '" x2="' . explode(',', iso_pt($x, $D + $pad, 0))[0] . '" y2="' . explode(',', iso_pt($x, $D + $pad, 0))[1] . '"/>';
        $svg .= '<line class="plot-grid" x1="' . explode(',', iso_pt(-$pad, $y, 0))[0] . '" y1="' . explode(',', iso_pt(-$pad, $y, 0))[1] . '" x2="' . explode(',', iso_pt($W + $pad, $y, 0))[0] . '" y2="' . explode(',', iso_pt($W + $pad, $y, 0))[1] . '"/>';
    }
    $svg .= iso_poly([[0, 0, 0], [$W, 0, 0], [$W, $D, 0], [0, $D, 0]], 'plot-footprint') . '</g>';

    // floors
    for ($k = 0; $k < $floors; $k++) {
        $z0 = $k * $H; $z1 = $z0 + $H;
        $g = '<g class="fl" style="--k:' . $k . '">';
        $g .= iso_poly([[0, $D, $z0], [$W, $D, $z0], [$W, $D, $z1], [0, $D, $z1]], 'face-l');
        $g .= iso_poly([[$W, 0, $z0], [$W, $D, $z0], [$W, $D, $z1], [$W, 0, $z1]], 'face-r');
        // windows: 6 on the long side, 4 on the short side
        for ($i = 0; $i < 6; $i++) {
            $x0 = 8 + $i * ($W - 16) / 6 + 3; $x1 = $x0 + ($W - 16) / 6 - 6;
            $g .= iso_poly([[$x0, $D, $z0 + 5], [$x1, $D, $z0 + 5], [$x1, $D, $z1 - 4], [$x0, $D, $z1 - 4]], 'win', ' style="--w:' . (($k * 7 + $i * 3) % 10) . '"');
        }
        for ($i = 0; $i < 4; $i++) {
            $y0 = 8 + $i * ($D - 16) / 4 + 3; $y1 = $y0 + ($D - 16) / 4 - 6;
            $g .= iso_poly([[$W, $y0, $z0 + 5], [$W, $y1, $z0 + 5], [$W, $y1, $z1 - 4], [$W, $y0, $z1 - 4]], 'win', ' style="--w:' . (($k * 5 + $i * 4) % 10) . '"');
        }
        $g .= iso_poly([[0, $D, $z0], [$W, $D, $z0], [$W, $D, $z0 + 2], [0, $D, $z0 + 2]], 'slab');
        $g .= iso_poly([[$W, 0, $z0], [$W, $D, $z0], [$W, $D, $z0 + 2], [$W, 0, $z0 + 2]], 'slab');
        $g .= iso_poly([[0, 0, $z1], [$W, 0, $z1], [$W, $D, $z1], [0, $D, $z1]], 'face-t');
        $g .= '</g>';
        $svg .= $g;
    }
    // roof garden + crane
    $zr = $floors * $H;
    $svg .= '<g class="roof">' . iso_poly([[14, 14, $zr], [$W - 14, 14, $zr], [$W - 14, $D - 14, $zr], [14, $D - 14, $zr]], 'roof-garden') . '</g>';
    [$mx, $my] = explode(',', iso_pt(-16, -16, 0));
    $svg .= '<g class="crane"><line class="mast" x1="' . $mx . '" y1="' . $my . '" x2="' . $mx . '" y2="' . ($my - 60) . '"/>'
          . '<g class="jib-g" style="transform-origin:' . $mx . 'px ' . ($my - 60) . 'px"><line class="jib" x1="' . ($mx - 30) . '" y1="' . ($my - 60) . '" x2="' . ($mx + 150) . '" y2="' . ($my - 60) . '"/>'
          . '<line class="cable" x1="' . ($mx + 110) . '" y1="' . ($my - 60) . '" x2="' . ($mx + 110) . '" y2="' . ($my - 20) . '"/><rect class="hook" x="' . ($mx + 104) . '" y="' . ($my - 20) . '" width="12" height="8" rx="1"/></g></g>';

    $top = -($zr) - 90; $h = $zr + 260;
    return '<svg class="tower" viewBox="-190 ' . $top . ' 400 ' . $h . '" role="img" aria-label="A building being constructed floor by floor">' . $svg . '</svg>';
}

/** A line-drawn apartment skyline (seeded so it looks the same on every load). */
function skyline_svg(string $class = ''): string {
    mt_srand(7);
    $x = 0; $base = 160; $d = ''; $wins = '';
    while ($x < 1400) {
        $w = mt_rand(46, 110); $h = mt_rand(40, 140);
        if (mt_rand(0, 9) < 2) { $x += mt_rand(10, 30); continue; }
        $top = $base - $h;
        $d .= "M$x,$base V$top H" . ($x + $w) . " V$base ";
        if (mt_rand(0, 3) === 0) { $cx = $x + $w / 2; $d .= "M" . ($cx - 6) . ",$top V" . ($top - 14) . " H" . ($cx + 6) . " V$top "; }
        for ($wy = $top + 12; $wy < $base - 12; $wy += 18)
            for ($wx = $x + 10; $wx < $x + $w - 12; $wx += 16)
                if (mt_rand(0, 4) > 1) $wins .= '<rect x="' . $wx . '" y="' . $wy . '" width="6" height="8" style="--r:' . mt_rand(0, 99) . '"/>';
        $x += $w + mt_rand(4, 14);
    }
    mt_srand();
    return '<svg class="skyline ' . e($class) . '" viewBox="0 0 1400 161" preserveAspectRatio="xMidYMax slice" aria-hidden="true">'
         . '<path class="sky-line" d="M0,160 H1400"/><path class="sky-path" d="' . trim($d) . '"/><g class="sky-wins">' . $wins . '</g></svg>';
}

function build_scene(string $eyebrow = 'How a HomeLandBD project rises'): string {
    $steps = [
        ['Plot & approvals', 'Survey, soil test and RAJUK plan approval for your land.'],
        ['Foundation', 'Piling and a raft foundation sized for every floor above.'],
        ['Structure', 'Columns and slabs go up floor by floor under one site engineer.'],
        ['Finishing & handover', 'Facade, lifts, utilities – then keys to every owner.'],
    ];
    $li = '';
    foreach ($steps as $i => [$t, $d]) $li .= '<li data-step="' . $i . '"><span class="bs-n">0' . ($i + 1) . '</span><div><h3>' . $t . '</h3><p>' . $d . '</p></div></li>';
    return '<section class="build" data-build><div class="build-pin"><div class="wrap build-grid">'
         . '<div class="build-copy"><p class="eyebrow">' . e($eyebrow) . '</p><h2>From empty plot to <em>12 floors.</em></h2>'
         . '<ol class="build-steps">' . $li . '</ol>'
         . '<div class="build-meter"><span class="num" data-build-floor>00</span><span class="small muted">/ 12 floors</span><span class="bm-bar"><i data-build-bar></i></span></div></div>'
         . '<div class="build-stage">' . skyline_svg('build-sky') . build_scene_svg(12) . '<div class="build-shadow"></div></div>'
         . '</div></div></section>';
}
