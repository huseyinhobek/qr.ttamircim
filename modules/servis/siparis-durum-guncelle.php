<?php
require_once '../../includes/config.php';
checkLogin();

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['siparis_ids']) || !isset($data['durum'])) {
        throw new Exception('Gerekli parametreler eksik');
    }

    $siparisIds = $data['siparis_ids'];
    $yeniDurum = $data['durum'];

    // Durum değerini kontrol et
    $gecerliDurumlar = ['BEKLEMEDE', 'SIPARIS_VERILDI', 'TAMAMLANDI'];
    if (!in_array($yeniDurum, $gecerliDurumlar)) {
        throw new Exception('Geçersiz durum değeri');
    }

    // Her bir ID için ayrı bir sorgu hazırla
    $basarili = true;
    $conn->beginTransaction();

    foreach ($siparisIds as $id) {
        $sql = "UPDATE siparisler SET durum = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt->execute([$yeniDurum, $id])) {
            $basarili = false;
            break;
        }
    }

    if ($basarili) {
        $conn->commit();
        echo json_encode([
            'success' => true,
            'message' => 'Sipariş durumları güncellendi'
        ]);
    } else {
        $conn->rollBack();
        throw new Exception('Güncelleme sırasında bir hata oluştu');
    }

} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollBack();
    }
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} 