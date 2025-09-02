<?php
require_once '../../includes/config.php';
checkLogin();

if (!isset($_GET['id'])) {
    exit('ID parametresi gerekli');
}

$id = intval($_GET['id']);

// Müşteri bilgilerini getir
$stmt = $conn->prepare("SELECT m.*, 
    (SELECT COUNT(*) FROM servis_kayitlari WHERE musteri_id = m.id) as servis_sayisi,
    (SELECT SUM(tutar) FROM veresiye WHERE musteri_id = m.id AND odendi = 0) as toplam_borc,
    (SELECT COUNT(*) FROM servis_kayitlari WHERE musteri_id = m.id AND durum = 'TESLIM_EDILDI') as tamamlanan_servis_sayisi,
    (SELECT SUM(tahmini_ucret) FROM servis_kayitlari WHERE musteri_id = m.id AND durum = 'TESLIM_EDILDI') as toplam_odenen
    FROM musteriler m WHERE m.id = ?");
$stmt->execute([$id]);
$musteri = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$musteri) {
    exit('Müşteri bulunamadı');
}

// Son servis kayıtları
$stmt = $conn->prepare("SELECT * FROM servis_kayitlari WHERE musteri_id = ? ORDER BY id DESC LIMIT 10");
$stmt->execute([$id]);
$servisler = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Veresiye kayıtları
$stmt = $conn->prepare("SELECT * FROM veresiye WHERE musteri_id = ? AND odendi = 0 ORDER BY vade_tarihi ASC");
$stmt->execute([$id]);
$veresiyeler = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Son 6 ayın servis istatistikleri
$stmt = $conn->prepare("SELECT 
    DATE_FORMAT(kayit_tarihi, '%Y-%m') as ay,
    COUNT(*) as servis_sayisi,
    SUM(CASE WHEN durum = 'TESLIM_EDILDI' THEN tahmini_ucret ELSE 0 END) as toplam_odenen
    FROM servis_kayitlari 
    WHERE musteri_id = ? AND kayit_tarihi >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(kayit_tarihi, '%Y-%m')
    ORDER BY ay DESC");
$stmt->execute([$id]);
$aylik_istatistikler = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    .card {
        margin-bottom: 1rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }
    .card-header {
        padding: 0.75rem 1.25rem;
    }
    .card-body {
        padding: 1.25rem;
    }
    .table th {
        font-weight: 600;
        background-color: #f8f9fa;
    }
    .table td, .table th {
        padding: 0.75rem;
        vertical-align: middle;
    }
    .display-6 {
        font-size: 1.5rem;
        font-weight: 600;
    }
    .badge {
        font-size: 0.75rem;
        padding: 0.35em 0.65em;
    }
    .modal-xl {
        max-width: 1140px;
    }
</style>

<div class="row">
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Müşteri Bilgileri</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm">
                    <tr>
                        <th width="120">Ad Soyad:</th>
                        <td><?php echo h($musteri['ad_soyad']); ?></td>
                    </tr>
                    <tr>
                        <th>Telefon:</th>
                        <td><?php echo h($musteri['telefon']); ?></td>
                    </tr>
                    <tr>
                        <th>Email:</th>
                        <td><?php echo h($musteri['email']); ?></td>
                    </tr>
                    <tr>
                        <th>Adres:</th>
                        <td><?php echo nl2br(h($musteri['adres'])); ?></td>
                    </tr>
                    <tr>
                        <th>Kayıt Tarihi:</th>
                        <td><?php echo date('d.m.Y', strtotime($musteri['kayit_tarihi'])); ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="row">
            <div class="col-md-3">
                <div class="card bg-info text-white mb-4">
                    <div class="card-body text-center">
                        <h6 class="card-title">Toplam Servis</h6>
                        <p class="card-text display-6"><?php echo $musteri['servis_sayisi']; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white mb-4">
                    <div class="card-body text-center">
                        <h6 class="card-title">Tamamlanan</h6>
                        <p class="card-text display-6"><?php echo $musteri['tamamlanan_servis_sayisi']; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white mb-4">
                    <div class="card-body text-center">
                        <h6 class="card-title">Toplam Ödeme</h6>
                        <p class="card-text display-6"><?php echo number_format($musteri['toplam_odenen'] ?? 0, 0); ?> ₺</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card <?php echo $musteri['toplam_borc'] > 0 ? 'bg-danger' : 'bg-success'; ?> text-white mb-4">
                    <div class="card-body text-center">
                        <h6 class="card-title">Toplam Borç</h6>
                        <p class="card-text display-6"><?php echo number_format($musteri['toplam_borc'] ?? 0, 0); ?> ₺</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Servis Geçmişi</h5>
            </div>
            <div class="card-body">
                <?php if ($servisler): ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr>
                                    <th>Tarih</th>
                                    <th>TT No</th>
                                    <th>Marka/Model</th>
                                    <th>Arıza</th>
                                    <th>Tahmini Ücret</th>
                                    <th>Durum</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($servisler as $servis): ?>
                                <tr>
                                    <td><?php echo date('d.m.Y', strtotime($servis['kayit_tarihi'])); ?></td>
                                    <td><?php echo h($servis['tt_no']); ?></td>
                                    <td><?php echo h($servis['marka']) . ' / ' . h($servis['model']); ?></td>
                                    <td><?php echo h($servis['ariza']); ?></td>
                                    <td><?php echo number_format($servis['tahmini_ucret'], 2); ?> ₺</td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo match($servis['durum']) {
                                                'BEKLEMEDE' => 'warning',
                                                'ISLEMDE' => 'info',
                                                'TAMAMLANDI' => 'success',
                                                'TESLIM_EDILDI' => 'secondary',
                                                'VERESIYE_TESLIM' => 'danger',
                                                default => 'primary'
                                            };
                                        ?>">
                                            <?php echo $servis['durum']; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted">Servis kaydı bulunmamaktadır.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Veresiye Kayıtları</h5>
            </div>
            <div class="card-body">
                <?php if ($veresiyeler): ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr>
                                    <th>Vade Tarihi</th>
                                    <th>Tutar</th>
                                    <th>Açıklama</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($veresiyeler as $veresiye): ?>
                                <tr>
                                    <td><?php echo date('d.m.Y', strtotime($veresiye['vade_tarihi'])); ?></td>
                                    <td><?php echo number_format($veresiye['tutar'], 2); ?> ₺</td>
                                    <td><?php echo h($veresiye['aciklama']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted">Veresiye kaydı bulunmamaktadır.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">Aylık İstatistikler (Son 6 Ay)</h5>
            </div>
            <div class="card-body">
                <?php if ($aylik_istatistikler): ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr>
                                    <th>Ay</th>
                                    <th>Servis Sayısı</th>
                                    <th>Toplam Ödeme</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($aylik_istatistikler as $istatistik): ?>
                                <tr>
                                    <td><?php echo date('F Y', strtotime($istatistik['ay'] . '-01')); ?></td>
                                    <td><?php echo $istatistik['servis_sayisi']; ?></td>
                                    <td><?php echo number_format($istatistik['toplam_odenen'], 2); ?> ₺</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted">Son 6 aya ait istatistik bulunmamaktadır.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div> 