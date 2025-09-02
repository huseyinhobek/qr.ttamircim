<?php
require_once '../../includes/config.php';
checkLogin();

if (!isset($_GET['id'])) {
    exit('ID parametresi gerekli');
}

$id = intval($_GET['id']);

// POST işlemi - Stok hareketi ekleme
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $stmt = $conn->prepare("INSERT INTO stok_hareketleri (
            urun_id, tip, adet, aciklama, personel_id
        ) VALUES (?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $_POST['urun_id'],
            $_POST['tip'],
            $_POST['adet'],
            $_POST['aciklama'],
            $_SESSION['user_id']
        ]);
        
        echo json_encode(['success' => true]);
    } catch(PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
}

// Ürün bilgilerini getir
$stmt = $conn->prepare("SELECT * FROM urunler WHERE id = ?");
$stmt->execute([$id]);
$urun = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$urun) {
    exit('Ürün bulunamadı');
}

// Son stok hareketlerini getir
$stmt = $conn->prepare("SELECT h.*, p.ad_soyad as personel_adi
                       FROM stok_hareketleri h
                       JOIN personel p ON h.personel_id = p.id
                       WHERE h.urun_id = ?
                       ORDER BY h.id DESC LIMIT 10");
$stmt->execute([$id]);
$hareketler = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="alert alert-info">
    <strong><?php echo h($urun['ad']); ?></strong><br>
    Mevcut Stok: <strong><?php echo $urun['stok_adedi']; ?></strong> adet
</div>

<form method="POST" id="stokHareketiForm">
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label">İşlem Tipi *</label>
                <select name="tip" class="form-select" required>
                    <option value="GIRIS">Stok Girişi (+)</option>
                    <option value="CIKIS">Stok Çıkışı (-)</option>
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label">Adet *</label>
                <input type="number" name="adet" class="form-control" required min="1">
            </div>
        </div>
    </div>
    
    <div class="mb-3">
        <label class="form-label">Açıklama *</label>
        <textarea name="aciklama" class="form-control" required rows="2"></textarea>
    </div>
    
    <div class="text-end">
        <button type="submit" class="btn btn-primary">Kaydet</button>
    </div>
</form>

<hr>

<h6>Son Hareketler</h6>
<?php if ($hareketler): ?>
<div class="table-responsive">
    <table class="table table-sm">
        <thead>
            <tr>
                <th>Tarih</th>
                <th>Tip</th>
                <th>Adet</th>
                <th>Açıklama</th>
                <th>Personel</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($hareketler as $hareket): ?>
            <tr>
                <td><?php echo date('d.m.Y H:i', strtotime($hareket['tarih'])); ?></td>
                <td>
                    <span class="badge bg-<?php echo $hareket['tip'] == 'GIRIS' ? 'success' : 'danger'; ?>">
                        <?php echo $hareket['tip']; ?>
                    </span>
                </td>
                <td><?php echo $hareket['adet']; ?> adet</td>
                <td><?php echo h($hareket['aciklama']); ?></td>
                <td><?php echo h($hareket['personel_adi']); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
    <p class="text-muted">Henüz stok hareketi bulunmuyor.</p>
<?php endif; ?>

<script>
document.getElementById('stokHareketiForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    fetch('stok-hareketi.php?id=<?php echo $id; ?>', {
        method: 'POST',
        body: new FormData(this)
    })
    .then(response => response.text())
    .then(html => {
        document.querySelector('#stokHareketiModal .modal-body').innerHTML = html;
        // Başarılı kayıt durumunda sayfayı yenile
        if (html.includes('alert-success')) {
            setTimeout(() => location.reload(), 1000);
        }
    });
});
</script> 