<?php
try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=biddingv3;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('DB connect error: ' . $e->getMessage());
}