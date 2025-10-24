<?php
// register.php
require __DIR__ . '/../inc/session.php'; // ถ้ายังไม่มี ดูตัวอย่างตั้งค่า session ที่ผมให้ก่อนหน้า
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/auth.php';   // ✅ เพิ่ม

require_admin();                        // ✅ บีบให้เฉพาะ Admin เข้าหน้านี้

// ---- CSRF (ง่าย ๆ ในไฟล์เดียว) ----
if (empty($_SESSION['csrf'])) {
  $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// ถ้า POST: ประมวลผลสมัคร
$errors = [];
$done   = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // ตรวจ CSRF
  if (empty($_POST['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
    $errors[] = 'Invalid CSRF token';
  }

  // รับค่า
  $first_name       = trim($_POST['first_name'] ?? '');
  $last_name        = trim($_POST['last_name'] ?? '');
  $company_name     = trim($_POST['company_name'] ?? '');
  $company_email    = trim($_POST['company_email'] ?? '');
  $nationality      = trim($_POST['nationality'] ?? '');
  $company_location = trim($_POST['company_location'] ?? '');
  $allowedRoles = ['Bidder','Admin','Purchasing'];
  $isAdmin = (($_SESSION['role'] ?? '') === 'Admin' || ($_SESSION['role'] ?? '') === 'admin');
  // ✅ ใหม่: ถ้าไม่ใช่แอดมิน บังคับเป็น Bidder เสมอ
  if ($isAdmin) {
    $role = in_array(($_POST['role'] ?? 'Bidder'), $allowedRoles, true) ? $_POST['role'] : 'Bidder';
  } else {
    $role = 'Bidder';
  }
  $password         = (string)($_POST['password'] ?? '');
  $password2        = (string)($_POST['password2'] ?? '');

  // ตรวจความถูกต้อง
  if ($first_name === '' || $last_name === '')  $errors[] = 'กรอกชื่อและนามสกุล';
  if ($company_name === '')                     $errors[] = 'กรอกชื่อบริษัท';
  if (!filter_var($company_email, FILTER_VALIDATE_EMAIL)) $errors[] = 'อีเมลบริษัทไม่ถูกต้อง';
  if (strlen($password) < 8)                    $errors[] = 'รหัสผ่านอย่างน้อย 8 ตัวอักษร';
  if ($password !== $password2)                 $errors[] = 'รหัสผ่านยืนยันไม่ตรงกัน';

  if (!$errors) {
    try {
      // เช็คอีเมลซ้ำ
      $st = $pdo->prepare('SELECT id FROM users WHERE company_email = :email LIMIT 1');
      $st->execute([':email' => $company_email]);
      if ($st->fetch()) {
        $errors[] = 'อีเมลนี้มีผู้ใช้งานแล้ว';
      } else {
        // บันทึก
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $ins = $pdo->prepare("
          INSERT INTO users
            (first_name, last_name, company_name, company_email, password_hash,
             nationality, company_location, role)
          VALUES
            (:fn, :ln, :cn, :email, :ph, :nat, :loc, :role)
        ");
        $ins->execute([
          ':fn'    => $first_name,
          ':ln'    => $last_name,
          ':cn'    => $company_name,
          ':email' => $company_email,
          ':ph'    => $hash,
          ':nat'   => $nationality ?: null,
          ':loc'   => $company_location ?: null,
          ':role'  => $role,
        ]);

        // สมัครสำเร็จ → เปลี่ยนหน้าไป login
        $done = true;
        header('Location: /public/login.php?registered=1');
        exit;
      }
    } catch (Throwable $e) {
      $errors[] = 'เกิดข้อผิดพลาดในการบันทึก: '.$e->getMessage();
    }
  }
}

// ---- แสดงฟอร์ม (GET หรือ POST ที่มี error) ----
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <title>สมัครสมาชิก</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    body{font-family:system-ui,Segoe UI,Arial,sans-serif;max-width:680px;margin:2rem auto;padding:0 1rem;}
    form{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
    form .full{grid-column:1 / -1;}
    label{display:block;font-weight:600;margin-bottom:4px;}
    input,select{width:100%;padding:8px;border:1px solid #ccc;border-radius:6px;}
    .error{background:#ffecec;border:1px solid #f5aca6;padding:10px;border-radius:6px;color:#b30000;margin-bottom:12px;}
    .note{font-size:.9rem;color:#555;}
    button{padding:10px 14px;border:0;background:#0b5; color:#fff;border-radius:8px;cursor:pointer}
    button:hover{background:#0a4;}
    div{padding: 10px;}
  </style>
</head>
<body>
  <h1>สมัครสมาชิก</h1>

  <?php if ($errors): ?>
    <div class="error">
      <strong>กรุณาตรวจสอบ:</strong>
      <ul>
        <?php foreach ($errors as $e): ?><li><?=h($e)?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>
  <?php $isAdmin = (($_SESSION['role'] ?? '')==='Admin' || ($_SESSION['role'] ?? '')==='admin'); ?>
  <form action="" method="post" autocomplete="off" novalidate>
    <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">

    <div>
      <label>ชื่อจริง</label>
      <input type="text" name="first_name" value="<?=h($_POST['first_name'] ?? '')?>" required>
    </div>
    <div>
      <label>นามสกุล</label>
      <input type="text" name="last_name" value="<?=h($_POST['last_name'] ?? '')?>" required>
    </div>

    <div class="full">
      <label>บริษัท</label>
      <input type="text" name="company_name" value="<?=h($_POST['company_name'] ?? '')?>" required>
    </div>

    <div class="full">
      <label>อีเมลบริษัท</label>
      <input type="email" name="company_email" value="<?=h($_POST['company_email'] ?? '')?>" required>
    </div>

    <div>
      <label>สัญชาติ (ไม่บังคับ)</label>
      <input type="text" name="nationality" value="<?=h($_POST['nationality'] ?? '')?>">
    </div>
    <div>
      <label>ที่ตั้งบริษัท (ไม่บังคับ)</label>
      <input type="text" name="company_location" value="<?=h($_POST['company_location'] ?? '')?>">
    </div>
    <?php if ($isAdmin): ?>
      <div>
        <label>สิทธิ์</label>
        <select name="role">
          <option value="Bidder"     <?= (($_POST['role'] ?? '')==='Bidder'?'selected':'') ?>>ผู้ประมูล</option>
          <option value="Purchasing" <?= (($_POST['role'] ?? '')==='Purchasing'?'selected':'') ?>>จัดซื้อ</option>
          <option value="Admin"      <?= (($_POST['role'] ?? '')==='Admin'?'selected':'') ?>>ผู้ดูแลระบบ</option>
        </select>
        <div class="note">ใช้เฉพาะผู้ดูแลระบบเท่านั้น</div>
      </div>
    <?php else: ?>
      <!-- ไม่ใช่แอดมิน: ซ่อน select และบังคับเป็น Bidder -->
      <input type="hidden" name="role" value="Bidder">
    <?php endif; ?>
    <div></div>

    <div>
      <label>รหัสผ่าน</label>
      <input type="password" name="password" minlength="8" required>
    </div>
    <div>
      <label>ยืนยันรหัสผ่าน</label>
      <input type="password" name="password2" minlength="8" required>
    </div>

    <div class="full">
      <button type="submit">สมัครสมาชิก</button>
    </div>
  </form>

  <p class="note">มีบัญชีอยู่แล้ว? <a href="login.php">เข้าสู่ระบบ</a></p>
</body>
</html>
