<?php
require_once '../../includes/config.php';
checkLogin();

header('Content-Type: application/json');

// ID parametresi kontrolü
if (!isset($_GET['id'])) {
    exit(json_encode(['error' => 'Veresiye ID parametresi gerekli']));
}

$id = intval($_GET['id']);

try {
    // Veresiye ve müşteri bilgilerini getir
    $stmt = $conn->prepare("SELECT v.*, 
                           m.ad_soyad as musteri_adi, 
                           m.telefon as musteri_telefon,
                           COALESCE(v.odenen, 0) as odenen,
                           v.tutar - COALESCE(v.odenen, 0) as kalan 
                           FROM veresiye v
                           LEFT JOIN musteriler m ON v.musteri_id = m.id
                           WHERE v.id = ?");
    $stmt->execute([$id]);
    $veresiye = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$veresiye) {
        throw new Exception('Veresiye kaydı bulunamadı');
    }
    
    // Müşteri telefon kontrolü
    if (empty($veresiye['musteri_telefon'])) {
        throw new Exception('Müşteri telefon numarası bulunamadı');
    }
    
    // Telefon numarasını temizle (sadece rakamlar kalsın)
    $telefon = preg_replace('/[^0-9]/', '', $veresiye['musteri_telefon']);
    
    // Türkiye formatında telefonsa başına 90 ekle
    if (strlen($telefon) == 10 && substr($telefon, 0, 1) == '5') {
        $telefon = '90' . $telefon;
    }
    
    // Mesaj içeriği oluştur
    $kalan = number_format($veresiye['kalan'], 2);
    $vade_tarihi = date('d.m.Y', strtotime($veresiye['vade_tarihi']));
    
    $mesaj = "Sayın {$veresiye['musteri_adi']}, " . PHP_EOL . PHP_EOL;
    $mesaj .= "Firmanıza ait {$kalan} ₺ tutarındaki ödemenizin vade tarihi: {$vade_tarihi}." . PHP_EOL;
    $mesaj .= "En kısa sürede ödemenizi yapmanızı rica ederiz." . PHP_EOL . PHP_EOL;
    $mesaj .= "İyi çalışmalar dileriz.";
    
    // WhatsApp bağlantısı oluştur
    $url = "https://wa.me/{$telefon}?text=" . urlencode($mesaj);
    
    echo json_encode([
        'success' => true,
        'url' => $url
    ]);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
} 