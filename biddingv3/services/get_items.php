<?php
header('Content-Type: application/json; charset=utf-8');

try {
  require_once __DIR__ . '/../inc/db.php';

  $roomId = isset($_GET['room_id']) ? (int) $_GET['room_id'] : null;

  // 1) อัปเดตสถานะทั้งหมด (หรือเฉพาะห้อง) ให้เป็น Wait / Open / Closed
  $sqlUpdate = "
    UPDATE items
    SET status = CASE
      WHEN NOW() < start_at THEN 'Wait'
      WHEN NOW() >= start_at AND NOW() < end_at THEN 'Open'
      ELSE 'Closed'
    END
    " . ($roomId !== null ? "WHERE room_id = :room_id" : "");

  $stmtUpd = $pdo->prepare($sqlUpdate);
  if ($roomId !== null) {
    $stmtUpd->bindValue(':room_id', $roomId, PDO::PARAM_INT);
  }
  $stmtUpd->execute();

  // 2) ดึงรายการกลับมาแสดง
  $sql = "
    SELECT id, title, room_id, starting_price, unit, quantity, unit1, start_at, end_at, status
    FROM items
    WHERE 1=1
  ";
  if ($roomId !== null) {
    $sql .= " AND room_id = :room_id";
  }
  $sql .= " ORDER BY end_at DESC LIMIT 50";

  $stmt = $pdo->prepare($sql);
  if ($roomId !== null) {
    $stmt->bindValue(':room_id', $roomId, PDO::PARAM_INT);
  }
  $stmt->execute();
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

  echo json_encode([
    'ok'      => true,
    'room_id' => $roomId,
    'count'   => count($rows),
    'items'   => $rows,
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode([
    'ok' => false,
    'error' => 'SERVER_ERROR',
    'msg' => $e->getMessage()
  ], JSON_UNESCAPED_UNICODE);
}
