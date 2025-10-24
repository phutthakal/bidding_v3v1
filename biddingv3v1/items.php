<?php
// items.php
// (ถ้ามีระบบล็อกอิน/สิทธิ์ ให้ require ไฟล์ auth ตามระบบของคุณ)
require __DIR__ . '/inc/auth.php';
require __DIR__.'/inc/require_login.php';
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <title>รายการสินค้า</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;margin:20px;}
    h1{margin:0 0 12px;}
    .toolbar{display:flex;gap:8px;align-items:center;margin-bottom:12px;}
    table{width:100%;border-collapse:collapse;}
    thead th{background:#f5f5f5;text-align:left;padding:10px;border-bottom:1px solid #ddd;}
    tbody td{padding:10px;border-bottom:1px solid #eee;vertical-align:middle;}
    .price{font-weight:600;}
    .status.open{color:#0a7;}
    .status.closed{color:#c33;}
    .bidcell form{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
    .bidcell input[type="number"]{width:140px;padding:6px 8px}
    .bidcell button{padding:6px 10px;cursor:pointer}
    .muted{color:#666;font-size:12px}
    .right{margin-left:auto}
    .hidden{display:none}
  </style>
</head>
<body>
  <h1>รายการสินค้า (Items)</h1>

  <div class="toolbar">
    <div class="muted">อัปเดตอัตโนมัติทุก 5 วินาที</div>
    <button id="btnRefresh" class="right">รีเฟรชเดี๋ยวนี้</button>
    <button onclick="back()">ย้อนกลับ</button>
  </div>

  <table id="itemsTable">
    <thead>
      <tr>
        <th style="width: 100px;"></th>
        <th style="width: 50px;">ID</th>
        <th style="width: 100px;;">สินค้า</th>
        <th style="width: 100px;">ราคาเริ่มต้น</th>
        <th style="width: 100px;">จำนวน</th>
        <th style="width: 100px;">เวลาปิด</th>
        <th style="width: 100px;">สถานะ</th>
        <th style="width: 100px;">รายละเอียด</th>
        <th style="width: 700px;">ประมูล</th>
      </tr>
    </thead>
    <tbody id="itemsTbody">
      <!-- เติมด้วย JS -->
    </tbody>
  </table>

  <noscript>ต้องเปิดใช้งาน JavaScript</noscript>

  <!-- ใน items.php ท้าย <body> -->
  <script src="assets/common.js"></script>
  <script src="assets/countdown.js" defer></script>
  <script src="assets/refresh_items.js" defer></script>

</body>
</html>
