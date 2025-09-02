<?php
require_once '../../includes/config.php';
checkLogin();

header('Content-Type: application/json');

try {
    // POST verilerini al
    $ad_soyad = $_POST['ad_soyad'] ?? '';
    $telefon = $_POST['telefon'] ?? '';

    if (empty($ad_soyad) || empty($telefon)) {
        throw new Exception('Ad soyad ve telefon zorunludur');
    }

    // Önce bu telefon numarasına sahip müşteri var mı kontrol et
    $stmt = $conn->prepare("SELECT * FROM musteriler WHERE telefon = ?");
    $stmt->execute([$telefon]);
    $mevcut_musteri = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($mevcut_musteri) {
        // Müşteri zaten varsa, mevcut müşteriyi dön
        echo json_encode([
            'success' => true,
            'mevcut' => true,
            'musteri' => $mevcut_musteri
        ]);
        exit;
    }

    // Yeni müşteri kaydı
    $stmt = $conn->prepare("INSERT INTO musteriler (ad_soyad, telefon) VALUES (?, ?)");
    $stmt->execute([$ad_soyad, $telefon]);
    
    $musteri_id = $conn->lastInsertId();
    
    // Yeni eklenen müşteriyi getir
    $stmt = $conn->prepare("SELECT * FROM musteriler WHERE id = ?");
    $stmt->execute([$musteri_id]);
    $yeni_musteri = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'mevcut' => false,
        'musteri' => $yeni_musteri
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} 