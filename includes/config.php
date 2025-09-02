<?php
session_start();
date_default_timezone_set('Europe/Istanbul');

// Hosting'deki veritabanı bilgileri
$servername = "localhost"; // Bu genelde localhost olur hosting'de
$username = "u928588850_route";
$password = "RoutePassword-1";
$dbname = "u928588850_teknikservis";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES 'utf8'");
    $conn->exec("SET CHARACTER SET utf8");
    $conn->exec("SET COLLATION_CONNECTION = 'utf8_general_ci'");
    $conn->exec("SET time_zone = '+03:00'");

} catch(PDOException $e) {
    die("Bağlantı hatası: " . $e->getMessage());
}

// Hata gösterimi için
error_reporting(0);
ini_set('display_errors', 0);

// Oturum kontrolü
function checkLogin() {
    if (!isset($_SESSION['user_id']) && basename($_SERVER['PHP_SELF']) != 'login.php') {
        header("Location: /login.php");
        exit();
    }
}

// HTML özel karakterleri dönüştür
function h($string) {
    // NULL veya boş değer kontrolü
    if ($string === null || $string === '') {
        return '';
    }
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}
?> 