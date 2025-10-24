<?php
// create_item.php (Unified + Attachment, aligned to new table spec)
require __DIR__ . '/inc/db.php';
require __DIR__.'/inc/require_login.php';

$msg = $err = null;

$durations = [
  '1m'=>60,'3m'=>180,'5m'=>300,'15m'=>900,'30m'=>1800,'1h'=>3600,
  '1d'=>86400,'3d'=>259200,'7d'=>604800
];

$rooms = $pdo->query("
  SELECT id, title, start_at, end_at,created_at
  FROM auction_rooms
  WHERE status IN ('scheduled','live','Open')
  ORDER BY created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $title    = trim($_POST['title'] ?? '');
  $desc     = trim($_POST['description'] ?? '');
  $price    = strlen($_POST['starting_price'] ?? '') ? (float)$_POST['starting_price'] : null;
  $quantity = isset($_POST['quantity']) ? (float)$_POST['quantity'] : null;
  $unit     = trim($_POST['unit'] ?? '');
  $unit1    = trim($_POST['unit1'] ?? '');
  $room_id  = isset($_POST['room_id']) ? (int)$_POST['room_id'] : 0;

  $mode     = $_POST['countdown_mode'] ?? 'relative';
  $choice   = $_POST['duration'] ?? '';
  $seconds  = $durations[$choice] ?? null;

  $absStart = $_POST['abs_start'] ?? '';
  $absEnd   = $_POST['abs_end'] ?? '';

  // ตรวจพื้นฐาน
  if ($title === '' || $room_id <= 0 || $unit === '' || $unit1 === '' || $quantity === null || $quantity <= 0) {
    $err = 'กรอกชื่อสินค้า, ห้อง, หน่วย, และจำนวน ให้ครบถ้วน';
  }

  // ตรวจโหมดเวลา
  if (!$err) {
    if ($mode === 'relative') {
      if ($seconds === null) $err = 'โปรดเลือกช่วงเวลา (Relative)';
    } elseif ($mode === 'absolute') {
      if (!$absStart || !$absEnd) $err = 'โปรดกำหนดเวลาเริ่ม/สิ้นสุด (Absolute)';
    } else {
      $err = 'โหมดเวลาไม่ถูกต้อง';
    }
  }

  // คำนวณเวลา
  $countdownSeconds = null; $startAt = $endAt = null;
  if (!$err) {
    $tz = new DateTimeZone('Asia/Bangkok');
    if ($mode === 'relative') {
      $now     = new DateTimeImmutable('now', $tz);
      $startAt = $now->format('Y-m-d H:i:s');
      $endAt   = $now->add(new DateInterval('PT' . $seconds . 'S'))->format('Y-m-d H:i:s');
      $countdownSeconds = $seconds;
    } else {
      $startAt = (new DateTimeImmutable($absStart, $tz))->format('Y-m-d H:i:s');
      $endAt   = (new DateTimeImmutable($absEnd,   $tz))->format('Y-m-d H:i:s');
      if (strtotime($endAt) <= strtotime($startAt)) $err = 'เวลาสิ้นสุดต้องมากกว่าเวลาเริ่ม';
    }
  }

  // แนบไฟล์ (ภาพ/เอกสาร) — ไม่บังคับ
  $attPath = $attName = $attMime = null; $attSize = null;
  if (!$err && isset($_FILES['attachment']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
    $f = $_FILES['attachment'];

    if ($f['error'] !== UPLOAD_ERR_OK) {
      $err = 'อัปโหลดไฟล์ไม่สำเร็จ (error code: '.$f['error'].')';
    } else {
      $attSize = (int)$f['size'];
      $attMime = mime_content_type($f['tmp_name']) ?: $f['type'];
      $attName = basename($f['name']);

      if ($attSize > 10 * 1024 * 1024) $err = 'ไฟล์ใหญ่เกิน 10MB';

      $allow = [
        'image/jpeg','image/png','image/webp','application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
      ];
      if (!$err && !in_array($attMime, $allow, true)) $err = 'ชนิดไฟล์ไม่รองรับ';

      if (!$err) {
        $sub = date('Y/m');
        $baseDir = __DIR__ . '/uploads/' . $sub;       // ✅ แก้พาธถูกต้อง
        if (!is_dir($baseDir) && !mkdir($baseDir, 0775, true)) {
          $err = 'ไม่สามารถสร้างโฟลเดอร์อัปโหลด';
        }
        if (!$err) {
          $ext = strtolower(pathinfo($attName, PATHINFO_EXTENSION));
          $safeBase = bin2hex(random_bytes(8));
          $newName = $safeBase . ($ext ? "." . $ext : '');
          $fullPath = $baseDir . '/' . $newName;

          if (!move_uploaded_file($f['tmp_name'], $fullPath)) {
            $err = 'บันทึกไฟล์แนบไม่สำเร็จ';
          } else {
            $attPath = 'uploads/' . $sub . '/' . $newName; // พาธสำหรับแสดงผล
          }
        }
      }
    }
  }

  // ตรวจช่วงเวลาห้องครอบสินค้า
  if (!$err) {
    $stmt = $pdo->prepare("SELECT title, start_at, end_at FROM auction_rooms WHERE id=?");
    $stmt->execute([$room_id]);
    $room = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$room) {
      $err = 'ไม่พบห้องที่เลือก';
    } else {
      $tz = new DateTimeZone('Asia/Bangkok');
      $roomStart = new DateTimeImmutable($room['start_at'], $tz);
      $roomEnd   = new DateTimeImmutable($room['end_at'],   $tz);
      $itemStart = new DateTimeImmutable($startAt, $tz);
      $itemEnd   = new DateTimeImmutable($endAt,   $tz);

      if ($itemStart < $roomStart || $itemEnd > $roomEnd) {
        $err = "ช่วงเวลาสินค้าต้องอยู่ภายในช่วงเวลาห้อง: {$room['title']}\n"
             . "ห้อง: " . $roomStart->format('Y-m-d H:i:s') . " ถึง " . $roomEnd->format('Y-m-d H:i:s');
      }
    }
  }

  // INSERT (ปล่อยให้ status ใช้ DEFAULT 'Wait')
  if (!$err) {
    $createdBy = $_SESSION['user_id'] ?? 1;
    $stmt = $pdo->prepare("
      INSERT INTO items
        (room_id, title, description, starting_price, quantity, unit, unit1,
         countdown_mode, start_at, end_at, countdown_seconds, created_by,
         attachment_path, attachment_name, attachment_mime, attachment_size)
      VALUES (?, ?, ?, ?, ?, ?, ?,
              ?, ?, ?, ?, ?,
              ?, ?, ?, ?)
    ");
    $stmt->execute([
      $room_id, $title, $desc, $price, $quantity, $unit, $unit1,
      $mode, $startAt, $endAt, $countdownSeconds, $createdBy,
      $attPath, $attName, $attMime, $attSize
    ]);

    $msg = '✅ บันทึกสินค้าเรียบร้อย' . ($attPath ? ' (มีไฟล์แนบ)' : '');
  }
}
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<title>สร้างสินค้า (แนบไฟล์ได้)</title>
<style>
  body{font-family:sans-serif;max-width:760px;margin:24px auto;padding:0 16px}
  label{display:block;margin:8px 0 4px}
  input,textarea,select{width:100%;padding:8px}
  .ok{color:#0a7a25;margin:8px 0}.err{color:#b00020;margin:8px 0}
  .hint{color:#666;font-size:12px}
</style>
</head>
<body>
<h1>สร้างสินค้า</h1>

<?php if ($msg): ?><div class="ok"><?=htmlspecialchars($msg)?></div><?php endif; ?>
<?php if ($err): ?><div class="err"><?=nl2br(htmlspecialchars($err))?></div><?php endif; ?>

<form method="post" autocomplete="off" enctype="multipart/form-data">
  <label>ชื่อสินค้า *</label>
  <input name="title" required placeholder="เช่น โน้ตบุ๊ก 14 นิ้ว Core i5">

  <label>รายละเอียด</label>
  <textarea name="description" rows="4" placeholder="รายละเอียดสินค้าโดยย่อ"></textarea>

  <label>ราคาเปิด</label>
  <input type="number" name="starting_price" step="0.01" min="0" placeholder="เช่น 5990.00 (ว่างได้)">

  <label>หน่วยราคา *</label>
  <input type="text" name="unit" placeholder="เช่น Price/Piece, Price/Kg, Price/Liter" required>

  <label>จำนวนสินค้า *</label>
  <input type="number" name="quantity" step="0.01" min="0.01" required placeholder="จำนวนสินค้า">

  <label>หน่วยจำนวนสินค้า *</label>
  <input type="text" name="unit1" placeholder="เช่น ชิ้น, ลิตร, Kg" required>

  <label>ห้องลงสินค้า *</label>
  <select name="room_id" required>
    <option value="" disabled selected>-- เลือกห้อง --</option>
    <?php foreach($rooms as $r): ?>
      <option value="<?=$r['id']?>">
        ID: <?=htmlspecialchars($r['id'])?> 
        ชื่อห้อง: <?=htmlspecialchars($r['title'])?>
        วันที่สร้าง: <?=htmlspecialchars($r['created_at'])?>
      </option>
    <?php endforeach; ?>
  </select>

  <label>โหมดเวลา *</label>
  <select name="countdown_mode" id="mode" required>
    <option value="relative" selected>Relative (เริ่มทันที + เลือกระยะเวลา)</option>
    <option value="absolute">Absolute (กำหนดวัน–เวลาเริ่ม/จบ)</option>
  </select>

  <div id="relativeBox">
    <label>ช่วงเวลาในการนับถอยหลัง *</label>
    <select name="duration">
      <option value="" disabled selected>-- เลือกช่วงเวลา --</option>
      <option value="1m">1 นาที</option><option value="3m">3 นาที</option>
      <option value="5m">5 นาที</option><option value="15m">15 นาที</option>
      <option value="30m">30 นาที</option><option value="1h">1 ชั่วโมง</option>
      <option value="1d">1 วัน</option><option value="3d">3 วัน</option><option value="7d">7 วัน</option>
    </select>
    <div class="hint">เริ่มนับทันทีหลังบันทึก</div>
  </div>

  <div id="absoluteBox" style="display:none">
    <label>เวลาเริ่ม (Asia/Bangkok) *</label>
    <input type="datetime-local" name="abs_start">
    <label>เวลาสิ้นสุด (Asia/Bangkok) *</label>
    <input type="datetime-local" name="abs_end">
    <div class="hint">สิ้นสุดต้องมากกว่าเริ่ม</div>
  </div>

  <label>ไฟล์แนบ (ภาพ/เอกสาร)</label>
  <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx" />

  <div style="margin-top:14px">
    <button type="submit">บันทึกสินค้า</button>
    <a href="rooms.php" style="margin-left:8px">กลับรายการห้อง</a>
  </div>
</form>

<script>
const mode = document.getElementById('mode');
const rBox = document.getElementById('relativeBox');
const aBox = document.getElementById('absoluteBox');
function toggleBoxes(){ const abs = mode.value === 'absolute'; rBox.style.display = abs ? 'none' : ''; aBox.style.display = abs ? '' : 'none'; }
mode.addEventListener('change', toggleBoxes); toggleBoxes();
</script>
</body>
</html>
