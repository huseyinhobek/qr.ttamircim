<?php
// Hata mesajlarını geçici olarak aç
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../includes/config.php';
require_once '../../includes/currency.php';
checkLogin();

// JSON verisini al
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data || !is_array($data)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Geçersiz veri formatı']);
    exit;
}

try {
    // Dolar kurunu al
    $dolar_kuru = getTCMBDolarKuru();
    if (!$dolar_kuru) {
        $dolar_kuru = 1; // Varsayılan değer
    }
    
    // Dolar kurunu sayıya çevir
    $dolar_kuru = floatval($dolar_kuru);
    
    // Her bir cihaz için güncelleme yap
    foreach ($data as $item) {
        if (!isset($item['id']) || !isset($item['tahmini_ucret']) || !isset($item['maliyet'])) {
            continue;
        }
        
        $id = intval($item['id']);
        $tahmini_ucret = floatval($item['tahmini_ucret']);
        $maliyet_dolar = floatval($item['maliyet']);
        
        // Dolar maliyetini TL'ye çevir
        $maliyet_tl = $maliyet_dolar * $dolar_kuru;
        
        // Servis kaydını güncelle
        $sql = "UPDATE servis_kayitlari SET 
                tahmini_ucret = ?, 
                maliyet = ? 
                WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([$tahmini_ucret, $maliyet_tl, $id]);
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?> 