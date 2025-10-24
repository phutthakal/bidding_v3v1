<?php
// inc/require_login.php
// เปิด session อย่างปลอดภัย
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.cookie_secure', 1); // เปิดเมื่ออยู่บน HTTPS จริง

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

// ตรวจว่าเป็น API ไหม (อยู่โฟลเดอร์ /services/ หรือ header รับ JSON หรือเรียกผ่าน AJAX)
function _is_api_request(): bool {
  $uri    = $_SERVER['REQUEST_URI'] ?? '';
  $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
  $xrw    = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
  if (strpos($uri, '/services/') !== false) return true;
  if (strpos($accept, 'application/json') !== false) return true;
  if ($xrw === 'xmlhttprequest') return true;
  return false;
}

// ยังไม่ล็อกอิน → ส่ง 401 สำหรับ API หรือ redirect ไป login สำหรับหน้าเว็บ
if (empty($_SESSION['user_id'])) {
  if (_is_api_request()) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok'=>false,'message'=>'UNAUTHORIZED']);
  } else {
    $next = urlencode($_SERVER['REQUEST_URI'] ?? '/');
    header('Location: /public/login.php?next='.$next);
  }
  exit;
}

// กันตั้งค่าซ้ำเมื่อไฟล์นี้ถูก require หลายรอบ
if (!defined('APP_SESSION_BOOTSTRAPPED')) {
    // ตั้งค่าให้เสร็จก่อนเริ่ม session
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    // เลือกได้: 'Lax' หรือ 'Strict' ตามต้องการ
    ini_set('session.cookie_samesite', 'Lax');

    define('APP_SESSION_BOOTSTRAPPED', true);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}


// ตั้งตัวแปรอำนวยความสะดวกให้ไฟล์ที่ include เรียกใช้ต่อ
$authUserId = (int)$_SESSION['user_id'];
$authRole   = (string)($_SESSION['role'] ?? '');
$authName   = (string)($_SESSION['name'] ?? '');
