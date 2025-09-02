<?php
require_once '../../includes/config.php';
checkLogin();

// Arama filtresi
$where = "WHERE 1=1";
if (isset($_GET['arama']) && !empty($_GET['arama'])) {
    $arama = $_GET['arama'];
    $where .= " AND (ad_soyad LIKE '%$arama%' OR telefon LIKE '%$arama%')";
}

// Müşterileri getir
$sql = "SELECT * FROM musteriler $where ORDER BY id DESC";
$stmt = $conn->query($sql);
$musteriler = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once '../../includes/header.php'; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Müşteri Listesi</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#yeniMusteriModal">
            Yeni Müşteri
        </button>
    </div>

    <!-- Arama Formu -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-8">
                    <input type="text" name="arama" class="form-control" 
                           placeholder="Müşteri adı veya telefon ile ara..." 
                           value="<?php echo $_GET['arama'] ?? ''; ?>">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary">Ara</button>
                    <?php if (isset($_GET['arama'])): ?>
                        <a href="musteriler.php" class="btn btn-secondary">Temizle</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Müşteri Listesi -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Ad Soyad</th>
                            <th>Telefon</th>
                            <th>Email</th>
                            <th>Kayıt Tarihi</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($musteriler as $musteri): ?>
                        <tr>
                            <td><?php echo $musteri['id']; ?></td>
                            <td><?php echo h($musteri['ad_soyad']); ?></td>
                            <td><?php echo h($musteri['telefon']); ?></td>
                            <td><?php echo h($musteri['email']); ?></td>
                            <td><?php echo date('d.m.Y', strtotime($musteri['kayit_tarihi'])); ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-info" 
                                        onclick="musteriDetay(<?php echo $musteri['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-warning" 
                                        onclick="musteriDuzenle(<?php echo $musteri['id']; ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-danger" 
                                        onclick="musteriSil(<?php echo $musteri['id']; ?>)">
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

<!-- Yeni Müşteri Modal -->
<div class="modal fade" id="yeniMusteriModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Yeni Müşteri</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="yeniMusteriForm">
                    <div class="mb-3">
                        <label class="form-label">Ad Soyad *</label>
                        <input type="text" name="ad_soyad" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Telefon *</label>
                        <input type="tel" name="telefon" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Adres</label>
                        <textarea name="adres" class="form-control" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
                <button type="button" class="btn btn-primary" onclick="musteriKaydet()">Kaydet</button>
            </div>
        </div>
    </div>
</div>

<script>
function musteriKaydet() {
    const form = document.getElementById('yeniMusteriForm');
    const formData = new FormData(form);
    
    fetch('musteri-kaydet.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Müşteri başarıyla kaydedildi');
            location.reload();
        } else {
            alert('Hata: ' + data.error);
        }
    });
}

function musteriDetay(id) {
    fetch(`musteri-detay.php?id=${id}`)
        .then(response => response.text())
        .then(html => {
            // Modal oluştur
            let modal = document.createElement('div');
            modal.className = 'modal fade';
            modal.id = 'musteriDetayModal';
            modal.innerHTML = `
                <div class="modal-dialog modal-xl">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Müşteri Detayı</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            ${html}
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
            new bootstrap.Modal(modal).show();
            
            // Modal kapandığında DOM'dan kaldır
            modal.addEventListener('hidden.bs.modal', function () {
                document.body.removeChild(modal);
            });
        });
}

function musteriDuzenle(id) {
    fetch(`musteri-duzenle.php?id=${id}`)
        .then(response => response.text())
        .then(html => {
            // Modal oluştur
            let modal = document.createElement('div');
            modal.className = 'modal fade';
            modal.id = 'musteriDuzenleModal';
            modal.innerHTML = `
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Müşteri Düzenle</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            ${html}
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
            new bootstrap.Modal(modal).show();
            
            // Modal kapandığında DOM'dan kaldır
            modal.addEventListener('hidden.bs.modal', function () {
                document.body.removeChild(modal);
            });
        });
}

function musteriSil(id) {
    if (confirm('Bu müşteriyi silmek istediğinize emin misiniz?')) {
        fetch('musteri-sil.php?id=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Müşteri başarıyla silindi');
                    location.reload();
                } else {
                    alert('Hata: ' + data.error);
                }
            });
    }
}
</script>

<?php require_once '../../includes/footer.php'; ?> 