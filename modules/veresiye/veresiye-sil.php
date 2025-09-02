<?php
require_once '../../includes/config.php';
checkLogin();

if (!isset($_GET['id'])) {
    exit(json_encode(['error' => 'ID parametresi gerekli']));
}

$id = intval($_GET['id']);

try {
    // Veresiye kaydını sil
    $stmt = $conn->prepare("DELETE FROM veresiye WHERE id = ?");
    $stmt->execute([$id]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Kayıt bulunamadı']);
    }
    
} catch(PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
} 