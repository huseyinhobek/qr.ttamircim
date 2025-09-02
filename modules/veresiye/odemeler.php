<?php
require_once '../../includes/config.php';
checkLogin();

if (!isset($_GET['id'])) {
    exit('Veresiye ID gerekli');
}

$id = intval($_GET['id']);

// Veresiye bilgisini getir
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
    exit('Veresiye kaydı bulunamadı');
}

// Ödeme geçmişini getir
$stmt = $conn->prepare("SELECT vt.*, 
                       p.ad_soyad as personel_adi
                       FROM veresiye_tahsilat vt
                       LEFT JOIN personel p ON vt.personel_id = p.id
                       WHERE vt.veresiye_id = ?
                       ORDER BY vt.kayit_tarihi DESC");
$stmt->execute([$id]);
$odemeler = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once '../../includes/header.php'; ?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-12">
            <a href="veresiye-listesi.php" class="btn btn-sm btn-secondary mb-3">
                <i class="fas fa-arrow-left"></i> Geri Dön
            </a>
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Veresiye Bilgileri</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Müşteri:</strong> <?php echo h($veresiye['musteri_adi']); ?></p>
                            <p><strong>Telefon:</strong> <?php echo h($veresiye['musteri_telefon']); ?></p>
                            <p><strong>Açıklama:</strong> <?php echo h($veresiye['aciklama']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Toplam Tutar:</strong> <?php echo number_format($veresiye['tutar'], 2); ?> ₺</p>
                            <p><strong>Ödenen:</strong> <?php echo number_format($veresiye['odenen'], 2); ?> ₺</p>
                            <p class="fw-bold <?php echo $veresiye['kalan'] > 0 ? 'text-danger' : 'text-success'; ?>">
                                <strong>Kalan:</strong> <?php echo number_format($veresiye['kalan'], 2); ?> ₺
                            </p>
                            <p>
                                <strong>Durum:</strong> 
                                <span class="badge bg-<?php 
                                    echo $veresiye['durum'] == 'ODENMEDI' ? 'danger' : 
                                        ($veresiye['durum'] == 'KISMI_ODEME' ? 'warning' : 'success'); 
                                ?>">
                                    <?php echo $veresiye['durum']; ?>
                                </span>
                            </p>
                            <p><strong>Vade Tarihi:</strong> <?php echo date('d.m.Y', strtotime($veresiye['vade_tarihi'])); ?></p>
                        </div>
                    </div>
                    
                    <?php if ($veresiye['kalan'] > 0): ?>
                    <div class="text-end mt-3">
                        <button type="button" class="btn btn-success" 
                                onclick="tahsilatYap(<?php echo $veresiye['id']; ?>, <?php echo $veresiye['kalan']; ?>)">
                            <i class="fas fa-money-bill-wave"></i> Tahsilat Yap
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Ödeme Geçmişi</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($odemeler)): ?>
                    <div class="alert alert-info">
                        Henüz ödeme kaydı bulunmamaktadır.
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Tarih</th>
                                    <th>Tutar</th>
                                    <th>Açıklama</th>
                                    <th>İşlemi Yapan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($odemeler as $odeme): ?>
                                <tr>
                                    <td><?php echo date('d.m.Y H:i', strtotime($odeme['kayit_tarihi'])); ?></td>
                                    <td><?php echo number_format($odeme['tutar'], 2); ?> ₺</td>
                                    <td><?php echo h($odeme['aciklama']); ?></td>
                                    <td><?php echo h($odeme['personel_adi']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tahsilat Modal -->
<div class="modal fade" id="tahsilatModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tahsilat Yap</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="tahsilatForm">
                    <input type="hidden" name="veresiye_id" id="veresiye_id">
                    <div class="mb-3">
                        <label class="form-label">Tahsilat Tutarı</label>
                        <input type="number" name="tutar" class="form-control" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Açıklama</label>
                        <textarea name="aciklama" class="form-control" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-primary" onclick="tahsilatKaydet()">Kaydet</button>
            </div>
        </div>
    </div>
</div>

<script>
// Tahsilat yap
function tahsilatYap(id, kalan) {
    document.getElementById('veresiye_id').value = id;
    document.querySelector('input[name="tutar"]').value = kalan;
    document.querySelector('input[name="tutar"]').max = kalan;
    
    const modal = new bootstrap.Modal(document.getElementById('tahsilatModal'));
    modal.show();
}

// Tahsilat kaydet
async function tahsilatKaydet() {
    const form = document.getElementById('tahsilatForm');
    const formData = new FormData(form);
    
    try {
        const response = await fetch('tahsilat-kaydet.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Tahsilat başarıyla kaydedildi');
            window.location.reload();
        } else {
            alert('Hata: ' + data.error);
        }
    } catch (error) {
        alert('Bir hata oluştu: ' + error.message);
    }
}
</script>

<?php require_once '../../includes/footer.php'; ?> 