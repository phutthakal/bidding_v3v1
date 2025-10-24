<?php

require __DIR__ . '/../inc/require_login.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/auth.php';

if (empty($_SESSION['user_id'])) {
  http_response_code(401);
  echo json_encode(['ok'=>false,'message'=>'UNAUTHORIZED']);
  exit;
}

$authUserId = (int)$_SESSION['user_id'];
$itemId     = (int)($_POST['item_id'] ?? 0);
$clientBid  = isset($_POST['bid_price']) ? (float)$_POST['bid_price'] : null;

try {
  $pdo->beginTransaction();

  // 1) ล็อกแถว item เพื่ออ่านราคาเปิด + สถานะอย่างปลอดภัย
  $stmt = $pdo->prepare("
    SELECT id, starting_price, start_at, end_at, status
    FROM items
    WHERE id = :id
    FOR UPDATE
  ");
  $stmt->execute([':id' => $itemId]);
  $item = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$item) {
    $pdo->rollBack();
    http_response_code(404);
    echo json_encode(['ok'=>false,'message'=>'ITEM_NOT_FOUND']);
    exit;
  }

  // 2) สถานะสินค้า
  if ($item['status'] !== 'Open') {
    $pdo->rollBack();
    http_response_code(409);
    echo json_encode(['ok'=>false,'message'=>'ITEM_NOT_OPEN']);
    exit;
  }

  // 3) ดูว่าผู้ใช้เคยบิดสินค้านี้หรือยัง
  $stmt = $pdo->prepare("
    SELECT bid_price
    FROM bids
    WHERE item_id = :iid AND user_id = :uid
    ORDER BY id DESC
    LIMIT 1
    FOR UPDATE
  ");
  $stmt->execute([':iid'=>$itemId, ':uid'=>$authUserId]);
  $last = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$last) {
    // ----- รอบแรกของผู้ใช้นี้ → บังคับเป็น "ราคาเปิด"
    $bidPrice = (float)$item['starting_price'];
  } else {
    // ----- เคยบิดแล้ว → ใช้ราคาอ้างอิงเป็น "ราคาล่าสุดของผู้ใช้เอง"
    $lastMyPrice = (float)$last['bid_price'];

    // ตัวอย่างกติกา: ต้อง "ลดลง" จากราคาล่าสุดของตัวเอง (reverse auction)
    // หากไม่ต้องการบังคับลด ให้ตัดบล็อก if นี้ทิ้ง
    if (!is_numeric($clientBid)) {
      $pdo->rollBack();
      http_response_code(422);
      echo json_encode(['ok'=>false,'message'=>'INVALID_BID_PRICE']);
      exit;
    }
    $bidPrice = (float)$clientBid;

    if (!($bidPrice > 0)) {
      $pdo->rollBack();
      http_response_code(422);
      echo json_encode(['ok'=>false,'message'=>'BID_PRICE_MUST_BE_POSITIVE']);
      exit;
    }

    if (!($bidPrice < $lastMyPrice)) {
      $pdo->rollBack();
      http_response_code(409);
      echo json_encode([
        'ok'=>false,
        'message'=>'BID_MUST_BE_LOWER_THAN_YOUR_LAST',
        'your_last_price'=>$lastMyPrice
      ]);
      exit;
    }

    // (ถ้ามีกติกา "ขั้นต่ำต้องลดไม่น้อยกว่า X บาท/เปอร์เซ็นต์" ใส่เช็คเพิ่มตรงนี้ได้)
    // ตัวอย่างเปอร์เซ็นต์ขั้นต่ำ:
    // $minPercent = 0.5; // 0.5% ลดขั้นต่ำ
    // if ($bidPrice > $lastMyPrice * (1 - $minPercent/100)) { ... }
  }

  // 4) บันทึกบิด
  $ins = $pdo->prepare("
    INSERT INTO bids (item_id, user_id, bid_price)
    VALUES (:iid, :uid, :price)
  ");
  $ins->execute([':iid'=>$itemId, ':uid'=>$authUserId, ':price'=>$bidPrice]);

  $pdo->commit();
  http_response_code(200);
  echo json_encode([
    'ok'=>true,
    'bid_price'=>$bidPrice,
    'note'=> !$last
      ? 'FIRST_BID_USED_OPENING_PRICE'
      : 'BID_AGAINST_OWN_LAST_PRICE'
  ]);

} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  http_response_code(500);
  echo json_encode(['ok'=>false,'message'=>'SERVER_ERROR','error'=>$e->getMessage()]);
}
