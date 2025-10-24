<?php
header('Content-Type: application/json');
require __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/require_login.php';

/* อัปเดตสถานะตามเวลา */
$pdo->exec("
  UPDATE auction_rooms
  SET status = 'Open'
  WHERE status = 'Wait'
    AND start_at <= NOW()
    AND end_at   >  NOW()
");

$pdo->exec("
  UPDATE auction_rooms
  SET status = 'Close'
  WHERE status <> 'Close'
    AND end_at <= NOW()
");

/* ดึงรายการส่งให้หน้า JS */
$stmt = $pdo->query("
  SELECT id, title, start_at, end_at, status, created_at
  FROM auction_rooms
  ORDER BY
    CASE status
      WHEN 'Open'  THEN 0
      WHEN 'Wait'  THEN 1
      WHEN 'Close' THEN 2
      ELSE 3
    END,
    start_at DESC
");
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['ok'=>true, 'rooms'=>$rooms], JSON_UNESCAPED_UNICODE);
