<?php
require_once '../../includes/config.php';
checkLogin();

// Sadece yöneticiler erişebilir
if ($_SESSION['user_type'] != 'admin_personel') {
    exit('Yetkisiz erişim');
}

if (!isset($_GET['id'])) {
    exit('ID parametresi gerekli');
}

$id = intval($_GET['id']);

// POST işlemi - Personel güncelleme
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Kullanıcı adı kontrolü (kendi ID'si hariç ve aynı firma içinde)
        $stmt = $conn->prepare("SELECT id FROM firma_personelleri WHERE kullanici_adi = ? AND id != ? AND firma_id = ?");
        $stmt->execute([$_POST['kullanici_adi'], $id, $_SESSION['firma_id']]);
        if ($stmt->fetch()) {
            exit("<div class='alert alert-danger'>Bu kullanıcı adı başka bir personele ait</div>");
        }
        
        // Şifre değiştirilecek mi?
        if (!empty($_POST['sifre'])) {
            $hashedPassword = password_hash($_POST['sifre'], PASSWORD_DEFAULT);
            $sql = "UPDATE firma_personelleri SET 
                ad_soyad = ?,
                kullanici_adi = ?,
                sifre = ?,
                telefon = ?,
                email = ?,
                yetki = ?
                WHERE id = ? AND firma_id = ?";
            $params = [
                $_POST['ad_soyad'],
                $_POST['kullanici_adi'],
                $hashedPassword,
                $_POST['telefon'] ?? null,
                $_POST['email'] ?? null,
                $_POST['yetki'],
                $id,
                $_SESSION['firma_id']
            ];
        } else {
            $sql = "UPDATE firma_personelleri SET 
                ad_soyad = ?,
                kullanici_adi = ?,
                telefon = ?,
                email = ?,
                yetki = ?
                WHERE id = ? AND firma_id = ?";
            $params = [
                $_POST['ad_soyad'],
                $_POST['kullanici_adi'],
                $_POST['telefon'] ?? null,
                $_POST['email'] ?? null,
                $_POST['yetki'],
                $id,
                $_SESSION['firma_id']
            ];
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        
        echo "<div class='alert alert-success'>Personel bilgileri güncellendi</div>";
        
    } catch(PDOException $e) {
        echo "<div class='alert alert-danger'>Hata: " . $e->getMessage() . "</div>";
    }
}

// Personel bilgilerini getir
$stmt = $conn->prepare("SELECT * FROM firma_personelleri WHERE id = ? AND firma_id = ?");
$stmt->execute([$id, $_SESSION['firma_id']]);
$personel = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$personel) {
    exit('Personel bulunamadı');
}
?>

<form method="POST" id="personelDuzenleForm">
    <div class="mb-3">
        <label class="form-label">Ad Soyad *</label>
        <input type="text" name="ad_soyad" class="form-control" value="<?php echo h($personel['ad_soyad']); ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Kullanıcı Adı *</label>
        <input type="text" name="kullanici_adi" class="form-control" value="<?php echo h($personel['kullanici_adi']); ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Şifre <?php echo $id == $_SESSION['user_id'] ? '*' : ''; ?></label>
        <input type="password" name="sifre" class="form-control" <?php echo $id == $_SESSION['user_id'] ? 'required' : ''; ?>>
        <?php if ($id != $_SESSION['user_id']): ?>
            <small class="text-muted">Boş bırakırsanız şifre değişmez</small>
        <?php endif; ?>
    </div>
    <div class="mb-3">
        <label class="form-label">Telefon</label>
        <input type="text" name="telefon" class="form-control" value="<?php echo h($personel['telefon']); ?>">
    </div>
    <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?php echo h($personel['email']); ?>">
    </div>
    <div class="mb-3">
        <label class="form-label">Yetki *</label>
        <select name="yetki" class="form-select" required>
            <option value="personel" <?php echo $personel['yetki'] == 'personel' ? 'selected' : ''; ?>>personel</option>
            <option value="admin_personel" <?php echo $personel['yetki'] == 'admin_personel' ? 'selected' : ''; ?>>admin_personel</option>
        </select>
    </div>
    <div class="text-end">
        <button type="submit" class="btn btn-primary">Güncelle</button>
    </div>
</form>

<script>
document.getElementById('personelDuzenleForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(html => {
        // Başarı mesajını göster
        const alertDiv = document.createElement('div');
        alertDiv.innerHTML = html;
        document.body.appendChild(alertDiv);
        
        // 2 saniye sonra sayfayı yenile
        setTimeout(() => {
            window.location.reload();
        }, 2000);
    });
});
</script> 