<?php
// public/login.php
require_once __DIR__ . '/../inc/session.php';
require_once __DIR__ . '/../inc/auth.php';

// ===== CSRF =====
if (empty($_SESSION['csrf'])) {
  $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// ===== Simple rate-limit (ต่อ email / ต่อ IP) =====
function too_many_attempts($key, $limit=5, $window=900){ // 5 ครั้ง / 15 นาที
  $now = time();
  $_SESSION['login_attempts'][$key] = array_filter($_SESSION['login_attempts'][$key] ?? [], fn($t)=>($now-$t)<$window);
  return count($_SESSION['login_attempts'][$key]) >= $limit;
}
function record_attempt($key){
  $_SESSION['login_attempts'][$key][] = time();
}

// ===== Logic =====
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // CSRF
  if (empty($_POST['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
    $errors[] = 'Invalid CSRF token';
  }

  $email = trim($_POST['company_email'] ?? '');
  $pass  = (string)($_POST['password'] ?? '');
  $key   = strtolower($email) . '|' . ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'อีเมลไม่ถูกต้อง';
  }
  if ($pass === '') {
    $errors[] = 'กรอกรหัสผ่าน';
  }

  if (!$errors && too_many_attempts($key)) {
    $errors[] = 'พยายามเข้าสู่ระบบมากเกินไป กรุณาลองใหม่ภายหลัง';
  }

  if (!$errors) {
    $st = $pdo->prepare('SELECT id, first_name, last_name, password_hash, role FROM users WHERE company_email = :email LIMIT 1');
    $st->execute([':email' => $email]);
    $u = $st->fetch(PDO::FETCH_ASSOC);

    if (!$u || !password_verify($pass, $u['password_hash'])) {
      record_attempt($key);
      $errors[] = '❌ อีเมลหรือรหัสผ่านไม่ถูกต้อง';
    } else {
      // สำเร็จ
      session_regenerate_id(true);
      $_SESSION['user_id'] = (int)$u['id'];
      $_SESSION['role']    = (string)$u['role'];
      $_SESSION['name']    = trim(($u['first_name'] ?? '').' '.($u['last_name'] ?? ''));

      // (ทางเลือก) จำการล็อกอิน 30 วันด้วย cookie ของคุณเอง + token DB

      // เคลียร์ attempts
      unset($_SESSION['login_attempts'][$key]);

      // ไปหน้า dashboard (ปรับพาธตามจริง)
      header('Location: /biddingv3/rooms.php');
      exit;
    }
  }
}
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <title>เข้าสู่ระบบ</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    body{font-family:system-ui,Segoe UI,Arial,sans-serif;max-width:420px;margin:2rem auto;padding:0 1rem;}
    form{display:grid;gap:12px;}
    label{font-weight:600}
    input{width:100%;padding:10px;border:1px solid #ccc;border-radius:8px;}
    button{padding:10px 14px;border:0;background:#0b5;color:#fff;border-radius:8px;cursor:pointer}
    button:hover{background:#0a4}
    .error{background:#ffecec;border:1px solid #f5aca6;padding:10px;border-radius:6px;color:#b30000;margin-bottom:12px;}
    .note{font-size:.9rem;color:#555;}
    .success{background:#e7ffef;border:1px solid #a5e2b6;padding:10px;border-radius:6px;color:#135b2d;margin-bottom:12px;}
  </style>
</head>
<body>
  <h1>เข้าสู่ระบบ</h1>

  <?php if (isset($_GET['registered'])): ?>
    <div class="success">สมัครสำเร็จแล้ว กรุณาเข้าสู่ระบบ</div>
  <?php endif; ?>

  <?php if ($errors): ?>
    <div class="error">
      <ul><?php foreach ($errors as $e): ?><li><?=h($e)?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <form action="" method="post" autocomplete="off" novalidate>
    <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
    <div>
      <label>อีเมลบริษัท</label>
      <input type="email" name="company_email" value="<?=h($_POST['company_email'] ?? '')?>" required>
    </div>
    <div>
      <label>รหัสผ่าน</label>
      <input type="password" name="password" required>
    </div>
    <button type="submit">เข้าสู่ระบบ</button>
  </form>

  <p class="note">
    ยังไม่มีบัญชี? 
    <?php if (($_SESSION['role'] ?? '') === 'Admin' || ($_SESSION['role'] ?? '') === 'admin'): ?>
      <a href="register.php">สมัครสมาชิก (เฉพาะแอดมิน)</a>
    <?php else: ?>
      ติดต่อผู้ดูแลระบบเพื่อสมัครสมาชิก
    <?php endif; ?>
  </p>
</body>
</html>
