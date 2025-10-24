<?php
// services/get_my_rank.php
session_start();
require __DIR__ . '/../inc/db.php';

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
  http_response_code(401);
  echo json_encode(['ok'=>false, 'message'=>'UNAUTHORIZED']);
  exit;
}

$authUserId = (int)$_SESSION['user_id'];
$itemId     = (int)($_POST['item_id'] ?? 0);
if ($itemId <= 0) {
  http_response_code(422);
  echo json_encode(['ok'=>false, 'message'=>'INVALID_ITEM_ID']);
  exit;
}

try {
  // ดึงราคาดีสุดของ “แต่ละ user” (ต่ำสุด) พร้อมเวลาที่เสนอราคาดีสุดครั้งแรก
  // หมายเหตุ: ถ้า MySQL 8+ ใช้ CTE + WINDOW ได้
  $sql = "
    WITH u_best AS (
      SELECT
        user_id,
        MIN(bid_price)        AS best_price,
        MIN(created_at)       AS first_time
      FROM bids
      WHERE item_id = :iid
      GROUP BY user_id
    ),
    ranked AS (
      SELECT
        user_id,
        best_price,
        first_time,
        DENSE_RANK() OVER (ORDER BY best_price ASC, first_time ASC) AS rnk
      FROM u_best
    )
    SELECT
      (SELECT COUNT(*) FROM u_best) AS total_competitors,
      (SELECT user_id FROM ranked ORDER BY rnk ASC LIMIT 1) AS leader_user_id,
      (SELECT best_price FROM ranked ORDER BY rnk ASC LIMIT 1) AS leader_price,
      r2.rnk          AS my_rank,
      r2.best_price   AS my_best_price,
      r2.first_time   AS my_first_time
    FROM ranked r2
    WHERE r2.user_id = :uid
    LIMIT 1
  ";

  $stmt = $pdo->prepare($sql);
  $stmt->execute([':iid'=>$itemId, ':uid'=>$authUserId]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$row) {
    // ผู้ใช้ยังไม่เคยบิด → ไม่มีอันดับ
    // แต่ยังบอก leader/competitors ได้จากตารางรวม
    $stmt2 = $pdo->prepare("
      SELECT
        COUNT(DISTINCT user_id)               AS total_competitors,
        MIN(bid_price)                        AS leader_price
      FROM bids
      WHERE item_id = :iid
    ");
    $stmt2->execute([':iid'=>$itemId]);
    $g = $stmt2->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
      'ok' => true,
      'has_my_bid' => false,
      'my_rank' => null,
      'my_best_price' => null,
      'leader_price' => $g['leader_price'] !== null ? (float)$g['leader_price'] : null,
      'total_competitors' => (int)$g['total_competitors'],
      'message' => 'NO_BID_YET'
    ]);
    exit;
  }

  $myRank      = (int)$row['my_rank'];
  $myBest      = (float)$row['my_best_price'];
  $leaderPrice = $row['leader_price'] !== null ? (float)$row['leader_price'] : null;
  $total       = (int)$row['total_competitors'];

  echo json_encode([
    'ok' => true,
    'has_my_bid' => true,
    'my_rank' => $myRank,
    'my_best_price' => $myBest,
    'leader_price' => $leaderPrice,
    'gap_from_leader' => ($leaderPrice !== null ? max(0, $myBest - $leaderPrice) : null),
    'total_competitors' => $total
  ]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false, 'message'=>'SERVER_ERROR', 'error'=>$e->getMessage()]);
}

/*
-- ถ้าเป็น MySQL 5.x (ไม่มี WINDOW) แนวคิดคำนวณ rank:
-- 1) ทำ u_best เป็น derived table
-- 2) คำนวณ rank = 1 + จำนวนคนที่ (best_price < my) OR (best_price = my AND first_time < my)
--
-- ตัวอย่าง:
-- SELECT
--   1 + COUNT(*) AS my_rank
-- FROM u_best ub2
-- WHERE (ub2.best_price < my.best_price)
--    OR (ub2.best_price = my.best_price AND ub2.first_time < my.first_time);
*/
