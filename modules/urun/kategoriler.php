<?php
require_once '../../includes/config.php';
checkLogin();

header('Content-Type: application/json');

try {
    $aranan = isset($_GET['q']) ? $_GET['q'] : '';
    $sql = "SELECT * FROM kategoriler WHERE ad LIKE :aranan ORDER BY ad ASC";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['aranan' => '%' . $aranan . '%']);
    $kategoriler = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($kategoriler);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
} 