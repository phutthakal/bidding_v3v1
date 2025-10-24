<?php
// inc/session.php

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
