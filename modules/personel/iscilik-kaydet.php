<?php
require_once '../../includes/config.php';
checkLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_SESSION['user_type'] == 'admin_personel') {
    $tur_adi = $_POST['tur_adi'] ?? '';
    $fiyat = $_POST['fiyat'] ?? 0;
    
    if (empty($tur_adi) || $fiyat <= 0) {
        header('Location: profil.php?error=Geçersiz veri');
        exit;
    }
    
    try {
        $stmt = $conn->prepare("INSERT INTO iscilik_turleri (tur_adi, fiyat) VALUES (?, ?)");
        $stmt->execute([$tur_adi, $fiyat]);
        
        header('Location: profil.php?success=1');
        exit;
    } catch(PDOException $e) {
        header('Location: profil.php?error=Veritabanı hatası: ' . $e->getMessage());
        exit;
    }
} else {
    header('Location: profil.php');
    exit;
}
?>