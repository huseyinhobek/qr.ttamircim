<?php
require_once '../../includes/config.php';
checkLogin();

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['ad']) || empty(trim($data['ad']))) {
        throw new Exception('Kategori adı gerekli');
    }
    
    $kategoriAdi = trim($data['ad']);
    
    // Önce bu kategorinin var olup olmadığını kontrol et
    $stmt = $conn->prepare("SELECT id FROM kategoriler WHERE ad = ?");
    $stmt->execute([$kategoriAdi]);
    $mevcut = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($mevcut) {
        echo json_encode([
            'success' => true,
            'kategori' => [
                'id' => $mevcut['id'],
                'ad' => $kategoriAdi
            ]
        ]);
        exit;
    }
    
    // Yeni kategori ekle
    $stmt = $conn->prepare("INSERT INTO kategoriler (ad) VALUES (?)");
    $stmt->execute([$kategoriAdi]);
    
    echo json_encode([
        'success' => true,
        'kategori' => [
            'id' => $conn->lastInsertId(),
            'ad' => $kategoriAdi
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} 