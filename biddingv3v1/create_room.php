<?php
require __DIR__ . '/inc/db.php';
require __DIR__.'/inc/require_login.php';
require_admin();

$msg = $err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $title   = trim($_POST['title'] ?? '');
  $desc    = trim($_POST['description'] ?? '');
  $start   = $_POST['start_at'] ?? '';
  $end     = $_POST['end_at'] ?? '';

  $startOk = strtotime($start);
  $endOk   = strtotime($end);
  if ($startOk === false || $endOk === false || $startOk >= $endOk) {
    $err = 'เวลาเริ่มต้องน้อยกว่าเวลาจบ';
  }  

  if ($title === '' || !$start || !$end) {
    $err = 'กรอกข้อมูลให้ครบ (ชื่อห้อง, เวลาเริ่ม, เวลาสิ้นสุด)';
  } else {
    // $start และ $end ส่งเป็นรูปแบบ 'Y-m-d H:i:s' ตรงเข้าฐานข้อมูลได้เลย
    $stmt = $pdo->prepare("
      INSERT INTO auction_rooms
      (title, description, start_at, end_at, status, created_by)
      VALUES (?, ?, ?, ?, 'Wait', ?)
    ");
    $stmt->execute([$title, $desc, $start, $end, $_SESSION['user_id']]);
    $msg = '✅ สร้างห้องสำเร็จ';
  }
}
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <title>สร้างห้องประมูล</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  <style>
    body{font-family:sans-serif;max-width:720px;margin:24px auto;padding:0 16px}
    label{display:block;margin:8px 0 4px}
    input,textarea{width:100%;padding:8px}
    .ok{color:#0a7a25}.err{color:#b00020}
    .hint{color:#666;font-size:12px}
  </style>
</head>
<body>
  <h1>สร้างห้องประมูล</h1>

  <?php if ($msg): ?><p class="ok"><?=htmlspecialchars($msg)?></p><?php endif; ?>
  <?php if ($err): ?><p class="err"><?=htmlspecialchars($err)?></p><?php endif; ?>

  <form method="post" autocomplete="off">
    <label>ชื่อห้อง *</label>
    <input name="title" required>

    <label>คำอธิบาย</label>
    <textarea name="description" rows="4" placeholder="รายละเอียดสินค้า / เงื่อนไข"></textarea>

    <label>เวลาเริ่ม *</label>
    <input type="text" id="start_at" name="start_at" required placeholder="เลือกวันที่และเวลา">
    <!-- <div class="hint">รูปแบบที่จะส่งไป DB: YYYY-MM-DD HH:MM:SS (เช่น 2025-10-16 14:30:00)</div> -->

    <label>เวลาสิ้นสุด *</label>
    <input type="text" id="end_at" name="end_at" required placeholder="เลือกวันที่และเวลา">

    <div style="margin-top:12px">
      <button type="submit">บันทึก</button>
      <button onclick="history.back()">Go Back</button>
    </div>
  </form>

  

  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/th.js"></script>
  <script src="assets/datetime.js"></script>
</body>
</html>
