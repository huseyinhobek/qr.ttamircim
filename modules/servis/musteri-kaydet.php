<?php
require_once '../../includes/config.php';
checkLogin();

header('Content-Type: application/json');

try {
    // Gelen verileri kontrol et
    if (empty($_POST['ad_soyad']) || empty($_POST['telefon'])) {
        throw new Exception("Ad Soyad ve Telefon alanları zorunludur");
    }

    // Telefon numarasını formatla
    $telefon = preg_replace('/[^0-9]/', '', $_POST['telefon']);
    if (strlen($telefon) != 10) {
        throw new Exception("Geçerli bir telefon numarası giriniz");
    }
    $formatli_telefon = '(' . substr($telefon, 0, 3) . ') ' . substr($telefon, 3, 3) . '-' . substr($telefon, 6);

    // Aynı telefon numarasına sahip müşteri var mı kontrol et
    $stmt = $conn->prepare("SELECT * FROM musteriler WHERE telefon = ?");
    $stmt->execute([$formatli_telefon]);
    $mevcut_musteri = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($mevcut_musteri) {
        // Mevcut müşteriyi döndür
        echo json_encode([
            'success' => true,
            'mevcut' => true,
            'musteri' => $mevcut_musteri
        ]);
        exit;
    }

    // Yeni müşteri kaydı oluştur
    $sql = "INSERT INTO musteriler (ad_soyad, telefon) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        trim($_POST['ad_soyad']),
        $formatli_telefon
    ]);
    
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