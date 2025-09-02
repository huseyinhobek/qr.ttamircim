<?php
require_once '../../includes/config.php';
checkLogin();

if (!isset($_GET['id'])) {
    exit('ID parametresi gerekli');
}

$id = intval($_GET['id']);

// Müşteri bilgilerini getir
$stmt = $conn->prepare("SELECT * FROM musteriler WHERE id = ?");
$stmt->execute([$id]);
$musteri = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$musteri) {
    exit('Müşteri bulunamadı');
}

// Servis geçmişini getir
$stmt = $conn->prepare("SELECT * FROM servis_kayitlari WHERE musteri_id = ? ORDER BY kayit_tarihi DESC");
$stmt->execute([$id]);
$servisler = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Veresiye geçmişini getir
$stmt = $conn->prepare("SELECT * FROM veresiye WHERE musteri_id = ? ORDER BY kayit_tarihi DESC");
$stmt->execute([$id]);
$veresiyeler = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="row">
    <div class="col-md-12 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Müşteri Bilgileri</h5>
            </div>
            <div class="card-body">
                <p><strong>Ad Soyad:</strong> <?php echo $musteri['ad_soyad']; ?></p>
                <p><strong>Telefon:</strong> <?php echo $musteri['telefon']; ?></p>
                <?php if ($musteri['email']): ?>
                    <p><strong>E-posta:</strong> <?php echo $musteri['email']; ?></p>
                <?php endif; ?>
                <?php if ($musteri['adres']): ?>
                    <p><strong>Adres:</strong> <?php echo $musteri['adres']; ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-12 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Servis Geçmişi</h5>
            </div>
            <div class="card-body">
                <?php if ($servisler): ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>TT No</th>
                                    <th>Cihaz</th>
                                    <th>Arıza</th>
                                    <th>Durum</th>
                                    <th>Tarih</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($servisler as $servis): ?>
                                <tr>
                                    <td><?php echo $servis['tt_no']; ?></td>
                                    <td><?php echo $servis['marka'] . ' ' . $servis['model']; ?></td>
                                    <td><?php echo $servis['ariza']; ?></td>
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
                                    <td><?php echo date('d.m.Y H:i', strtotime($servis['kayit_tarihi'])); ?></td>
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
    
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Veresiye Geçmişi</h5>
            </div>
            <div class="card-body">
                <?php if ($veresiyeler): ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Tutar</th>
                                    <th>Açıklama</th>
                                    <th>Vade Tarihi</th>
                                    <th>Durum</th>
                                    <th>Tarih</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($veresiyeler as $veresiye): ?>
                                <tr>
                                    <td><?php echo number_format($veresiye['tutar'], 2); ?> ₺</td>
                                    <td><?php echo $veresiye['aciklama']; ?></td>
                                    <td><?php echo date('d.m.Y', strtotime($veresiye['vade_tarihi'])); ?></td>
                                    <td>
                                        <?php if ($veresiye['odendi']): ?>
                                            <span class="badge bg-success">Ödendi</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Ödenmedi</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d.m.Y H:i', strtotime($veresiye['kayit_tarihi'])); ?></td>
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