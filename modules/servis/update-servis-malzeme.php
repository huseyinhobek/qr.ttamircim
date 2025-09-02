<?php
require_once '../../includes/config.php';
checkLogin();

// Sadece yöneticiler erişebilir
if ($_SESSION['user_type'] != 'admin_personel') {
    exit('Yetkisiz erişim');
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    exit(json_encode(['success' => false, 'error' => 'Geçersiz istek']));
}

if (!isset($_POST['kayit_id']) || !isset($_POST['malzeme_id'])) {
    exit(json_encode(['success' => false, 'error' => 'Eksik parametre']));
}

$kayit_id = intval($_POST['kayit_id']);
$malzeme_id = $_POST['malzeme_id'] ? intval($_POST['malzeme_id']) : null;

try {
    $stmt = $conn->prepare("UPDATE servis_kayitlari SET malzeme_id = ? WHERE id = ?");
    $stmt->execute([$malzeme_id, $kayit_id]);
    
    echo json_encode(['success' => true]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?> 