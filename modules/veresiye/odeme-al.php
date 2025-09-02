<?php
require_once '../../includes/config.php';
checkLogin();

if (!isset($_GET['id'])) {
    exit(json_encode(['error' => 'ID parametresi gerekli']));
}

$id = intval($_GET['id']);

try {
    // Veresiye bilgilerini al
    $stmt = $conn->prepare("SELECT * FROM veresiye WHERE id = ?");
    $stmt->execute([$id]);
    $veresiye = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$veresiye) {
        exit(json_encode(['error' => 'Kayıt bulunamadı']));
    }
    
    // Veresiye durumunu güncelle
    $stmt = $conn->prepare("UPDATE veresiye SET odendi = 1 WHERE id = ?");
    $stmt->execute([$id]);
    
    // Kasa hareketine ekle
    $stmt = $conn->prepare("INSERT INTO kasa_hareketleri (tip, kategori, tutar, aciklama, personel_id) 
                           VALUES ('GELIR', 'VERESIYE_TAHSILAT', ?, ?, ?)");
    $stmt->execute([
        $veresiye['tutar'],
        'Veresiye tahsilatı - ' . $veresiye['aciklama'],
        $_SESSION['user_id']
    ]);
    
    echo json_encode(['success' => true]);
    
} catch(PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
} 