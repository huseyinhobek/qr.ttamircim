<?php
require_once '../../includes/config.php';
checkLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    exit(json_encode(['success' => false, 'error' => 'Geçersiz istek']));
}

if (!isset($_POST['kayit_id']) || !isset($_POST['personel_id'])) {
    exit(json_encode(['success' => false, 'error' => 'Eksik parametre']));
}

$kayit_id = intval($_POST['kayit_id']);
$personel_id = $_POST['personel_id'] ? intval($_POST['personel_id']) : null;

try {
    $stmt = $conn->prepare("UPDATE servis_kayitlari SET personel_id = ? WHERE id = ? AND (prim_odendi = 0 OR prim_odendi IS NULL)");
    $stmt->execute([$personel_id, $kayit_id]);
    
    echo json_encode(['success' => true]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} 