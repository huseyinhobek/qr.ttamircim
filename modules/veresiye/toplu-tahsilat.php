<?php
require_once '../../includes/config.php';
checkLogin();

// JSON verisi alın
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// Veri doğrulama
if (!isset($data['kayitlar']) || !is_array($data['kayitlar']) || !isset($data['tutar'])) {
    exit(json_encode(['error' => 'Geçersiz veri']));
}

$kayitlar = $data['kayitlar'];
$toplam_tutar = (float)$data['tutar'];

// Kayıt kontrolü
if (empty($kayitlar)) {
    exit(json_encode(['error' => 'En az bir kayıt seçmelisiniz']));
}

// Tutar kontrolü
if ($toplam_tutar <= 0) {
    exit(json_encode(['error' => 'Geçersiz tahsilat tutarı']));
}

try {
    $conn->beginTransaction();
    
    // Toplam kalan borç hesapla
    $toplamKalan = 0;
    $kayitVerileri = [];
    
    foreach ($kayitlar as $kayit) {
        $id = intval($kayit['id']);
        
        // Veresiye kaydını kontrol et
        $stmt = $conn->prepare("SELECT v.*, 
                               COALESCE(v.odenen, 0) as odenen,
                               v.tutar - COALESCE(v.odenen, 0) as kalan
                               FROM veresiye v 
                               WHERE v.id = ?");
        $stmt->execute([$id]);
        $veresiye = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$veresiye) {
            throw new Exception("ID: {$id} için veresiye kaydı bulunamadı");
        }
        
        $toplamKalan += $veresiye['kalan'];
        $kayitVerileri[] = $veresiye;
    }
    
    // Tutar kontrolü
    if ($toplam_tutar > $toplamKalan) {
        throw new Exception("Tahsilat tutarı ({$toplam_tutar} ₺) toplam borçtan ({$toplamKalan} ₺) fazla olamaz");
    }
    
    // Dağıtılacak tutarı hesapla ve kayıtları güncelle
    $kalan_tahsilat = $toplam_tutar;
    $personel_id = $_SESSION['user_id'];
    
    foreach ($kayitVerileri as $veresiye) {
        $kayit_id = $veresiye['id'];
        $kayit_kalan = $veresiye['kalan'];
        
        // Bu kayıt için tahsil edilecek tutar
        $tahsilat_tutari = min($kalan_tahsilat, $kayit_kalan);
        
        if ($tahsilat_tutari <= 0) {
            continue; // Bu kayıt için ödeme yapılmayacak
        }
        
        // Veresiye_tahsilat tablosuna kaydet
        $stmt = $conn->prepare("INSERT INTO veresiye_tahsilat 
                               (veresiye_id, tutar, aciklama, personel_id, kayit_tarihi) 
                               VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([
            $kayit_id, 
            $tahsilat_tutari, 
            'Toplu tahsilat', 
            $personel_id
        ]);
        
        // Veresiye tablosunu güncelle
        $yeni_odenen = $veresiye['odenen'] + $tahsilat_tutari;
        $yeni_kalan = $veresiye['tutar'] - $yeni_odenen;
        
        // Durum belirleme
        $durum = 'ODENMEDI';
        if ($yeni_kalan == 0) {
            $durum = 'ODENDI';
        } elseif ($yeni_kalan < $veresiye['tutar']) {
            $durum = 'KISMI_ODEME';
        }
        
        $stmt = $conn->prepare("UPDATE veresiye 
                               SET odenen = ?, 
                                   durum = ?, 
                                   guncelleme_tarihi = NOW() 
                               WHERE id = ?");
        $stmt->execute([$yeni_odenen, $durum, $kayit_id]);
        
        // Kalan tahsilat tutarını azalt
        $kalan_tahsilat -= $tahsilat_tutari;
        
        if ($kalan_tahsilat <= 0) {
            break; // Tüm tutar tahsil edildi
        }
    }
    
    // Kasa hareketine ekle
    $stmt = $conn->prepare("INSERT INTO kasa_hareketleri 
                           (tip, kategori, tutar, aciklama, personel_id) 
                           VALUES ('GELIR', 'VERESIYE_TAHSILAT', ?, ?, ?)");
    $stmt->execute([
        $toplam_tutar,
        'Toplu veresiye tahsilatı',
        $personel_id
    ]);
    
    $conn->commit();
    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['error' => $e->getMessage()]);
} 