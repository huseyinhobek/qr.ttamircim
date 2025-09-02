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
    // Blog yazısının görsellerini getir
    $stmt = $conn->prepare("SELECT * FROM blog_images WHERE blog_id = ?");
    $stmt->execute([$id]);
    $images = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Görselleri sil
    foreach ($images as $image) {
        $file_path = '../' . $image['image_path'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }

    // Blog yazısını ve görsellerini veritabanından sil
    $stmt = $conn->prepare("DELETE FROM blog_images WHERE blog_id = ?");
    $stmt->execute([$id]);

    $stmt = $conn->prepare("DELETE FROM blog_posts WHERE id = ?");
    $stmt->execute([$id]);

    header('Location: blog-yonetimi.php?success=1');
    exit;
} catch(PDOException $e) {
    $error = "Blog yazısı silinirken bir hata oluştu: " . $e->getMessage();
    header('Location: blog-yonetimi.php?error=' . urlencode($error));
    exit;
} 