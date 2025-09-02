<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
checkLogin();

header('Content-Type: application/json');

if (!isset($_FILES['file'])) {
    echo json_encode(['error' => 'No file uploaded']);
    exit;
}

$file = $_FILES['file'];
$allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
$max_size = 500 * 1024; // 500KB

if (!in_array($file['type'], $allowed_types)) {
    echo json_encode(['error' => 'Invalid file type. Only JPG, PNG and GIF are allowed.']);
    exit;
}

if ($file['size'] > $max_size) {
    echo json_encode(['error' => 'File too large. Maximum size is 500KB.']);
    exit;
}

$upload_dir = '../assets/images/blog/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$new_file_name = uniqid() . '.' . $file_ext;
$target_file = $upload_dir . $new_file_name;

if (move_uploaded_file($file['tmp_name'], $target_file)) {
    // Görsel boyutlarını kontrol et ve optimize et
    list($width, $height) = getimagesize($target_file);
    
    // Hedef boyutlar
    $target_width = 1200;
    $target_height = 630;
    
    // Yeni görsel oluştur
    $new_image = imagecreatetruecolor($target_width, $target_height);
    
    if ($file_ext == 'jpg' || $file_ext == 'jpeg') {
        $source = imagecreatefromjpeg($target_file);
    } elseif ($file_ext == 'png') {
        $source = imagecreatefrompng($target_file);
    } elseif ($file_ext == 'gif') {
        $source = imagecreatefromgif($target_file);
    }
    
    // Görseli kırp ve yeniden boyutlandır
    $source_aspect = $width / $height;
    $target_aspect = $target_width / $target_height;
    
    if ($source_aspect > $target_aspect) {
        // Kaynak görsel daha geniş
        $temp_height = $height;
        $temp_width = $height * $target_aspect;
        $src_x = ($width - $temp_width) / 2;
        $src_y = 0;
    } else {
        // Kaynak görsel daha yüksek
        $temp_width = $width;
        $temp_height = $width / $target_aspect;
        $src_x = 0;
        $src_y = ($height - $temp_height) / 2;
    }
    
    imagecopyresampled($new_image, $source, 0, 0, $src_x, $src_y, $target_width, $target_height, $temp_width, $temp_height);
    
    if ($file_ext == 'jpg' || $file_ext == 'jpeg') {
        imagejpeg($new_image, $target_file, 85);
    } elseif ($file_ext == 'png') {
        imagepng($new_image, $target_file, 8);
    } elseif ($file_ext == 'gif') {
        imagegif($new_image, $target_file);
    }
    
    imagedestroy($source);
    imagedestroy($new_image);
    
    echo json_encode(['location' => 'assets/images/blog/' . $new_file_name]);
} else {
    echo json_encode(['error' => 'Upload failed']);
} 