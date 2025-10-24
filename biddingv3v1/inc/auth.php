<?php
// session_start();
// สมมติว่าเรา "ล็อกอินแล้ว" และเป็น admin ชั่วคราว
// ภายหลังค่อยเชื่อมกับระบบ login จริง
// if (!isset($_SESSION['user_id'])) {
//   $_SESSION['user_id'] = 1;
//   $_SESSION['role'] = 'admin';
// }

// บังคับเฉพาะ admin เข้าหน้านี้ได้
function require_admin() {
  if (($_SESSION['role'] ?? null) !== 'admin') {
    http_response_code(403);
    exit('Forbidden: admin only');
  }
}
