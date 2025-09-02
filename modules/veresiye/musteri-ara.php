<?php
require_once '../../includes/config.php';
checkLogin();

header('Content-Type: application/json');

if (!isset($_GET['q']) || strlen($_GET['q']) < 3) {
    echo json_encode([]);
    exit;
}

$aranan = $_GET['q'];

$sql = "SELECT * FROM musteriler 
        WHERE ad_soyad LIKE ? OR telefon LIKE ? 
        ORDER BY ad_soyad 
        LIMIT 10";

$stmt = $conn->prepare($sql);
$stmt->execute(["%$aranan%", "%$aranan%"]);
$musteriler = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($musteriler); 