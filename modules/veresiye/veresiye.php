<?php
require_once '../../includes/config.php';
checkLogin();

// Filtreleme
$where = "WHERE 1=1";
if (isset($_GET['durum']) && $_GET['durum'] != '') {
    $where .= " AND v.odendi = " . ($_GET['durum'] == 'odendi' ? '1' : '0');
}

// Veresiye kayıtlarını getir
$sql = "SELECT v.*, m.ad_soyad, m.telefon 
        FROM veresiye v
        JOIN musteriler m ON v.musteri_id = m.id 
        $where 
        ORDER BY v.vade_tarihi ASC";
$stmt = $conn->query($sql);
$veresiyeler = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Toplam veresiye tutarı
$sql = "SELECT SUM(tutar) as toplam FROM veresiye WHERE odendi = 0";
$stmt = $conn->query($sql);
$toplamVeresiye = $stmt->fetch(PDO::FETCH_ASSOC)['toplam'] ?? 0;

// Vadesi geçmiş veresiye tutarı
$sql = "SELECT SUM(tutar) as toplam FROM veresiye 
        WHERE odendi = 0 AND vade_tarihi < CURDATE()";
$stmt = $conn->query($sql);
$vadesiGecmis = $stmt->fetch(PDO::FETCH_ASSOC)['toplam'] ?? 0;
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Veresiye Takibi</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#yeniVeresiyeModal">
            Yeni Veresiye
        </button>
    </div>

    <!-- Özet Kartları -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h5 class="card-title">Toplam Veresiye</h5>
                    <p class="display-6"><?php echo number_format($toplamVeresiye, 2); ?> ₺</p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <h5 class="card-title">Vadesi Geçmiş</h5>
                    <p class="display-6"><?php echo number_format($vadesiGecmis, 2); ?> ₺</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <form method="GET" class="row g-3">
                <div class="col-auto">
                    <select name="durum" class="form-select" onchange="this.form.submit()">
                        <option value="">Tüm Kayıtlar</option>
                        <option value="odenmedi" <?php echo ($_GET['durum'] ?? '') == 'odenmedi' ? 'selected' : ''; ?>>Ödenmeyenler</option>
                        <option value="odendi" <?php echo ($_GET['durum'] ?? '') == 'odendi' ? 'selected' : ''; ?>>Ödenenler</option>
                    </select>
                </div>
            </form>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Müşteri</th>
                            <th>Telefon</th>
                            <th>Tutar</th>
                            <th>Açıklama</th>
                            <th>Vade Tarihi</th>
                            <th>Durum</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($veresiyeler as $veresiye): ?>
                        <tr class="<?php echo (!$veresiye['odendi'] && strtotime($veresiye['vade_tarihi']) < time()) ? 'table-danger' : ''; ?>">
                            <td><?php echo $veresiye['ad_soyad']; ?></td>
                            <td><?php echo $veresiye['telefon']; ?></td>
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
                            <td>
                                <?php if (!$veresiye['odendi']): ?>
                                    <button class="btn btn-sm btn-success" onclick="odemeAl(<?php echo $veresiye['id']; ?>)">
                                        <i class="fas fa-check"></i> Ödeme Al
                                    </button>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-primary" onclick="veresiyeDuzenle(<?php echo $veresiye['id']; ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="veresiyeSil(<?php echo $veresiye['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Yeni Veresiye Modal -->
<div class="modal fade" id="yeniVeresiyeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Yeni Veresiye Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="yeniVeresiyeForm">
                    <div class="mb-3">
                        <label class="form-label">Müşteri *</label>
                        <select name="musteri_id" class="form-select" required>
                            <option value="">Müşteri Seçin</option>
                            <?php
                            $stmt = $conn->query("SELECT id, ad_soyad, telefon FROM musteriler ORDER BY ad_soyad");
                            while ($musteri = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                echo "<option value='{$musteri['id']}'>{$musteri['ad_soyad']} - {$musteri['telefon']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tutar *</label>
                        <input type="number" name="tutar" class="form-control" required step="0.01" min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Vade Tarihi *</label>
                        <input type="date" name="vade_tarihi" class="form-control" required 
                               value="<?php echo date('Y-m-d', strtotime('+1 month')); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Açıklama</label>
                        <textarea name="aciklama" class="form-control" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
                <button type="button" class="btn btn-primary" onclick="veresiyeKaydet()">Kaydet</button>
            </div>
        </div>
    </div>
</div>

<script>
function veresiyeKaydet() {
    const form = document.getElementById('yeniVeresiyeForm');
    const formData = new FormData(form);
    
    fetch('veresiye-kaydet.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Veresiye kaydı başarıyla oluşturuldu');
            location.reload();
        } else {
            alert('Hata: ' + data.error);
        }
    });
}

function odemeAl(id) {
    if (confirm('Bu veresiye ödemesini almak istediğinize emin misiniz?')) {
        fetch('odeme-al.php?id=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Ödeme başarıyla alındı');
                    location.reload();
                } else {
                    alert('Hata: ' + data.error);
                }
            });
    }
}

function veresiyeDuzenle(id) {
    fetch(`veresiye-duzenle.php?id=${id}`)
        .then(response => response.text())
        .then(html => {
            // Eğer modal yoksa oluştur
            let modal = document.getElementById('veresiyeDuzenleModal');
            if (!modal) {
                modal = document.createElement('div');
                modal.className = 'modal fade';
                modal.id = 'veresiyeDuzenleModal';
                modal.innerHTML = `
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Veresiye Düzenle</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <!-- Ajax ile doldurulacak -->
                            </div>
                        </div>
                    </div>
                `;
                document.body.appendChild(modal);
            }
            
            // Modal içeriğini güncelle ve göster
            document.querySelector('#veresiyeDuzenleModal .modal-body').innerHTML = html;
            new bootstrap.Modal(document.getElementById('veresiyeDuzenleModal')).show();
        });
}

function veresiyeSil(id) {
    if (confirm('Bu veresiye kaydını silmek istediğinize emin misiniz?')) {
        fetch('veresiye-sil.php?id=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Veresiye kaydı silindi');
                    location.reload();
                } else {
                    alert('Hata: ' + data.error);
                }
            });
    }
}
</script>

<?php require_once '../../includes/footer.php'; ?> 