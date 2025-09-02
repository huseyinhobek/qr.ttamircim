<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
checkLogin();

// Form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $excerpt = $_POST['excerpt'] ?? '';
    $content = $_POST['content'] ?? '';
    $category = $_POST['category'] ?? '';
    $status = $_POST['status'] ?? 'draft';
    $meta_title = $_POST['meta_title'] ?? '';
    $meta_description = $_POST['meta_description'] ?? '';
    $meta_keywords = $_POST['meta_keywords'] ?? '';

    try {
        // Blog yazısını ekle
        $slug = createSlug($title);
        $stmt = $conn->prepare("
            INSERT INTO blog_posts (title, slug, excerpt, content, category, status, meta_title, meta_description, meta_keywords, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$title, $slug, $excerpt, $content, $category, $status, $meta_title, $meta_description, $meta_keywords]);
        $blog_id = $conn->lastInsertId();

        // Görselleri yükle
        if (!empty($_FILES['images']['name'][0])) {
            $upload_dir = '../assets/images/blog/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                $file_name = $_FILES['images']['name'][$key];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $new_file_name = uniqid() . '.' . $file_ext;
                $target_file = $upload_dir . $new_file_name;

                if (move_uploaded_file($tmp_name, $target_file)) {
                    $is_primary = ($key === 0) ? 1 : 0;
                    $stmt = $conn->prepare("
                        INSERT INTO blog_images (blog_id, image_path, is_primary)
                        VALUES (?, ?, ?)
                    ");
                    $stmt->execute([$blog_id, 'assets/images/blog/' . $new_file_name, $is_primary]);
                }
            }
        }

        header('Location: blog-yonetimi.php?success=1');
        exit;
    } catch(PDOException $e) {
        $error = "Blog yazısı eklenirken bir hata oluştu: " . $e->getMessage();
    }
}

// Slug oluşturma fonksiyonu
function createSlug($str) {
    $str = mb_strtolower($str, 'UTF-8');
    $str = str_replace(['ı', 'ğ', 'ü', 'ş', 'ö', 'ç'], ['i', 'g', 'u', 's', 'o', 'c'], $str);
    $str = preg_replace('/[^a-z0-9-]/', '-', $str);
    $str = preg_replace('/-+/', '-', $str);
    return trim($str, '-');
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog Yazısı Ekle - TTamircim Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css" rel="stylesheet">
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
                    <div class="card-header">
                        <h5 class="mb-0">Yeni Blog Yazısı Ekle</h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data" id="blogForm">
                            <div class="mb-3">
                                <label for="title" class="form-label">Başlık</label>
                                <input type="text" class="form-control" id="title" name="title" required>
                            </div>

                            <div class="mb-3">
                                <label for="excerpt" class="form-label">Özet</label>
                                <textarea class="form-control" id="excerpt" name="excerpt" rows="3" required></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="content" class="form-label">İçerik</label>
                                <textarea class="form-control" id="content" name="content" required></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="category" class="form-label">Kategori</label>
                                <input type="text" class="form-control" id="category" name="category" required>
                            </div>

                            <div class="mb-3">
                                <label for="images" class="form-label">Görseller</label>
                                <input type="file" class="form-control" id="images" name="images[]" multiple accept="image/*">
                                <small class="text-muted">İlk yüklenen görsel ana görsel olarak kullanılacaktır.</small>
                            </div>

                            <div class="mb-3">
                                <label for="status" class="form-label">Durum</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="draft">Taslak</option>
                                    <option value="published">Yayınla</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="meta_title" class="form-label">Meta Başlık</label>
                                <input type="text" class="form-control" id="meta_title" name="meta_title">
                            </div>

                            <div class="mb-3">
                                <label for="meta_description" class="form-label">Meta Açıklama</label>
                                <textarea class="form-control" id="meta_description" name="meta_description" rows="2"></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="meta_keywords" class="form-label">Meta Anahtar Kelimeler</label>
                                <input type="text" class="form-control" id="meta_keywords" name="meta_keywords">
                                <small class="text-muted">Virgülle ayırarak yazın</small>
                            </div>

                            <button type="submit" class="btn btn-primary">Kaydet</button>
                            <a href="blog-yonetimi.php" class="btn btn-secondary">İptal</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript kütüphaneleri -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.js"></script>
    
    <script>
    $(document).ready(function() {
        $('#content').summernote({
            height: 300,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'underline', 'clear']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ]
        });

        // Form doğrulama
        $('#blogForm').on('submit', function(e) {
            e.preventDefault();
            
            // Summernote içeriğini kontrol et
            var content = $('#content').summernote('code');
            if (!content || content.trim() === '') {
                alert('Lütfen blog içeriğini giriniz.');
                return false;
            }

            // Diğer form alanlarını kontrol et
            var title = $('#title').val();
            var excerpt = $('#excerpt').val();
            var category = $('#category').val();
            
            if (!title || !excerpt || !category) {
                alert('Lütfen tüm zorunlu alanları doldurunuz.');
                return false;
            }

            // Formu gönder
            this.submit();
        });
    });
    </script>
</body>
</html> 