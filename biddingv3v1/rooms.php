<?php
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/require_login.php';
$rooms = $pdo->query("
  SELECT id, title, start_at, end_at, status, created_at
  FROM auction_rooms
  ORDER BY
    CASE status
      WHEN 'Open'  THEN 0
      WHEN 'Wait'  THEN 1
      WHEN 'Close' THEN 2
      ELSE 3
    END,
    start_at ASC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>รายการห้อง</title>
  <style>
    body{font-family:sans-serif;max-width:920px;margin:24px auto;padding:0 16px}
    .card{border:1px solid #ddd;padding:12px;border-radius:8px;margin:10px 0}
  </style>
</head>
<body>
  <h1>รายการห้อง</h1>
  <p><a href="create_room.php">+ สร้างห้องใหม่</a>
  <a href="create_item.php">+ สร้างสินค้า</a>
  <a href="register.php">+ สมัครสมาชิก</a>
  <a href="logout.php">+ ออกจากระบบ</a>
  </p>
  <div id="rooms-list">
  </div>
  <script src="assets/refresh_rooms.js"></script>
</body>
</html>
