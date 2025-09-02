<?php
require_once '../../includes/config.php';
checkLogin();

if (!isset($_GET['id'])) {
    exit('ID parametresi gerekli');
}

$id = intval($_GET['id']);

// POST işlemi - Ürün güncelleme
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Stok no kontrolü (kendi ID'si hariç)
        $stmt = $conn->prepare("SELECT id FROM urunler WHERE barkod = ? AND id != ?");
        $stmt->execute([$_POST['barkod'], $id]);
        if ($stmt->fetch()) {
            exit("<div class='alert alert-danger'>Bu stok numarası başka bir ürüne ait</div>");
        }
        
        // Ürünü güncelle
        $stmt = $conn->prepare("UPDATE urunler SET 
            barkod = ?,
            ad = ?,
            marka = ?,
            model = ?,
            stok_adedi = ?,
            alis_fiyati = ?,
            satis_fiyati = ?
            WHERE id = ?");
            
        $stmt->execute([
            $_POST['barkod'],
            $_POST['ad'],
            $_POST['marka'] ?? null,
            $_POST['model'] ?? null,
            $_POST['stok_adedi'],
            $_POST['alis_fiyati'],
            $_POST['satis_fiyati'],
            $id
        ]);
        
        echo "<div class='alert alert-success'>Ürün bilgileri güncellendi</div>";
        
    } catch(PDOException $e) {
        echo "<div class='alert alert-danger'>Hata: " . $e->getMessage() . "</div>";
    }
}

// Ürün bilgilerini getir
$stmt = $conn->prepare("SELECT * FROM urunler WHERE id = ?");
$stmt->execute([$id]);
$urun = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$urun) {
    exit('Ürün bulunamadı');
}
?>

<form method="POST" id="urunDetayForm">
    <div class="mb-3">
        <label class="form-label">Stok No *</label>
        <input type="text" name="barkod" class="form-control" value="<?php echo h($urun['barkod']); ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Ürün Adı *</label>
        <input type="text" name="ad" class="form-control" value="<?php echo h($urun['ad']); ?>" required>
    </div>
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label">Marka</label>
                <input type="text" name="marka" class="form-control" value="<?php echo h($urun['marka']); ?>">
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label">Model</label>
                <input type="text" name="model" class="form-control" value="<?php echo h($urun['model']); ?>">
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-4">
            <div class="mb-3">
                <label class="form-label">Stok Adedi *</label>
                <input type="number" name="stok_adedi" class="form-control" value="<?php echo $urun['stok_adedi']; ?>" required min="0">
            </div>
        </div>
        <div class="col-md-4">
            <div class="mb-3">
                <label class="form-label">Alış Fiyatı *</label>
                <input type="number" name="alis_fiyati" class="form-control" value="<?php echo $urun['alis_fiyati']; ?>" required step="0.01" min="0">
            </div>
        </div>
        <div class="col-md-4">
            <div class="mb-3">
                <label class="form-label">Satış Fiyatı *</label>
                <input type="number" name="satis_fiyati" class="form-control" value="<?php echo $urun['satis_fiyati']; ?>" required step="0.01" min="0">
            </div>
        </div>
    </div>
    
    <div class="text-end mt-3">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
        <button type="submit" class="btn btn-primary">Güncelle</button>
    </div>
</form>

<script>
document.getElementById('urunDetayForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    fetch('urun-detay.php?id=<?php echo $id; ?>', {
        method: 'POST',
        body: new FormData(this)
    })
    .then(response => response.text())
    .then(html => {
        document.querySelector('#urunDetayModal .modal-body').innerHTML = html;
        // Başarılı güncelleme durumunda sayfayı yenile
        if (html.includes('alert-success')) {
            setTimeout(() => location.reload(), 1000);
        }
    });
});
</script> 