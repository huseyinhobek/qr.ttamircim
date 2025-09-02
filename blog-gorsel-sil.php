<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
checkLogin();

$id = $_GET['id'] ?? 0;

if (!$id) {
    header('Location: blog-yonetimi.php');
    exit;
}

try {
    // Görsel bilgilerini getir
    $stmt = $conn->prepare("SELECT * FROM blog_images WHERE id = ?");
    $stmt->execute([$id]);
    $image = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$image) {
        header('Location: blog-yonetimi.php');
        exit;
    }

    // Görseli sil
    $stmt = $conn->prepare("DELETE FROM blog_images WHERE id = ?");
    $stmt->execute([$id]);

    // Dosyayı sil
    $file_path = '../' . $image['image_path'];
    if (file_exists($file_path)) {
        unlink($file_path);
    }

    // Eğer silinen görsel ana görsel ise, başka bir görseli ana görsel yap
    if ($image['is_primary']) {
        $stmt = $conn->prepare("
            UPDATE blog_images 
            SET is_primary = 1 
            WHERE blog_id = ? AND id != ? 
            LIMIT 1
        ");
        $stmt->execute([$image['blog_id'], $id]);
    }

    header('Location: blog-duzenle.php?id=' . $image['blog_id']);
    exit;
} catch(PDOException $e) {
    $error = "Görsel silinirken bir hata oluştu: " . $e->getMessage();
    header('Location: blog-duzenle.php?id=' . $image['blog_id'] . '&error=' . urlencode($error));
    exit;
} 