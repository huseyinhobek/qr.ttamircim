<?php
require_once '../../includes/config.php';
header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false]);
    exit;
}

$id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT * FROM urunler WHERE id = ?");
$stmt->execute([$id]);
$urun = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$urun) {
    echo json_encode(['success' => false]);
} else {
    echo json_encode(['success' => true, 'urun' => $urun]);
}
