<?php
require_once '../../includes/config.php';
checkLogin();

// Sadece yöneticiler erişebilir
if ($_SESSION['user_type'] != 'admin_personel') {
    exit(json_encode(['error' => 'Yetkisiz erişim']));
}

if (!isset($_GET['id'])) {
    exit(json_encode(['error' => 'ID parametresi gerekli']));
}

$id = intval($_GET['id']);

// Kendini silmeye çalışıyorsa engelle
if ($id == $_SESSION['user_id']) {
    exit(json_encode(['error' => 'Kendi hesabınızı silemezsiniz']));
}

try {
    // Personelin ilişkili kayıtlarını kontrol et
    $stmt = $conn->prepare("SELECT 
        (SELECT COUNT(*) FROM kasa_hareketleri WHERE personel_id = ?) as kasa_sayisi,
        (SELECT COUNT(*) FROM stok_hareketleri WHERE personel_id = ?) as stok_sayisi");
    $stmt->execute([$id, $id]);
    $kontrol = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($kontrol['kasa_sayisi'] > 0 || $kontrol['stok_sayisi'] > 0) {
        exit(json_encode(['error' => 'Bu personelin sistemde kayıtlı işlemleri olduğu için silinemez']));
    }
    
    // Personeli sil - firma_personelleri tablosundan
    $stmt = $conn->prepare("DELETE FROM firma_personelleri WHERE id = ? AND firma_id = ?");
    $stmt->execute([$id, $_SESSION['firma_id']]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Kayıt bulunamadı']);
    }
    
} catch(PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?> 