<?php
require_once 'config.php';

/**
 * Kullanıcı girişi kontrolü
 */
function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /login.php');
        exit;
    }
}

/**
 * Admin yetkisi kontrolü
 */
function checkAdmin() {
    if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin_personel') {
        header('Location: /index.php');
        exit;
    }
}

/**
 * Kullanıcı girişi
 */
function loginUser($email, $password) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("SELECT * FROM personel WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['ad_soyad'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_type'] = $user['yetki'];
            return true;
        }
        
        return false;
    } catch (PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        return false;
    }
}

/**
 * Kullanıcı çıkışı
 */
function logoutUser() {
    session_destroy();
    header('Location: /login.php');
    exit;
}

/**
 * Şifre değiştirme
 */
function changePassword($user_id, $old_password, $new_password) {
    global $conn;
    
    try {
        // Eski şifreyi kontrol et
        $stmt = $conn->prepare("SELECT password FROM personel WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user || !password_verify($old_password, $user['password'])) {
            return false;
        }
        
        // Yeni şifreyi güncelle
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE personel SET password = ? WHERE id = ?");
        $stmt->execute([$hashed_password, $user_id]);
        
        return true;
    } catch (PDOException $e) {
        error_log("Password change error: " . $e->getMessage());
        return false;
    }
}

/**
 * Kullanıcı yetkisini kontrol et
 */
function hasPermission($required_type) {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === $required_type;
}

/**
 * CSRF token oluştur
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF token doğrula
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
?> 