<?php
require_once '../../includes/config.php';
checkLogin();

// Sadece yöneticiler erişebilir
if ($_SESSION['user_type'] != 'admin_personel') {
    header('Location: /index.php');
    exit();
}

// Arama filtresi
$where = "WHERE firma_id = {$_SESSION['firma_id']}";
if (isset($_GET['arama']) && !empty($_GET['arama'])) {
    $arama = $_GET['arama'];
    $where .= " AND (ad_soyad LIKE '%$arama%' OR kullanici_adi LIKE '%$arama%')";
}

// Personel listesini getir
$sql = "SELECT * FROM firma_personelleri $where ORDER BY id DESC";
$stmt = $conn->query($sql);
$personeller = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once '../../includes/header.php'; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Personel Listesi</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#yeniPersonelModal">
            Yeni Personel
        </button>
    </div>

    <!-- Arama Formu -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-8">
                    <input type="text" name="arama" class="form-control" 
                           placeholder="Ad soyad veya kullanıcı adı ile ara..." 
                           value="<?php echo $_GET['arama'] ?? ''; ?>">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary">Ara</button>
                    <?php if (isset($_GET['arama'])): ?>
                        <a href="personel-listesi.php" class="btn btn-secondary">Temizle</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Personel Listesi -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Ad Soyad</th>
                            <th>Kullanıcı Adı</th>
                            <th>Telefon</th>
                            <th>Email</th>
                            <th>Yetki</th>
                            <th>Kayıt Tarihi</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($personeller as $personel): ?>
                        <tr>
                            <td><?php echo $personel['id']; ?></td>
                            <td><?php echo h($personel['ad_soyad']); ?></td>
                            <td><?php echo h($personel['kullanici_adi']); ?></td>
                            <td><?php echo h($personel['telefon']); ?></td>
                            <td><?php echo h($personel['email']); ?></td>
                            <td>
                                <span class="badge bg-<?php echo $personel['yetki'] == 'admin_personel' ? 'danger' : 'info'; ?>">
                                    <?php echo $personel['yetki']; ?>
                                </span>
                            </td>
                            <td><?php echo date('d.m.Y', strtotime($personel['kayit_tarihi'])); ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-warning" 
                                        onclick="personelDuzenle(<?php echo $personel['id']; ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if ($personel['id'] != $_SESSION['user_id']): // Kendini silemesin ?>
                                <button type="button" class="btn btn-sm btn-danger" 
                                        onclick="personelSil(<?php echo $personel['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Yeni Personel Modal -->
<div class="modal fade" id="yeniPersonelModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Yeni Personel Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="yeniPersonelForm">
                    <div class="mb-3">
                        <label for="ad_soyad" class="form-label">Ad Soyad *</label>
                        <input type="text" id="ad_soyad" name="ad_soyad" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="kullanici_adi" class="form-label">Kullanıcı Adı *</label>
                        <input type="text" id="kullanici_adi" name="kullanici_adi" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="sifre" class="form-label">Şifre *</label>
                        <input type="password" id="sifre" name="sifre" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="telefon" class="form-label">Telefon</label>
                        <input type="text" id="telefon" name="telefon" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="yetki" class="form-label">Yetki *</label>
                        <select id="yetki" name="yetki" class="form-select" required>
                            <option value="personel">personel</option>
                            <option value="admin_personel">admin_personel</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-primary" onclick="personelKaydet()">Kaydet</button>
            </div>
        </div>
    </div>
</div>

<script>
function personelDuzenle(id) {
    window.location.href = 'personel-duzenle.php?id=' + id;
}

function personelSil(id) {
    if (confirm('Bu personeli silmek istediğinizden emin misiniz?')) {
        fetch('personel-sil.php?id=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Hata: ' + data.error);
                }
            });
    }
}

function personelKaydet() {
    const formData = new FormData(document.getElementById('yeniPersonelForm'));
    
    fetch('personel-kaydet.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Hata: ' + data.error);
        }
    });
}
</script>

<?php require_once '../../includes/footer.php'; ?>