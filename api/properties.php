<?php
// api/properties.php – public JSON search (GET)
require '../config.php';
header('Content-Type: application/json; charset=utf-8');

$q     = mb_substr(trim($_GET['q'] ?? ''), 0, 80);
$type  = in_array($_GET['type'] ?? '', ['villa','apartment','house','commercial','land'], true) ? $_GET['type'] : '';
$limit = max(1, min(50, (int)($_GET['limit'] ?? 12)));

$where = ["status = 'available'"]; $params = [];
if ($q !== '') { $where[] = '(title LIKE ? OR city LIKE ? OR address LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
if ($type)     { $where[] = 'type = ?'; $params[] = $type; }

$stmt = db()->prepare('SELECT id, title, type, price, city, state, bedrooms, bathrooms, area, image FROM properties WHERE ' . implode(' AND ', $where) . " ORDER BY created_at DESC LIMIT $limit");
$stmt->execute($params);
$rows = $stmt->fetchAll();
foreach ($rows as &$r) { $r['price_formatted'] = formatPrice((float)$r['price']); $r['image'] = imageFor($r); $r['url'] = url('property-detail.php?id=' . $r['id']); }
echo json_encode(['properties' => $rows, 'count' => count($rows)], JSON_UNESCAPED_UNICODE);
