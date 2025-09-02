<?php
require_once '../../includes/config.php';
checkLogin();

if (!isset($_GET['id'])) {
    exit('ID parametresi gerekli');
}

$id = intval($_GET['id']);

// POST işlemi - Müşteri güncelleme
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Telefon numarası kontrolü (kendi ID'si hariç)
        $stmt = $conn->prepare("SELECT id FROM musteriler WHERE telefon = ? AND id != ?");
        $stmt->execute([$_POST['telefon'], $id]);
        if ($stmt->fetch()) {
            exit("<div class='alert alert-danger'>Bu telefon numarası başka bir müşteriye ait</div>");
        }
        
        $stmt = $conn->prepare("UPDATE musteriler SET 
            ad_soyad = ?,
            telefon = ?,
            email = ?,
            adres = ?
            WHERE id = ?");
            
        $stmt->execute([
            $_POST['ad_soyad'],
            $_POST['telefon'],
            $_POST['email'] ?? null,
            $_POST['adres'] ?? null,
            $id
        ]);
        
        echo "<div class='alert alert-success'>Müşteri bilgileri güncellendi</div>";
        
    } catch(PDOException $e) {
        echo "<div class='alert alert-danger'>Hata: " . $e->getMessage() . "</div>";
    }
}

// Müşteri bilgilerini getir
$stmt = $conn->prepare("SELECT * FROM musteriler WHERE id = ?");
$stmt->execute([$id]);
$musteri = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$musteri) {
    exit('Müşteri bulunamadı');
}
?>

<form method="POST" id="musteriDuzenleForm">
    <div class="mb-3">
        <label class="form-label">Ad Soyad *</label>
        <input type="text" name="ad_soyad" class="form-control" value="<?php echo h($musteri['ad_soyad']); ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Telefon *</label>
        <input type="tel" name="telefon" class="form-control" value="<?php echo h($musteri['telefon']); ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?php echo h($musteri['email']); ?>">
    </div>
    <div class="mb-3">
        <label class="form-label">Adres</label>
        <textarea name="adres" class="form-control" rows="2"><?php echo h($musteri['adres']); ?></textarea>
    </div>
    
    <div class="text-end mt-3">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
        <button type="submit" class="btn btn-primary">Güncelle</button>
    </div>
</form>

<script>
document.getElementById('musteriDuzenleForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    fetch('musteri-duzenle.php?id=<?php echo $id; ?>', {
        method: 'POST',
        body: new FormData(this)
    })
    .then(response => response.text())
    .then(html => {
        document.querySelector('#musteriDuzenleModal .modal-body').innerHTML = html;
        // Başarılı güncelleme durumunda sayfayı yenile
        if (html.includes('alert-success')) {
            setTimeout(() => location.reload(), 1000);
        }
    });
});
</script> 