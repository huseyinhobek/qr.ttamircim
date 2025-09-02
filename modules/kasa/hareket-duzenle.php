<?php
require_once '../../includes/config.php';
checkLogin();

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    exit(json_encode(['error' => 'Geçersiz istek']));
}

try {
    $stmt = $conn->prepare("UPDATE kasa_hareketleri SET 
        tip = ?, 
        kategori = ?, 
        tutar = ?, 
        aciklama = ? 
        WHERE id = ? AND personel_id = ?");
    
    $stmt->execute([
        $_POST['tip'],
        $_POST['kategori'],
        $_POST['tutar'],
        $_POST['aciklama'],
        $_POST['id'],
        $_SESSION['user_id']
    ]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Hareket başarıyla güncellendi']);
    } else {
        echo json_encode(['error' => 'Kayıt bulunamadı veya güncelleme yetkiniz yok']);
    }
} catch(PDOException $e) {
    echo json_encode(['error' => 'Hata: ' . $e->getMessage()]);
} 