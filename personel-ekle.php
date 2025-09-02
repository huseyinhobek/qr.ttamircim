<?php
require_once 'includes/config.php';

try {
    // Şifreyi hash'le
    $password = '123456'; // istediğiniz şifreyi buraya yazın
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Personeli ekle
    $sql = "INSERT INTO personel (ad_soyad, kullanici_adi, sifre, telefon, email, yetki) 
            VALUES (:ad_soyad, :kullanici_adi, :sifre, :telefon, :email, :yetki)";
            
    $stmt = $conn->prepare($sql);
    
    $stmt->execute([
        'ad_soyad' => 'Cafer ERTURK',
        'kullanici_adi' => 'cafererturk',
        'sifre' => $hashedPassword,
        'telefon' => '05443413626',
        'email' => 'cafererturk@icloud.com',
        'yetki' => 'PERSONEL'
    ]);
    
    echo "Personel başarıyla eklendi.<br>";
    echo "Kullanıcı adı: cafererturk<br>";
    echo "Şifre: " . $password;
    
} catch(PDOException $e) {
    echo "Hata: " . $e->getMessage();
} 