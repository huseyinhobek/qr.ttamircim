<?php
require_once '../../includes/config.php';
checkLogin();

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    exit(json_encode(['error' => 'Geçersiz istek']));
}

try {
    // Başlangıç parametreleri
    $veresiye_id = $_POST['veresiye_id'];
    $tutar = (float)$_POST['tutar'];
    $aciklama = $_POST['aciklama'] ?? 'Tahsilat';
    $personel_id = $_SESSION['user_id'];
    
    // Veresiye kaydını kontrol et
    $stmt = $conn->prepare("SELECT v.*, 
                           COALESCE(v.odenen, 0) as odenen,
                           v.tutar - COALESCE(v.odenen, 0) as kalan
                           FROM veresiye v 
                           WHERE v.id = ?");
    $stmt->execute([$veresiye_id]);
    $veresiye = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$veresiye) {
        exit(json_encode(['error' => 'Veresiye kaydı bulunamadı']));
    }
    
    // Kalan borçtan fazla tahsilat kontrolü
    $kalan = $veresiye['kalan'];
    if ($tutar > $kalan) {
        exit(json_encode(['error' => "Tahsilat tutarı kalan borçtan fazla olamaz. Kalan: {$kalan}"]));
    }
    
    // İşlemi başlat
    $conn->beginTransaction();
    
    // Tahsilat tablosuna kaydet
    $stmt = $conn->prepare("INSERT INTO veresiye_tahsilat (veresiye_id, tutar, aciklama, personel_id, kayit_tarihi) 
                           VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([$veresiye_id, $tutar, $aciklama, $personel_id]);
    
    // Veresiye tablosunu güncelle
    $yeniOdenen = $veresiye['odenen'] + $tutar;
    $yeniKalan = $veresiye['tutar'] - $yeniOdenen;
    
    // Durum belirleme
    $durum = 'ODENMEDI';
    if ($yeniKalan == 0) {
        $durum = 'ODENDI';
    } elseif ($yeniKalan < $veresiye['tutar']) {
        $durum = 'KISMI_ODEME';
    }
    
    $stmt = $conn->prepare("UPDATE veresiye 
                           SET odenen = ?, 
                               durum = ?,
                               guncelleme_tarihi = NOW() 
                           WHERE id = ?");
    $stmt->execute([$yeniOdenen, $durum, $veresiye_id]);
    
    // Kasa hareketine ekle
    $stmt = $conn->prepare("INSERT INTO kasa_hareketleri (tip, kategori, tutar, aciklama, personel_id) 
                           VALUES ('GELIR', 'VERESIYE_TAHSILAT', ?, ?, ?)");
    $stmt->execute([
        $tutar,
        'Veresiye tahsilatı - ' . $aciklama,
        $personel_id
    ]);
    
    // İşlemi tamamla
    $conn->commit();
    
    echo json_encode(['success' => true]);
    
} catch(PDOException $e) {
    // Hata durumunda geri al
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['error' => $e->getMessage()]);
} 