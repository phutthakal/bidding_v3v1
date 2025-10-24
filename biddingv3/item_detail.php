<?php
// item_detail.php
require __DIR__ . '/inc/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { http_response_code(400); exit('Bad request: missing id'); }

// โหลดข้อมูลสินค้า
$st = $pdo->prepare("SELECT id, title, description, starting_price, unit, quantity, unit1, start_at, end_at, status FROM items WHERE id = :id LIMIT 1");
$st->execute([':id'=>$id]);
$item = $st->fetch(PDO::FETCH_ASSOC);
if (!$item) { http_response_code(404); exit('Item not found'); }

// ราคาดีสุดของฉัน สำหรับไอเท็มนี้
$st2 = $pdo->prepare("SELECT MIN(bid_price) AS my_best FROM bids WHERE item_id=:iid AND user_id=:uid");
$st2->execute([':iid'=>$id, ':uid'=>$authUserId]);
$my = $st2->fetch(PDO::FETCH_ASSOC);
$my_best = $my && $my['my_best'] !== null ? (float)$my['my_best'] : null;
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <title>รายละเอียดสินค้า #<?=htmlspecialchars($item['id'])?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body{font-family:system-ui,Segoe UI,Arial,sans-serif;max-width:900px;margin:2rem auto;padding:0 1rem;}
    table{width:100%;border-collapse:collapse;margin-top:1rem}
    td,th{border:1px solid #ddd;padding:8px}
    .muted{color:#666}
  </style>
</head>
<body>
  <h1>รายละเอียดสินค้า: <?=htmlspecialchars($item['title'] ?? ('Item #'.$item['id']))?></h1>
  <table>
    <tr><th>ID</th><td><?=htmlspecialchars($item['id'])?></td></tr>
    <tr><th>สถานะ</th><td><?=htmlspecialchars($item['status'])?></td></tr>
    <tr><th>ราคาเปิด</th><td><?=number_format((float)$item['starting_price'])?> <?=htmlspecialchars($item['unit'] ?? '')?></td></tr>
    <tr><th>จำนวน</th><td><?=htmlspecialchars($item['quantity'].' '.$item['unit1'])?></td></tr>
    <tr><th>เริ่ม</th><td><?=htmlspecialchars($item['start_at'] ?? '-')?></td></tr>
    <tr><th>สิ้นสุด</th><td><?=htmlspecialchars($item['end_at'] ?? '-')?></td></tr>
    <tr><th>คำอธิบาย</th><td><?=nl2br(htmlspecialchars($item['description'] ?? '-'))?></td></tr>
    <tr><th>ราคาดีสุดของฉัน</th><td><?= $my_best!==null ? number_format($my_best) : '<span class="muted">— ยังไม่บิด</span>' ?></td></tr>
  </table>
  <p><a href="items.php">← กลับไปหน้ารายการสินค้า</a></p>
</body>
</html>
