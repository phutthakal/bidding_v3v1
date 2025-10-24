<?php
// inc/session.php
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax'); // ถ้ามี cross-site POST อาจต้องเป็น None + secure
// ini_set('session.cookie_secure', 1);    // เปิดเมื่อใช้ HTTPS จริง

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}
