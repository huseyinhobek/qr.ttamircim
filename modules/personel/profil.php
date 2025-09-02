<?php
require_once '../../includes/config.php';
checkLogin();

$id = $_SESSION['user_id'];

// POST işlemi - Profil güncelleme
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Kullanıcı adı kontrolü (kendi ID'si hariç)
        $stmt = $conn->prepare("SELECT id FROM personel WHERE kullanici_adi = ? AND id != ?");
        $stmt->execute([$_POST['kullanici_adi'], $id]);
        if ($stmt->fetch()) {
            $error = 'Bu kullanıcı adı başka bir personele ait';
        } else {
            // Şifre değiştirilecek mi?
            if (!empty($_POST['yeni_sifre'])) {
                // Mevcut şifreyi kontrol et
                $stmt = $conn->prepare("SELECT sifre FROM personel WHERE id = ?");
                $stmt->execute([$id]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!password_verify($_POST['mevcut_sifre'], $user['sifre'])) {
                    $error = 'Mevcut şifre hatalı';
                } else {
                    $hashedPassword = password_hash($_POST['yeni_sifre'], PASSWORD_DEFAULT);
                    $sql = "UPDATE personel SET 
                        ad_soyad = ?,
                        kullanici_adi = ?,
                        sifre = ?,
                        telefon = ?,
                        email = ?
                        WHERE id = ?";
                    $params = [
                        $_POST['ad_soyad'],
                        $_POST['kullanici_adi'],
                        $hashedPassword,
                        $_POST['telefon'] ?? null,
                        $_POST['email'] ?? null,
                        $id
                    ];
                }
            } else {
                $sql = "UPDATE personel SET 
                    ad_soyad = ?,
                    kullanici_adi = ?,
                    telefon = ?,
                    email = ?
                    WHERE id = ?";
                $params = [
                    $_POST['ad_soyad'],
                    $_POST['kullanici_adi'],
                    $_POST['telefon'] ?? null,
                    $_POST['email'] ?? null,
                    $id
                ];
            }
            
            if (!isset($error)) {
                $stmt = $conn->prepare($sql);
                $stmt->execute($params);
                
                // Session'daki bilgileri güncelle
                $_SESSION['user_name'] = $_POST['ad_soyad'];
                
                $success = 'Profil bilgileriniz güncellendi';
            }
        }
    } catch(PDOException $e) {
        $error = 'Bir hata oluştu: ' . $e->getMessage();
    }
}

// Personel bilgilerini getir
$stmt = $conn->prepare("SELECT * FROM personel WHERE id = ?");
$stmt->execute([$id]);
$personel = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<?php require_once '../../includes/header.php'; ?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Profil Bilgileri</h5>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <?php if (isset($success)): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Ad Soyad *</label>
                            <input type="text" name="ad_soyad" class="form-control" 
                                   value="<?php echo h($personel['ad_soyad']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kullanıcı Adı *</label>
                            <input type="text" name="kullanici_adi" class="form-control" 
                                   value="<?php echo h($personel['kullanici_adi']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Telefon</label>
                            <input type="tel" name="telefon" class="form-control" 
                                   value="<?php echo h($personel['telefon']); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?php echo h($personel['email']); ?>">
                        </div>
                        
                        <hr>
                        <h6>Şifre Değiştir</h6>
                        <p class="text-muted small">Şifrenizi değiştirmek istemiyorsanız bu alanları boş bırakın</p>
                        
                        <div class="mb-3">
                            <label class="form-label">Mevcut Şifre</label>
                            <input type="password" name="mevcut_sifre" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Yeni Şifre</label>
                            <input type="password" name="yeni_sifre" class="form-control">
                        </div>
                        
                        <div class="text-end">
                            <button type="submit" class="btn btn-primary">Güncelle</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- İşçilik Türleri Yönetimi Bölümü -->
<?php if ($_SESSION['user_type'] == 'admin_personel'): ?>
<div class="card mt-4">
    <div class="card-header">
        <h5>İşçilik Türleri Yönetimi</h5>
    </div>
    <div class="card-body">
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger"><?php echo h($_GET['error']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">İşçilik türü başarıyla eklendi.</div>
        <?php endif; ?>

        <form action="iscilik-kaydet.php" method="POST">
            <div class="row mb-3">
                <div class="col-md-6">
                    <input type="text" name="tur_adi" class="form-control" placeholder="İşçilik Türü" required>
                </div>
                <div class="col-md-4">
                    <input type="number" name="fiyat" class="form-control" placeholder="Fiyat" step="0.01" min="0" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Ekle</button>
                </div>
            </div>
        </form>
        
        <table class="table">
            <thead>
                <tr>
                    <th>İşçilik Türü</th>
                    <th>Fiyat</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php
                try {
                    $stmt = $conn->prepare("SELECT * FROM iscilik_turleri ORDER BY tur_adi");
                    if($stmt->execute()) {
                        $iscilik_turleri = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        if(count($iscilik_turleri) > 0) {
                            foreach($iscilik_turleri as $row) {
                                echo "<tr>";
                                echo "<td>".h($row['tur_adi'])."</td>";
                                echo "<td>".number_format($row['fiyat'], 2)." ₺</td>";
                                echo "<td>
                                        <a href='iscilik-duzenle.php?id=".h($row['id'])."' class='btn btn-sm btn-warning'><i class='fas fa-edit'></i></a>
                                        <a href='iscilik-sil.php?id=".h($row['id'])."' class='btn btn-sm btn-danger' onclick='return confirm(\"Silmek istediğinize emin misiniz?\")'><i class='fas fa-trash'></i></a>
                                      </td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='3' class='text-center'>Henüz işçilik türü eklenmemiş</td></tr>";
                        }
                    }
                } catch(PDOException $e) {
                    error_log("İşçilik türleri listesi hatası: " . $e->getMessage());
                    echo "<tr><td colspan='3' class='text-center text-danger'>Veritabanı hatası oluştu: " . h($e->getMessage()) . "</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once '../../includes/footer.php'; ?> 