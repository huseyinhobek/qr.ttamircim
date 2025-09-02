<?php
require_once '../../includes/config.php';
checkLogin();

// Oturum yoksa ana sayfaya yönlendir
if (!isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit;
}

require_once 'modules/urun/satis-fis.php';


if (!isset($_GET['id'])) {
    exit('ID parametresi gerekli');
}


$id = intval($_GET['id']);

// Satış bilgilerini getir
$stmt = $conn->prepare("SELECT s.*, p.ad_soyad as personel_adi 
                       FROM satis_kayitlari s
                       LEFT JOIN personel p ON s.personel_id = p.id
                       WHERE s.id = ?");
$stmt->execute([$id]);
$satis = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$satis) {
    exit('Satış bulunamadı');
}

// Satış detaylarını getir
$stmt = $conn->prepare("SELECT sd.*, u.ad as urun_adi, u.stok_no 
                       FROM satis_detay sd
                       LEFT JOIN urunler u ON sd.urun_id = u.id
                       WHERE sd.satis_id = ?");
$stmt->execute([$id]);
$urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Satış Fişi #<?php echo $id; ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .mb-3 { margin-bottom: 15px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 5px; }
        .border-bottom { border-bottom: 1px solid #ddd; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div style="max-width: 300px; margin: 20px auto;">
        <div class="text-center mb-3">
            <h3>SATIŞ FİŞİ #<?php echo $id; ?></h3>
            <p><?php echo date('d.m.Y H:i', strtotime($satis['tarih'])); ?></p>
        </div>
        
        <!-- Ürün Listesi -->
        <table class="mb-3">
            <thead>
                <tr class="border-bottom">
                    <th>Ürün</th>
                    <th class="text-right">Adet</th>
                    <th class="text-right">Fiyat</th>
                    <th class="text-right">Tutar</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($urunler as $urun): ?>
                <tr>
                    <td>
                        <?php echo $urun['urun_adi']; ?><br>
                        <small><?php echo $urun['stok_no']; ?></small>
                    </td>
                    <td class="text-right"><?php echo $urun['adet']; ?></td>
                    <td class="text-right"><?php echo number_format($urun['birim_fiyat'], 2); ?> ₺</td>
                    <td class="text-right"><?php echo number_format($urun['adet'] * $urun['birim_fiyat'], 2); ?> ₺</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="border-bottom">
                    <th colspan="3" class="text-right">Toplam:</th>
                    <th class="text-right"><?php echo number_format($satis['toplam_tutar'], 2); ?> ₺</th>
                </tr>
            </tfoot>
        </table>
        
        <div class="text-center mb-3">
            <p>İşlemi Yapan: <?php echo $satis['personel_adi']; ?></p>
            <small>Bu fiş bilgi amaçlıdır.</small>
        </div>
        
        <div class="text-center no-print">
            <button onclick="window.print()">Yazdır</button>
            <button onclick="window.close()">Kapat</button>
        </div>
    </div>
</body>
</html> 