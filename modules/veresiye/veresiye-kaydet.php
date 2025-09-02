<?php
require_once '../../includes/config.php';
checkLogin();

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    exit(json_encode(['error' => 'Geçersiz istek']));
}

try {
    // Veresiye kaydı ekle
    $stmt = $conn->prepare("INSERT INTO veresiye (musteri_id, tutar, vade_tarihi, aciklama) 
                           VALUES (?, ?, ?, ?)");
    $stmt->execute([
        $_POST['musteri_id'],
        $_POST['tutar'],
        $_POST['vade_tarihi'],
        $_POST['aciklama'] ?? null
    ]);
    
    // Kasa hareketine ekle
    $stmt = $conn->prepare("INSERT INTO kasa_hareketleri (tip, kategori, tutar, aciklama, personel_id) 
                           VALUES ('GELIR', 'VERESIYE', ?, ?, ?)");
    $stmt->execute([
        $_POST['tutar'],
        'Veresiye satış - ' . $_POST['aciklama'],
        $_SESSION['user_id']
    ]);
    
    echo json_encode(['success' => true, 'id' => $conn->lastInsertId()]);
    
} catch(PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
} 