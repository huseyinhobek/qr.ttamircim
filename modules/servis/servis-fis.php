<?php
require_once '../../includes/config.php';
checkLogin();

if (!isset($_GET['id'])) {
    exit('ID parametresi gerekli');
}

$id = intval($_GET['id']);

// Servis kaydını getir
$stmt = $conn->prepare("SELECT s.*, m.ad_soyad, m.telefon 
                       FROM servis_kayitlari s 
                       JOIN musteriler m ON s.musteri_id = m.id 
                       WHERE s.id = ?");
$stmt->execute([$id]);
$servis = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$servis) {
    exit('Kayıt bulunamadı');
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Servis Fişi - <?php echo $servis['tt_no']; ?></title>
    <style>
        @media print {
            @page {
                margin: 0;
                size: 80mm 297mm;
            }
        }
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 10px;
            width: 80mm;
            font-size: 12px;
        }
        .header {
            text-align: center;
            margin-bottom: 10px;
        }
        .logo {
            width: 200px;
            height: auto;
            margin: 0 auto 10px;
            display: block;
        }
        .header h1 {
            font-size: 16px;
            margin: 0;
        }
        .info {
            margin-bottom: 10px;
        }
        .info p {
            margin: 5px 0;
        }
        .info .highlight {
            font-size: 14px;
            font-weight: bold;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 10px;
        }
        .contact-info {
            text-align: center;
            margin-top: 10px;
            font-size: 10px;
            border-top: 1px dashed #000;
            padding-top: 10px;
        }
        .contact-info p {
            margin: 2px 0;
        }
        hr {
            border: 1px dashed #000;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="header">
        <img src="../../assets/images/logo-black.png" alt="Logo" class="logo">
        <h1>TEKNİK SERVİS FİŞİ</h1>
        <p>Tarih: <?php echo date('d.m.Y H:i', strtotime($servis['kayit_tarihi'])); ?></p>
    </div>
    
    <hr>
    
    <div class="info">
        <p class="highlight"><strong>Takip No:</strong> <?php echo $servis['tt_no']; ?></p>
        <p><strong>Müşteri:</strong> <?php echo $servis['ad_soyad']; ?></p>
        <p><strong>Telefon:</strong> <?php echo $servis['telefon']; ?></p>
        <p><strong>Cihaz:</strong> <?php echo $servis['marka'] . ' ' . $servis['model']; ?></p>
        <p><strong>Arıza:</strong> <?php echo $servis['ariza']; ?></p>
        <?php if ($servis['tahmini_ucret']): ?>
        <p class="highlight"><strong>Ücret:</strong> <?php echo number_format($servis['tahmini_ucret'], 2); ?> ₺</p>
        <?php endif; ?>
        <?php if ($servis['notlar']): ?>
        <p><strong>Notlar:</strong> <?php echo $servis['notlar']; ?></p>
        <?php endif; ?>
    </div>
    
    <hr>
    
    <div class="footer">
        <p>Cihazınız 30 gün içinde teslim alınmadığı takdirde mesuliyet kabul edilmez.</p>
        <p>Bizi seçtiğiniz için teşekkür ederiz.</p>
    </div>

    <div class="contact-info">
        <p>Atatürk Mah. GMK Cad. 12/B Kazan</p>
        <p>0533 529 8319</p>
    </div>

    <script>
    window.onload = function() {
        window.print();
    }
    </script>
</body>
</html> 