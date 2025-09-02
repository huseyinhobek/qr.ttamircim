<?php
require_once '../../includes/config.php';
checkLogin();

header('Content-Type: application/json');

try {
    // JSON verisini al
    $data = json_decode(file_get_contents('php://input'), true);

    // Gerekli alanları kontrol et
    if (!isset($data['servis_id'], $data['marka'], $data['model'], $data['siparis_urun'])) {
        throw new Exception('Eksik veri gönderildi');
    }

    // Siparişi kaydet
    $sql = "INSERT INTO siparisler (
        servis_id, marka, model, siparis_urun
    ) VALUES (?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $data['servis_id'],
        $data['marka'],
        $data['model'],
        $data['siparis_urun']
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Sipariş başarıyla eklendi'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} 