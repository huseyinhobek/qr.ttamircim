<?php
require_once '../../includes/config.php';
checkLogin();

$id = intval($_GET['id'] ?? 0);

// Kasa hareketini al - basit sorgu
$sql = "SELECT * FROM kasa_hareketleri WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$id]);
$hareket = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$hareket) {
    die("Kayıt bulunamadı.");
}

// Eğer referans tipi varsa ilgili detayları al
$detay = null;
if ($hareket['referans_tip'] == 'SATIS') {
    $sql = "SELECT s.id, s.tarih, s.toplam_tutar, s.personel_id,
            GROUP_CONCAT(
                CONCAT(u.ad, ' ', u.marka, ' ', u.model, ' (', sd.adet, ' adet - Birim: ', sd.birim_fiyat, ' ₺)') 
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
} elseif ($hareket['referans_tip'] == 'SERVIS') {
    $sql = "SELECT s.*, m.ad_soyad, m.telefon 
            FROM servis_kayitlari s 
            JOIN musteriler m ON s.musteri_id = m.id 
            WHERE s.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$hareket['referans_id']]);
    $detay = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Eğer yazdırma isteği varsa
if (isset($_GET['print'])) {
    require_once '../../includes/fis-header.php';
    ?>
    <div class="fis-content">
        <h4 class="text-center mb-3">Kasa Hareketi Fişi</h4>
        <div class="fis-bilgi">
            <p><strong>Tarih:</strong> <?php echo date('d.m.Y H:i', strtotime($hareket['tarih'])); ?></p>
            <p><strong>İşlem No:</strong> #<?php echo str_pad($hareket['id'], 6, '0', STR_PAD_LEFT); ?></p>
        </div>
        <hr>
        <div class="fis-detay">
            <p><strong>İşlem:</strong> <?php echo $hareket['tip'] == 'GELIR' ? 'GELİR (+)' : 'GİDER (-)'; ?></p>
            <p><strong>Kategori:</strong> <?php echo h($hareket['kategori']); ?></p>
            
            <?php if ($hareket['referans_tip'] == 'SERVIS' && $detay): ?>
                <p><strong>Servis No:</strong> #<?php echo str_pad($detay['id'], 6, '0', STR_PAD_LEFT); ?></p>
                <p><strong>Müşteri:</strong> <?php echo h($detay['ad_soyad']); ?></p>
                <p><strong>Telefon:</strong> <?php echo h($detay['telefon']); ?></p>
                <p><strong>Cihaz:</strong> <?php echo h($detay['marka'] . ' ' . $detay['model']); ?></p>
                <p><strong>Arıza/İşlem:</strong> <?php echo h($detay['ariza']); ?></p>
            <?php endif; ?>
            
            <?php if ($hareket['referans_tip'] == 'SATIS' && $detay): ?>
                <p><strong>Satış No:</strong> #<?php echo str_pad($detay['id'], 6, '0', STR_PAD_LEFT); ?></p>
                <p><strong>Satılan Ürünler:</strong></p>
                <div style="margin-left: 10px;">
                    <?php echo $detay['urun_detaylari']; ?>
                </div>
            <?php endif; ?>
            
            <p><strong>Açıklama:</strong> <?php echo h($hareket['aciklama']); ?></p>
            <?php 
            // Personel bilgisini al
            $stmt = $conn->prepare("SELECT ad_soyad FROM personel WHERE id = ?");
            $stmt->execute([$hareket['personel_id']]);
            $personel = $stmt->fetch(PDO::FETCH_ASSOC);
            ?>
            <p><strong>İşlemi Yapan:</strong> <?php echo h($personel['ad_soyad'] ?? 'Bilinmiyor'); ?></p>
        </div>
        <hr>
        <div class="fis-tutar">
            <h5>TUTAR: <?php echo $hareket['tip'] == 'GELIR' ? '+' : '-'; ?><?php echo number_format($hareket['tutar'], 2); ?> ₺</h5>
        </div>
    </div>
    <?php
    echo '</body></html>';
    exit;
}
?>

<div class="card">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-6">
                <h6 class="text-muted mb-1">İşlem Tipi</h6>
                <p class="mb-0">
                    <span class="badge bg-<?php echo $hareket['tip'] == 'GELIR' ? 'success' : 'danger'; ?>">
                        <?php echo $hareket['tip'] == 'GELIR' ? 'GELİR (+)' : 'GİDER (-)'; ?>
                    </span>
                </p>
            </div>
            <div class="col-md-6">
                <h6 class="text-muted mb-1">Tutar</h6>
                <p class="mb-0 text-<?php echo $hareket['tip'] == 'GELIR' ? 'success' : 'danger'; ?> fw-bold">
                    <?php echo number_format($hareket['tutar'], 2); ?> ₺
                </p>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-6">
                <h6 class="text-muted mb-1">Tarih</h6>
                <p class="mb-0"><?php echo date('d.m.Y H:i', strtotime($hareket['tarih'])); ?></p>
            </div>
            <div class="col-md-6">
                <h6 class="text-muted mb-1">İşlem</h6>
                <p class="mb-0"><?php echo $hareket['referans_tip'] ?: 'Manuel İşlem'; ?></p>
            </div>
        </div>

        <?php if ($detay && $hareket['referans_tip'] == 'SATIS'): ?>
        <div class="alert alert-info">
            <h6 class="alert-heading">Satış Detayları</h6>
            <p class="mb-1"><strong>Satış No:</strong> #<?php echo str_pad($detay['id'], 6, '0', STR_PAD_LEFT); ?></p>
            <p class="mb-1"><strong>Satış Tarihi:</strong> <?php echo date('d.m.Y H:i', strtotime($detay['tarih'])); ?></p>
            <p class="mb-1"><strong>Satılan Ürünler:</strong></p>
            <div class="ms-3"><?php echo $detay['urun_detaylari']; ?></div>
            <p class="mb-1 mt-2"><strong>Toplam Tutar:</strong> <?php echo number_format($detay['toplam_tutar'], 2); ?> ₺</p>
        </div>
        <?php endif; ?>

        <?php if ($detay && $hareket['referans_tip'] == 'SERVIS'): ?>
        <div class="alert alert-info">
            <h6 class="alert-heading">Servis Detayları</h6>
            <p class="mb-1"><strong>Müşteri:</strong> <?php echo h($detay['ad_soyad']); ?></p>
            <p class="mb-1"><strong>Telefon:</strong> <?php echo h($detay['telefon']); ?></p>
            <p class="mb-0"><strong>Arıza:</strong> <?php echo h($detay['ariza']); ?></p>
        </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-12">
                <h6 class="text-muted mb-1">Açıklama</h6>
                <p class="mb-0"><?php echo nl2br(h($hareket['aciklama'])); ?></p>
            </div>
        </div>
    </div>
</div>

<?php if (!isset($_GET['print'])): ?>
<div class="text-end mt-3">
    <button type="button" class="btn btn-success" onclick="window.parent.yazdir(<?php echo $id; ?>)">
        <i class="fas fa-print"></i> Yazdır
    </button>
</div>
<?php endif; ?>

<script>
function yazdir() {
    // Yeni pencere aç
    var yazdir = window.open('?id=<?php echo $id; ?>&print=1', '_blank', 'width=400,height=600');
    
    // Pencere açıldıktan sonra
    yazdir.onload = function() {
        // Otomatik yazdır
        yazdir.print();
        // Yazdırma tamamlandığında pencereyi kapat
        yazdir.onafterprint = function() {
            yazdir.close();
        };
    };
}
</script> 