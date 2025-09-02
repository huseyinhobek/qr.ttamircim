<?php
require_once 'includes/config.php';

try {
    // Önce personel tablosunun var olup olmadığını kontrol et
    $stmt = $conn->query("SHOW TABLES LIKE 'personel'");
    if ($stmt->rowCount() == 0) {
        // Tablo yoksa oluştur
        $conn->exec("CREATE TABLE personel (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ad_soyad VARCHAR(100) NOT NULL,
            kullanici_adi VARCHAR(50) UNIQUE NOT NULL,
            sifre VARCHAR(255) NOT NULL,
            telefon VARCHAR(15),
            email VARCHAR(100),
            yetki ENUM('ADMIN', 'PERSONEL') DEFAULT 'PERSONEL',
            kayit_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    // Personel kullanıcılarını oluştur
    $users = [
        [
            'ad_soyad' => 'Yönetici',
            'kullanici_adi' => 'cafer',
            'sifre' => '123123',
            'telefon' => '',
            'email' => '',
            'yetki' => 'PERSONEL'
        ],
        [
            'ad_soyad' => 'Cafer ERTURK',
            'kullanici_adi' => 'cafererturk',
            'sifre' => '123456',  // Güvenli bir şifre belirleyin
            'telefon' => '05443413626',
            'email' => 'cafererturk@icloud.com',
            'yetki' => 'PERSONEL'
        ]
    ];

    foreach ($users as $user) {
        $hashedPassword = password_hash($user['sifre'], PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO personel (ad_soyad, kullanici_adi, sifre, telefon, email, yetki) 
                               VALUES (?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $user['ad_soyad'],
            $user['kullanici_adi'],
            $hashedPassword,
            $user['telefon'],
            $user['email'],
            $user['yetki']
        ]);
        
        echo "Kullanıcı başarıyla oluşturuldu:<br>";
        echo "Ad Soyad: " . $user['ad_soyad'] . "<br>";
        echo "Kullanıcı adı: " . $user['kullanici_adi'] . "<br>";
        echo "Şifre: " . $user['sifre'] . "<br>";
        echo "Yetki: " . $user['yetki'] . "<br><br>";
    }

} catch(PDOException $e) {
    echo "Hata: " . $e->getMessage();
} 