<?php
require_once '../../includes/config.php';
checkLogin();

header('Content-Type: application/json');

try {
    if (!isset($_GET['barkod'])) {
        throw new Exception('Barkod parametresi gerekli');
    }

    $barkod = trim($_GET['barkod']);
    if (empty($barkod)) {
        throw new Exception('Barkod boş olamaz');
    }

    // Ürünü ara
    $stmt = $conn->prepare("SELECT * FROM urunler WHERE barkod = ? OR stok_no = ?");
    $stmt->execute([$barkod, $barkod]);
    $urun = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$urun) {
        throw new Exception('Ürün bulunamadı');
    }

    // Stok kontrolü
    if ($urun['stok_adedi'] <= 0) {
        throw new Exception('Ürün stokta yok');
    }

    echo json_encode([
        'success' => true,
        'urun' => [
            'id' => $urun['id'],
            'ad' => $urun['ad'],
            'fiyat' => $urun['satis_fiyati'],
            'stok' => $urun['stok_adedi']
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} 