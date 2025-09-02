<?php
require_once '../../includes/config.php';
checkLogin();

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['siparis_ids'])) {
        throw new Exception('Silinecek sipariş ID\'leri belirtilmedi');
    }

    $siparisIds = $data['siparis_ids'];

    $sql = "DELETE FROM siparisler WHERE id IN (" . implode(',', array_fill(0, count($siparisIds), '?')) . ")";
    $stmt = $conn->prepare($sql);
    
    foreach ($siparisIds as $key => $id) {
        $stmt->bindValue($key + 1, $id);
    }
    
    $stmt->execute();

    echo json_encode([
        'success' => true,
        'message' => count($siparisIds) . ' adet sipariş silindi'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} 