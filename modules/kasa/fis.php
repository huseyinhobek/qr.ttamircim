<?php
// Hata raporlamasını etkinleştir
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../includes/config.php';
require_once 'kategoriler.php';
checkLogin();

if (!isset($_GET['id'])) {
    exit('ID parametresi gerekli');
}

$id = intval($_GET['id']);

// Hareket bilgilerini getir
$stmt = $conn->prepare("SELECT kh.*, p.ad_soyad as personel_adi 
                       FROM kasa_hareketleri kh
                       LEFT JOIN personel p ON kh.personel_id = p.id
                       WHERE kh.id = ?");
$stmt->execute([$id]);
$hareket = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$hareket) {
    exit('Hareket bulunamadı');
}

// Referans detaylarını al
$detay = null;
if ($hareket['referans_tip'] == 'SATIS') {
    $sql = "SELECT s.id, s.tarih, s.toplam_tutar,
            GROUP_CONCAT(
                CONCAT(u.ad, ' ', u.marka, ' ', u.model, ' (', sd.adet, ' adet - ', sd.birim_fiyat, ' ₺)') 
                SEPARATOR '<br>'
            ) as urun_detaylari
            FROM satis_kayitlari s 
            JOIN satis_detay sd ON s.id = sd.satis_id
            JOIN urunler u ON sd.urun_id = u.id
            WHERE s.id = ?
            GROUP BY s.id";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$hareket['referans_id']]);
    $detay = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Servis detaylarını al
$servis_detay = null;
if ($hareket['referans_tip'] == 'SERVIS' && !empty($hareket['referans_id'])) {
    $sql = "SELECT s.id, s.tt_no, s.marka, s.model, s.ariza, m.ad_soyad as musteri_adi, m.telefon as musteri_telefon
            FROM servis_kayitlari s
            LEFT JOIN musteriler m ON s.musteri_id = m.id
            WHERE s.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$hareket['referans_id']]);
    $servis_detay = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Veresiye detaylarını al
$veresiye_detay = null;
if ($hareket['referans_tip'] == 'VERESIYE' && !empty($hareket['referans_id'])) {
    // Veresiye kaydını getir
    $sql = "SELECT v.*, m.ad_soyad as musteri_adi, m.telefon as musteri_telefon
            FROM veresiye v
            LEFT JOIN musteriler m ON v.musteri_id = m.id
            WHERE v.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$hareket['referans_id']]);
    $veresiye_detay = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Müşterinin toplam borcunu hesapla
    if ($veresiye_detay) {
        $sql = "SELECT SUM(tutar) as toplam_borc
                FROM veresiye
                WHERE musteri_id = ? AND odendi = 0";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$veresiye_detay['musteri_id']]);
        $borc = $stmt->fetch(PDO::FETCH_ASSOC);
        $veresiye_detay['toplam_borc'] = $borc['toplam_borc'] ?? 0;
    }
}

// Kasa hareketini getir
$stmt = $conn->prepare("SELECT kh.*, p.ad_soyad as personel_adi 
                        FROM kasa_hareketleri kh
                        LEFT JOIN personel p ON kh.personel_id = p.id
                        WHERE kh.id = ?");
$stmt->execute([$id]);
$hareket = $stmt->fetch(PDO::FETCH_ASSOC);

// Referans tipine göre detaylı bilgi al
$detayli_bilgi = '';
switch($hareket['referans_tip']) {
    case 'SERVIS':
        // Servis detayları
        if ($servis_detay) {
            $detayli_bilgi = "Müşteri: " . $servis_detay['musteri_adi'] . "\n";
            $detayli_bilgi .= "Telefon: " . $servis_detay['musteri_telefon'] . "\n";
            $detayli_bilgi .= "Cihaz: " . $servis_detay['marka'] . " " . $servis_detay['model'] . "\n";
            $detayli_bilgi .= "Arıza: " . $servis_detay['ariza'] . "\n";
            $detayli_bilgi .= "TT No: " . $servis_detay['tt_no'];
        }
        break;
    case 'SATIS':
        // Satış detayları
        if ($detay) {
            $detayli_bilgi = $detay['urun_detaylari'];
        }
        break;
    case 'VERESIYE':
        // Veresiye detayları
        if ($veresiye_detay) {
            $detayli_bilgi = "Müşteri: " . $veresiye_detay['musteri_adi'] . "\n";
            $detayli_bilgi .= "Telefon: " . $veresiye_detay['musteri_telefon'] . "\n";
            $detayli_bilgi .= "Kalan Borç: " . number_format($veresiye_detay['toplam_borc'], 2) . " ₺";
        } else {
            $detayli_bilgi = "Veresiye Ödemesi";
        }
        break;
    case 'PERSONEL_MAAS':
        // Maaş ödemesi detayları
        $detayli_bilgi = "Personel: " . $hareket['personel_adi'] . "\n";
        $detayli_bilgi .= "Ödeme Dönemi: " . date('m/Y', strtotime($hareket['tarih']));
        break;
    default:
        $detayli_bilgi = '';
}

$hareket['detayli_bilgi'] = $detayli_bilgi;

// İşletme bilgileri
$isletme_adi = "TELEFON TAMİRCİM";
$isletme_adres = "Atatürk Mah. GMK Cad. 12/B Kahramankazan/ANKARA";
$isletme_telefon = "0533 529 8319";
$isletme_web = "www.ttamircim.com";
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Fiş #<?php echo $id; ?></title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            font-size: 12px;
            margin: 0;
            padding: 0;
            background: #f5f5f5;
        }
        .fis-container {
            max-width: 300px; 
            margin: 20px auto;
            background: white;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .mb-3 { margin-bottom: 15px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 5px; vertical-align: top; }
        td[colspan="2"] { padding: 10px 5px; }
        .border-top { border-top: 1px dashed #ccc; padding-top: 10px; margin-top: 10px; }
        .border-bottom { border-bottom: 1px dashed #ccc; padding-bottom: 10px; margin-bottom: 10px; }
        .isletme-bilgi { font-size: 10px; }
        .fis-baslik { font-size: 14px; font-weight: bold; }
        .fis-tarih { font-size: 12px; }
        .fis-kategori { font-size: 13px; font-weight: bold; margin: 10px 0; }
        .fis-tutar { font-size: 16px; font-weight: bold; }
        @media print {
            body {
                margin: 0;
                padding: 0;
                background: white;
            }
            .fis-container {
                margin: 0;
                padding: 5mm;
                max-width: none;
                box-shadow: none;
                width: 80mm;
            }
            .no-print { 
                display: none !important; 
            }
            @page {
                margin: 0;
                size: 80mm auto;
            }
        }
        .print-btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            margin: 5px;
        }
        .print-btn:hover {
            background: #0056b3;
        }
        .close-btn {
            background: #6c757d;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            margin: 5px;
        }
        .close-btn:hover {
            background: #545b62;
        }
    </style>
</head>
<body>
    <div class="fis-container">
        <div class="text-center mb-3">
            <h3><?php echo $isletme_adi; ?></h3>
            <p class="isletme-bilgi">
                <?php echo $isletme_adres; ?><br>
                Tel: <?php echo $isletme_telefon; ?><br>
                Web: <?php echo $isletme_web; ?>
            </p>
            <div class="border-bottom"></div>
            <div class="fis-baslik">FİŞ #<?php echo $id; ?></div>
            <div class="fis-tarih"><?php echo date('d.m.Y H:i', strtotime($hareket['tarih'])); ?></div>
            <div class="fis-kategori"><?php echo KASA_KATEGORI[$hareket['kategori']]['ad'] ?? $hareket['kategori']; ?></div>
        </div>
        
        <?php if ($hareket['referans_tip'] == 'SERVIS' && $servis_detay): ?>
        <div class="mb-3">
            <div><strong>Müşteri:</strong> <?php echo $servis_detay['musteri_adi']; ?></div>
            <div><strong>Telefon:</strong> <?php echo $servis_detay['musteri_telefon']; ?></div>
            <div><strong>Cihaz:</strong> <?php echo $servis_detay['marka'] . ' ' . $servis_detay['model']; ?></div>
            <div><strong>Arıza:</strong> <?php echo $servis_detay['ariza']; ?></div>
            <div><strong>Servis No:</strong> <strong><?php echo $servis_detay['tt_no']; ?></strong></div>
        </div>
        <?php endif; ?>
        
        <?php if ($hareket['referans_tip'] == 'SATIS' && $detay): ?>
        <div class="mb-3">
            <div><strong>Satılan Ürünler:</strong></div>
            <div><?php echo $detay['urun_detaylari']; ?></div>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($hareket['aciklama'])): ?>
        <div class="mb-3">
            <div><strong>Açıklama:</strong> <?php echo $hareket['aciklama']; ?></div>
        </div>
        <?php endif; ?>
        
        <?php if ($hareket['referans_tip'] == 'VERESIYE' && $veresiye_detay): ?>
        <div class="mb-3">
            <div><strong>Müşteri:</strong> <?php echo $veresiye_detay['musteri_adi']; ?></div>
            <div><strong>Telefon:</strong> <?php echo $veresiye_detay['musteri_telefon']; ?></div>
            <div><strong>Kalan Borç:</strong> <?php echo number_format($veresiye_detay['toplam_borc'], 2); ?> ₺</div>
        </div>
        <?php endif; ?>
        
        <div class="border-top"></div>
        
        <div class="text-center mb-3">
            <div class="fis-tutar">Ücret:  <?php echo number_format($hareket['tutar'], 2); ?> ₺</div>
        </div>
        
        <div class="text-center mb-3">
            <p>Bizi tercih ettiğiniz için teşekkür ederiz.</p>
            <small>Bu fiş bilgi amaçlıdır.</small>
        </div>
        
        <div class="text-center no-print">
            <button class="print-btn" onclick="window.print()">Yazdır</button>
            <button class="close-btn" onclick="window.close()">Kapat</button>
        </div>
    </div>
    <script>
    // Sayfa yüklendiğinde otomatik yazdır
    window.onload = function() {
        window.print();
        // Yazdırma işlemi tamamlandıktan sonra pencereyi kapat
        window.onafterprint = function() {
            window.close();
        };
    };
    </script>
</body>
</html> 