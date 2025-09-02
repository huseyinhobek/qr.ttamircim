<?php
require_once '../../includes/config.php';
checkLogin();

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    exit(json_encode(['error' => 'Geçersiz istek']));
}

try {
    // Stok no kontrolü
    $stmt = $conn->prepare("SELECT id FROM urunler WHERE barkod = ?");
    $stmt->execute([$_POST['barkod']]);
    if ($stmt->fetch()) {
        exit(json_encode(['error' => 'Bu stok numarası zaten kullanılıyor']));
    }
    
    // Yeni ürün kaydı
    $stmt = $conn->prepare("INSERT INTO urunler (
        barkod, ad, marka, model, stok_adedi, alis_fiyati, satis_fiyati
    ) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->execute([
        $_POST['barkod'],
        $_POST['ad'],
        $_POST['marka'] ?? null,
        $_POST['model'] ?? null,
        $_POST['stok_adedi'],
        $_POST['alis_fiyati'],
        $_POST['satis_fiyati']
    ]);
    
    // İlk stok hareketi kaydı
    if ($_POST['stok_adedi'] > 0) {
        $urun_id = $conn->lastInsertId();
        
        $stmt = $conn->prepare("INSERT INTO stok_hareketleri (
            urun_id, tip, adet, aciklama, personel_id
        ) VALUES (?, 'GIRIS', ?, 'İlk stok girişi', ?)");
        
        $stmt->execute([
            $urun_id,
            $_POST['stok_adedi'],
            $_SESSION['user_id']
        ]);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Ürün başarıyla kaydedildi'
    ]);
    
} catch(PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
} 