<?php
require_once '../../includes/config.php';
checkLogin();

if (!isset($_GET['id'])) {
    exit(json_encode(['error' => 'ID parametresi gerekli']));
}

$id = intval($_GET['id']);

try {
    // İlişkili kayıtları kontrol et
    $stmt = $conn->prepare("SELECT 
        (SELECT COUNT(*) FROM satis_detay WHERE urun_id = ?) as satis_sayisi,
        (SELECT COUNT(*) FROM stok_hareketleri WHERE urun_id = ?) as hareket_sayisi");
    $stmt->execute([$id, $id]);
    $kontrol = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($kontrol['satis_sayisi'] > 0 || $kontrol['hareket_sayisi'] > 0) {
        exit(json_encode(['error' => 'Bu ürüne ait satış veya stok hareketi kayıtları olduğu için silinemez']));
    }
    
    // Ürünü sil
    $stmt = $conn->prepare("DELETE FROM urunler WHERE id = ?");
    $stmt->execute([$id]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Kayıt bulunamadı']);
    }
    
} catch(PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
} 