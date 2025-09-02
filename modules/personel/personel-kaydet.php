<?php
require_once '../../includes/config.php';
checkLogin();

// Sadece yöneticiler erişebilir
if ($_SESSION['user_type'] != 'admin_personel') {
    exit(json_encode(['error' => 'Yetkisiz erişim']));
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    exit(json_encode(['error' => 'Geçersiz istek']));
}

try {
    // Kullanıcı adı kontrolü
    $stmt = $conn->prepare("SELECT id FROM firma_personelleri WHERE kullanici_adi = ? AND firma_id = ?");
    $stmt->execute([$_POST['kullanici_adi'], $_SESSION['firma_id']]);
    if ($stmt->fetch()) {
        exit(json_encode(['error' => 'Bu kullanıcı adı zaten kullanılıyor']));
    }
    
    // Şifreyi hash'le
    $hashedPassword = password_hash($_POST['sifre'], PASSWORD_DEFAULT);
    
    // Yeni personel kaydı - firma_personelleri tablosuna
    $stmt = $conn->prepare("INSERT INTO firma_personelleri (ad_soyad, kullanici_adi, sifre, telefon, email, yetki, firma_id) 
                           VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_POST['ad_soyad'],
        $_POST['kullanici_adi'],
        $hashedPassword,
        $_POST['telefon'] ?? null,
        $_POST['email'] ?? null,
        $_POST['yetki'],
        $_SESSION['firma_id']
    ]);
    
    echo json_encode(['success' => true, 'id' => $conn->lastInsertId()]);
    
} catch(PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?> 