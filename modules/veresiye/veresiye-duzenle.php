<?php
require_once '../../includes/config.php';
checkLogin();

if (!isset($_GET['id'])) {
    exit('ID parametresi gerekli');
}

$id = intval($_GET['id']);

// POST işlemi - Veresiye güncelleme
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $stmt = $conn->prepare("UPDATE veresiye SET 
            musteri_id = ?,
            tutar = ?,
            vade_tarihi = ?,
            aciklama = ?
            WHERE id = ?");
            
        $stmt->execute([
            $_POST['musteri_id'],
            $_POST['tutar'],
            $_POST['vade_tarihi'],
            $_POST['aciklama'] ?? null,
            $id
        ]);
        
        echo "<div class='alert alert-success'>Veresiye kaydı güncellendi</div>";
        
    } catch(PDOException $e) {
        echo "<div class='alert alert-danger'>Hata: " . $e->getMessage() . "</div>";
    }
}

// Veresiye bilgilerini getir
$stmt = $conn->prepare("SELECT * FROM veresiye WHERE id = ?");
$stmt->execute([$id]);
$veresiye = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$veresiye) {
    exit('Kayıt bulunamadı');
}
?>

<form method="POST" id="veresiyeDuzenleForm">
    <div class="mb-3">
        <label class="form-label">Müşteri *</label>
        <select name="musteri_id" class="form-select" required>
            <?php
            $stmt = $conn->query("SELECT id, ad_soyad, telefon FROM musteriler ORDER BY ad_soyad");
            while ($musteri = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $selected = $musteri['id'] == $veresiye['musteri_id'] ? 'selected' : '';
                echo "<option value='{$musteri['id']}' {$selected}>{$musteri['ad_soyad']} - {$musteri['telefon']}</option>";
            }
            ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Tutar *</label>
        <input type="number" name="tutar" class="form-control" value="<?php echo $veresiye['tutar']; ?>" required step="0.01" min="0">
    </div>
    <div class="mb-3">
        <label class="form-label">Vade Tarihi *</label>
        <input type="date" name="vade_tarihi" class="form-control" value="<?php echo $veresiye['vade_tarihi']; ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Açıklama</label>
        <textarea name="aciklama" class="form-control" rows="2"><?php echo $veresiye['aciklama']; ?></textarea>
    </div>
    
    <div class="text-end mt-3">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
        <button type="submit" class="btn btn-primary">Güncelle</button>
    </div>
</form>

<script>
document.getElementById('veresiyeDuzenleForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    fetch('veresiye-duzenle.php?id=<?php echo $id; ?>', {
        method: 'POST',
        body: new FormData(this)
    })
    .then(response => response.text())
    .then(html => {
        document.querySelector('#veresiyeDuzenleModal .modal-body').innerHTML = html;
        // Başarılı güncelleme durumunda sayfayı yenile
        if (html.includes('alert-success')) {
            setTimeout(() => location.reload(), 1000);
        }
    });
});
</script> 