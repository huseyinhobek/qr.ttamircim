<?php
require_once '../../includes/config.php';
checkLogin();

header('Content-Type: application/json');

try {
    // Gelen verileri kontrol et
    $musteri_id = $_POST['musteri_id'] ?? '';
    $tt_no = $_POST['tt_no'] ?? '';
    $marka = $_POST['marka'] ?? '';
    $model = $_POST['model'] ?? '';
    $ariza = $_POST['ariza'] ?? '';
    
    if (empty($musteri_id) || empty($tt_no) || empty($marka) || empty($model) || empty($ariza)) {
        throw new Exception('Gerekli alanları doldurun');
    }

    // Servis kaydını oluştur
    $sql = "INSERT INTO servis_kayitlari (
        tt_no, musteri_id, marka, model, ariza, 
        tahmini_ucret, on_odeme, notlar, durum, personel_id,
        kayit_tarihi, guncelleme_tarihi
    ) VALUES (
        ?, ?, ?, ?, ?, 
        ?, ?, ?, 'BEKLEMEDE', ?,
        NOW(), NOW()
    )";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $tt_no,
        $musteri_id,
        $marka,
        $model,
        $ariza,
        floatval($_POST['tahmini_ucret'] ?? 0),
        floatval($_POST['on_odeme'] ?? 0),
        $_POST['notlar'] ?? '',
        $_SESSION['user_id']
    ]);

    $servis_id = $conn->lastInsertId();

    // Eğer ön ödeme varsa kasa hareketi oluştur
    if (!empty($_POST['on_odeme']) && floatval($_POST['on_odeme']) > 0) {
        // Müşteri bilgilerini al
        $stmt = $conn->prepare("SELECT ad_soyad FROM musteriler WHERE id = ?");
        $stmt->execute([$musteri_id]);
        $musteri = $stmt->fetch(PDO::FETCH_ASSOC);

        $sql = "INSERT INTO kasa_hareketleri (
            tip, kategori, tutar, aciklama, 
            referans_id, referans_tip, personel_id
        ) VALUES (
            'GELIR', 'SERVIS', ?, ?, ?, 'SERVIS', ?
        )";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            floatval($_POST['on_odeme']),
            sprintf('Servis ön ödemesi (TT No: %s) - %s - %s %s - %s',
                $tt_no,
                $musteri['ad_soyad'],
                $marka,
                $model,
                $ariza
            ),
            $servis_id,
            $_SESSION['user_id']
        ]);
    }

    // Sipariş varsa kaydet
    if (isset($_POST['siparisEkle']) && $_POST['siparisEkle'] == 'on' && !empty($_POST['siparisUrun'])) {
        $sql = "INSERT INTO siparisler (
            servis_id, marka, model, siparis_urun
        ) VALUES (?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $servis_id,
            $marka,
            $model,
            $_POST['siparisUrun']
        ]);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Servis kaydı başarıyla oluşturuldu',
        'id' => $servis_id
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} 