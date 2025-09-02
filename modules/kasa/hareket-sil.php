<?php
require_once '../../includes/config.php';
checkLogin();

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    exit(json_encode(['error' => 'Geçersiz istek']));
}

try {
    // Admin ise tüm hareketleri silebilir, değilse sadece kendi hareketlerini
    if ($_SESSION['user_type'] == 'admin_personel') {
        $stmt = $conn->prepare("DELETE FROM kasa_hareketleri WHERE id = ?");
        $stmt->execute([$_POST['id']]);
    } else {
        $stmt = $conn->prepare("DELETE FROM kasa_hareketleri WHERE id = ? AND personel_id = ?");
        $stmt->execute([$_POST['id'], $_SESSION['user_id']]);
    }

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Hareket başarıyla silindi']);
    } else {
        if ($_SESSION['user_type'] == 'admin_personel') {
            echo json_encode(['error' => 'Kayıt bulunamadı']);
        } else {
            echo json_encode(['error' => 'Kayıt bulunamadı veya silme yetkiniz yok']);
        }
    }
} catch(PDOException $e) {
    echo json_encode(['error' => 'Hata: ' . $e->getMessage()]);
}
?> 