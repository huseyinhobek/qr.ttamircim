<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
checkLogin();

// Blog yazılarını getir
try {
    $stmt = $conn->query("
        SELECT p.*, i.image_path as primary_image
        FROM blog_posts p
        LEFT JOIN blog_images i ON p.id = i.blog_id AND i.is_primary = 1
        ORDER BY p.created_at DESC
    ");
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = "Blog yazıları getirilirken bir hata oluştu: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog Yönetimi - TTamircim Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-md-3">
                <?php include 'includes/sidebar.php'; ?>
            </div>
            <div class="col-md-9">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Blog Yazıları</h5>
                        <a href="blog-ekle.php" class="btn btn-primary">
                            <i class="bi bi-plus-lg"></i> Yeni Yazı Ekle
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_GET['success'])): ?>
                            <div class="alert alert-success">Blog yazısı başarıyla eklendi.</div>
                        <?php endif; ?>

                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>

                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Görsel</th>
                                        <th>Başlık</th>
                                        <th>Kategori</th>
                                        <th>Durum</th>
                                        <th>Tarih</th>
                                        <th>İşlemler</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($posts as $post): ?>
                                        <tr>
                                            <td>
                                                <?php if ($post['primary_image']): ?>
                                                    <img src="../<?= $post['primary_image'] ?>" alt="<?= $post['title'] ?>" style="width: 50px; height: 50px; object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="bg-light" style="width: 50px; height: 50px;"></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= $post['title'] ?></td>
                                            <td><?= $post['category'] ?></td>
                                            <td>
                                                <span class="badge bg-<?= $post['status'] === 'published' ? 'success' : 'warning' ?>">
                                                    <?= $post['status'] === 'published' ? 'Yayında' : 'Taslak' ?>
                                                </span>
                                            </td>
                                            <td><?= date('d.m.Y H:i', strtotime($post['created_at'])) ?></td>
                                            <td>
                                                <a href="blog-duzenle.php?id=<?= $post['id'] ?>" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="blog-sil.php?id=<?= $post['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Bu blog yazısını silmek istediğinizden emin misiniz?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 