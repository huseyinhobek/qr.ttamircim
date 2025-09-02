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
    // Blog yazısını getir
    $stmt = $conn->prepare("SELECT * FROM blog_posts WHERE id = ?");
    $stmt->execute([$id]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$post) {
        header('Location: blog-yonetimi.php');
        exit;
    }

    // Blog görsellerini getir
    $stmt = $conn->prepare("SELECT * FROM blog_images WHERE blog_id = ?");
    $stmt->execute([$id]);
    $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = "Blog yazısı getirilirken bir hata oluştu: " . $e->getMessage();
}

// Kategorileri getir
try {
    $categories_stmt = $conn->query("SELECT * FROM blog_categories ORDER BY name ASC");
    $categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = "Kategoriler getirilirken bir hata oluştu: " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $excerpt = $_POST['excerpt'] ?? '';
    $content = $_POST['content'] ?? '';
    $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
    $status = $_POST['status'] ?? 'draft';
    $meta_title = $_POST['meta_title'] ?? '';
    $meta_description = $_POST['meta_description'] ?? '';
    $meta_keywords = $_POST['meta_keywords'] ?? '';

    try {
        // Kategori ID'sinin geçerli olup olmadığını kontrol et
        if ($category_id !== null) {
            $check_category = $conn->prepare("SELECT id FROM blog_categories WHERE id = ?");
            $check_category->execute([$category_id]);
            if ($check_category->rowCount() === 0) {
                throw new Exception("Seçilen kategori bulunamadı.");
            }
        }

        // Blog yazısını güncelle
        $slug = createSlug($title);
        $stmt = $conn->prepare("
            UPDATE blog_posts 
            SET title = ?, slug = ?, excerpt = ?, content = ?, category_id = ?, status = ?, 
                meta_title = ?, meta_description = ?, meta_keywords = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$title, $slug, $excerpt, $content, $category_id, $status, 
                       $meta_title, $meta_description, $meta_keywords, $id]);

        // Yeni görselleri yükle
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
                    $is_primary = ($key === 0 && empty($images)) ? 1 : 0;
                    $stmt = $conn->prepare("
                        INSERT INTO blog_images (blog_id, image_path, is_primary)
                        VALUES (?, ?, ?)
                    ");
                    $stmt->execute([$id, 'assets/images/blog/' . $new_file_name, $is_primary]);
                }
            }
        }

        header('Location: blog-yonetimi.php?success=1');
        exit;
    } catch(PDOException $e) {
        $error = "Blog yazısı güncellenirken bir hata oluştu: " . $e->getMessage();
    }
}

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
    <title>Blog Yazısı Düzenle - TTamircim Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tiny.cloud/1/80aaob9rvim4g9tltsvz8havlcqsq3w30uk4mzosl4yrt3dc/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
    <script>
        tinymce.init({
            selector: '#content',
            plugins: 'anchor autolink charmap codesample emoticons image link lists media searchreplace table visualblocks wordcount',
            toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | link image media table | align lineheight | numlist bullist indent outdent | emoticons charmap | removeformat',
            height: 500,
            language: 'tr',
            images_upload_url: 'upload.php',
            automatic_uploads: true,
            file_picker_types: 'image',
            images_upload_handler: function (blobInfo, progress) {
                return new Promise((resolve, reject) => {
                    const xhr = new XMLHttpRequest();
                    xhr.withCredentials = false;
                    xhr.open('POST', 'upload.php');
                    
                    xhr.upload.onprogress = (e) => {
                        progress(e.loaded / e.total * 100);
                    };
                    
                    xhr.onload = function() {
                        if (xhr.status === 403) {
                            reject({ message: 'Error 403: Upload forbidden.', remove: true });
                            return;
                        }
                        
                        if (xhr.status < 200 || xhr.status >= 300) {
                            reject('Error: ' + xhr.status);
                            return;
                        }
                        
                        const json = JSON.parse(xhr.responseText);
                        
                        if (!json || typeof json.location != 'string') {
                            reject('Invalid JSON: ' + xhr.responseText);
                            return;
                        }
                        
                        resolve(json.location);
                    };
                    
                    xhr.onerror = function () {
                        reject('Image upload failed due to a XHR Transport error. Code: ' + xhr.status);
                    };
                    
                    const formData = new FormData();
                    formData.append('file', blobInfo.blob(), blobInfo.filename());
                    
                    xhr.send(formData);
                });
            }
        });
    </script>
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
                        <h5 class="mb-0">Blog Yazısı Düzenle</h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="title" class="form-label">Başlık</label>
                                <input type="text" class="form-control" id="title" name="title" value="<?= $post['title'] ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="excerpt" class="form-label">Özet</label>
                                <textarea class="form-control" id="excerpt" name="excerpt" rows="3" required><?= $post['excerpt'] ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="content" class="form-label">İçerik</label>
                                <textarea class="form-control" id="content" name="content" required><?= $post['content'] ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="category_id" class="form-label">Kategori</label>
                                <select class="form-select" id="category_id" name="category_id">
                                    <option value="">Kategori Seçin</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= $category['id'] ?>" <?= $post['category_id'] == $category['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($category['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">Kategori seçimi opsiyoneldir.</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Mevcut Görseller</label>
                                <div class="row">
                                    <?php foreach ($images as $image): ?>
                                        <div class="col-md-3 mb-3">
                                            <div class="position-relative">
                                                <img src="../<?= $image['image_path'] ?>" class="img-thumbnail" style="height: 150px; object-fit: cover;">
                                                <?php if ($image['is_primary']): ?>
                                                    <span class="position-absolute top-0 start-0 badge bg-success">Ana Görsel</span>
                                                <?php endif; ?>
                                                <a href="blog-gorsel-sil.php?id=<?= $image['id'] ?>" class="position-absolute top-0 end-0 btn btn-sm btn-danger" onclick="return confirm('Bu görseli silmek istediğinizden emin misiniz?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="images" class="form-label">Yeni Görseller Ekle</label>
                                <input type="file" class="form-control" id="images" name="images[]" multiple accept="image/*">
                                <small class="text-muted">İlk yüklenen görsel ana görsel olarak kullanılacaktır.</small>
                            </div>

                            <div class="mb-3">
                                <label for="status" class="form-label">Durum</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="draft" <?= $post['status'] === 'draft' ? 'selected' : '' ?>>Taslak</option>
                                    <option value="published" <?= $post['status'] === 'published' ? 'selected' : '' ?>>Yayınla</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="meta_title" class="form-label">Meta Başlık</label>
                                <input type="text" class="form-control" id="meta_title" name="meta_title" value="<?= $post['meta_title'] ?>">
                            </div>

                            <div class="mb-3">
                                <label for="meta_description" class="form-label">Meta Açıklama</label>
                                <textarea class="form-control" id="meta_description" name="meta_description" rows="2"><?= $post['meta_description'] ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="meta_keywords" class="form-label">Meta Anahtar Kelimeler</label>
                                <input type="text" class="form-control" id="meta_keywords" name="meta_keywords" value="<?= $post['meta_keywords'] ?>">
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

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 