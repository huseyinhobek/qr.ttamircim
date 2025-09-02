<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
checkLogin();

header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Geçersiz istek metodu');
    }

    $siparisId = isset($_POST['siparis_id']) ? intval($_POST['siparis_id']) : 0;
    $maliyetUsd = isset($_POST['maliyet_usd']) ? floatval($_POST['maliyet_usd']) : 0;

    if ($siparisId <= 0) {
        throw new Exception('Geçersiz sipariş ID');
    }

    $sql = "UPDATE siparisler SET maliyet_usd = :maliyet_usd WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':maliyet_usd' => $maliyetUsd,
        ':id' => $siparisId
    ]);

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} 