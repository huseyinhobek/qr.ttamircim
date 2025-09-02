<?php
// Genel yardımcı fonksiyonlar

/**
 * Güvenli string temizleme
 */
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Tarih formatını değiştirme (d.m.Y -> Y-m-d)
 */
function convertDate($date) {
    if (empty($date)) return null;
    $date = str_replace('/', '.', $date);
    $parts = explode('.', $date);
    if (count($parts) == 3) {
        return sprintf('%04d-%02d-%02d', $parts[2], $parts[1], $parts[0]);
    }
    return null;
}

/**
 * Tarih formatını değiştirme (Y-m-d -> d.m.Y)
 */
function formatDate($date) {
    if (empty($date)) return '';
    return date('d.m.Y', strtotime($date));
}

/**
 * Para birimini formatla
 */
function formatMoney($amount) {
    return number_format($amount, 2, ',', '.');
}

/**
 * Telefon numarasını formatla
 */
function formatPhone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone) == 10) {
        return substr($phone, 0, 3) . ' ' . substr($phone, 3, 3) . ' ' . substr($phone, 6, 2) . ' ' . substr($phone, 8, 2);
    }
    return $phone;
}

/**
 * Rastgele benzersiz ID oluştur
 */
function generateUniqueId() {
    return uniqid() . bin2hex(random_bytes(8));
}

/**
 * Dosya uzantısını kontrol et
 */
function checkFileExtension($filename, $allowed_extensions) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, $allowed_extensions);
}

/**
 * Güvenli dosya adı oluştur
 */
function createSafeFilename($filename) {
    $filename = preg_replace("/[^a-zA-Z0-9.]/", "_", $filename);
    return time() . '_' . $filename;
}

/**
 * Hata mesajı oluştur
 */
function createErrorMessage($message) {
    return '<div class="alert alert-danger">' . $message . '</div>';
}

/**
 * Başarı mesajı oluştur
 */
function createSuccessMessage($message) {
    return '<div class="alert alert-success">' . $message . '</div>';
}

/**
 * Bilgi mesajı oluştur
 */
function createInfoMessage($message) {
    return '<div class="alert alert-info">' . $message . '</div>';
}

/**
 * Uyarı mesajı oluştur
 */
function createWarningMessage($message) {
    return '<div class="alert alert-warning">' . $message . '</div>';
}
?> 