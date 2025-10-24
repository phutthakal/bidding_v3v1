<?php
// services/do_register.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require __DIR__ . '/../inc/db.php';

header('Content-Type: text/html; charset=utf-8');

// รับข้อมูล
$firstName  = trim($_POST['first_name'] ?? '');
$lastName   = trim($_POST['last_name'] ?? '');
$company    = trim($_POST['company_name'] ?? '');
$location   = trim($_POST['company_location'] ?? '');
$email      = trim($_POST['company_email'] ?? '');
$nation     = trim($_POST['nationality'] ?? '');
$password   = $_POST['password'] ?? '';
$confirm    = $_POST['password_confirm'] ?? '';
$role       = 'Bidder'; // บังคับเป็น Bidder เสมอ

// ตรวจพื้นฐาน
$errors = [];
if ($firstName === '' || $lastName === '')      { $errors[] = 'กรอกชื่อและนามสกุลให้ครบ'; }
if ($company === '')                             { $errors[] = 'กรอกชื่อบริษัท'; }
if (!filter_var($email, FILTER_VALIDATE_EMAIL))  { $errors[] = 'อีเมลไม่ถูกต้อง'; }
if (strlen($password) < 8)                      { $errors[] = 'รหัสผ่านต้องอย่างน้อย 8 ตัวอักษร'; }
if ($password !== $confirm)                     { $errors[] = 'รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน'; }

if ($errors) {
  $_SESSION['flash'] = '❌ ' . implode(' | ', $errors);
  header('Location: /public/register.php');
  exit;
}

// เช็คอีเมลซ้ำ
$stm = $pdo->prepare('SELECT id FROM users WHERE company_email = :email LIMIT 1');
$stm->execute([':email' => $email]);
if ($stm->fetch()) {
  $_SESSION['flash'] = '❌ อีเมลนี้ถูกใช้แล้ว';
  header('Location: /public/register.php');
  exit;
}

// เข้ารหัสรหัสผ่าน
$hash = password_hash($password, PASSWORD_DEFAULT);

// บันทึก
$ins = $pdo->prepare('
  INSERT INTO users
  (first_name, last_name, company_name, company_email, password_hash, nationality, company_location, role, is_active)
  VALUES
  (:fn, :ln, :cn, :em, :ph, :na, :cl, :role, 1)
');
$ins->execute([
  ':fn'   => $firstName,
  ':ln'   => $lastName,
  ':cn'   => $company,
  ':em'   => $email,
  ':ph'   => $hash,
  ':na'   => $nation !== '' ? $nation : null,
  ':cl'   => $location !== '' ? $location : null,
  ':role' => $role,
]);

// สมัครสำเร็จ → เข้าสู่ระบบให้อัตโนมัติ (ถ้าอยาก)
$userId = (int)$pdo->lastInsertId();
session_regenerate_id(true);
$_SESSION['user_id'] = $userId;
$_SESSION['role']    = $role;

$_SESSION['flash'] = '✅ สมัครสำเร็จ ยินดีต้อนรับคุณ ' . htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8');
header('Location: /index.php'); // เปลี่ยนเส้นทางไปหน้าแรกของคุณ
