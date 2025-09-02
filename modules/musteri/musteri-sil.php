<?php
require_once '../../includes/config.php';
checkLogin();

if (!isset($_GET['id'])) {
    exit(json_encode(['error' => 'ID parametresi gerekli']));
}

$id = intval($_GET['id']);

try {
    // Önce müşterinin ilişkili kayıtlarını kontrol et
    $stmt = $conn->prepare("SELECT 
        (SELECT COUNT(*) FROM servis_kayitlari WHERE musteri_id = ?) as servis_sayisi,
        (SELECT COUNT(*) FROM veresiye WHERE musteri_id = ? AND odendi = 0) as veresiye_sayisi");
    $stmt->execute([$id, $id]);
    $kontrol = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($kontrol['servis_sayisi'] > 0) {
        exit(json_encode(['error' => 'Bu müşteriye ait servis kayıtları bulunduğu için silinemez']));
    }
    
    if ($kontrol['veresiye_sayisi'] > 0) {
        exit(json_encode(['error' => 'Bu müşterinin ödenmemiş veresiye kayıtları olduğu için silinemez']));
    }
    
    // Müşteri kaydını sil
    $stmt = $conn->prepare("DELETE FROM musteriler WHERE id = ?");
    $stmt->execute([$id]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Kayıt bulunamadı']);
    }
    
} catch(PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
} 