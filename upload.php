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

$upload_dir = '../assets/images/blog/content/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$new_file_name = uniqid() . '.' . $file_ext;
$target_file = $upload_dir . $new_file_name;

if (move_uploaded_file($file['tmp_name'], $target_file)) {
    // Görsel boyutlarını kontrol et ve optimize et
    list($width, $height) = getimagesize($target_file);
    
    if ($width > 800) {
        // Görseli yeniden boyutlandır
        $new_width = 800;
        $new_height = floor($height * ($new_width / $width));
        
        $new_image = imagecreatetruecolor($new_width, $new_height);
        
        if ($file_ext == 'jpg' || $file_ext == 'jpeg') {
            $source = imagecreatefromjpeg($target_file);
        } elseif ($file_ext == 'png') {
            $source = imagecreatefrompng($target_file);
        } elseif ($file_ext == 'gif') {
            $source = imagecreatefromgif($target_file);
        }
        
        imagecopyresampled($new_image, $source, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
        
        if ($file_ext == 'jpg' || $file_ext == 'jpeg') {
            imagejpeg($new_image, $target_file, 85);
        } elseif ($file_ext == 'png') {
            imagepng($new_image, $target_file, 8);
        } elseif ($file_ext == 'gif') {
            imagegif($new_image, $target_file);
        }
        
        imagedestroy($source);
        imagedestroy($new_image);
    }
    
    echo json_encode(['location' => 'assets/images/blog/content/' . $new_file_name]);
} else {
    echo json_encode(['error' => 'Upload failed']);
} 