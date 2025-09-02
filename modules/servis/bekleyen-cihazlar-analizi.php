<?php
// Hata mesajlarını geçici olarak aç
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../includes/config.php';
require_once '../../includes/currency.php';
checkLogin();

// Dolar kurunu al
$dolar_kuru = getTCMBDolarKuru();
if (!$dolar_kuru) {
    $dolar_kuru = 1; // Varsayılan değer
}

// Dolar kurunu sayıya çevir
$dolar_kuru = floatval($dolar_kuru);

// Bekleyen cihazları getir (TESLIM_EDILDI olmayanlar)
$sql = "SELECT sk.*, 
        COALESCE(m.ad_soyad, 'Müşteri bilgisi yok') as musteri_adi,
        COALESCE(m.telefon, '-') as telefon,
        COALESCE(p.ad_soyad, 'Atanmadı') as personel_adi
        FROM servis_kayitlari sk
        LEFT JOIN musteriler m ON sk.musteri_id = m.id
        LEFT JOIN personel p ON sk.personel_id = p.id
        WHERE sk.durum != 'TESLIM_EDILDI'
        ORDER BY sk.id DESC";

try {
    $stmt = $conn->query($sql);
    $kayitlar = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Maliyetleri dolar olarak hesapla
    foreach ($kayitlar as &$kayit) {
        if (isset($kayit['maliyet']) && $kayit['maliyet'] > 0) {
            $kayit['maliyet_dolar'] = round($kayit['maliyet'] / $dolar_kuru, 2);
        } else {
            $kayit['maliyet_dolar'] = 0;
        }
    }
    
    // Dolar kurunu da ekle
    $sonuc = [
        'kayitlar' => $kayitlar,
        'dolar_kuru' => $dolar_kuru
    ];
    
    // JSON olarak döndür
    header('Content-Type: application/json');
    echo json_encode($sonuc);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
}
?> 