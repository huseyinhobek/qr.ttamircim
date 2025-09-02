<?php
require_once '../../includes/config.php';
checkLogin();

// Hata ayıklama
ini_set('display_errors', 0);
error_reporting(E_ALL);

// JSON yanıt döneceğimizi belirtelim
header('Content-Type: application/json');

try {
    // Zorunlu alanları kontrol et
    if (empty($_POST['tip']) || empty($_POST['kategori']) || empty($_POST['tutar'])) {
        throw new Exception('Tüm alanları doldurunuz');
    }

    // Tutarı kontrol et
    $tutar = floatval($_POST['tutar']);
    if ($tutar <= 0) {
        throw new Exception('Geçersiz tutar');
    }

    // POST verilerini al
    $tip = $_POST['tip'];
    $kategori = $_POST['kategori'];
    $aciklama = $_POST['aciklama'] ?? '';

    // Referans tipini belirle
    $referans_tip = match($kategori) {
        'SERVIS'   => 'SERVIS',
        'SATIS'    => 'SATIS',
        'VERESIYE' => 'VERESIYE',
        'MAAS'     => 'PERSONEL_MAAS',
        default    => 'MANUEL'
    };

    // Session'dan personel ID al ve doğrula
    $personel_id = $_SESSION['user_id'] ?? null;

    if ($personel_id) {
        $stmt_check = $conn->prepare("SELECT COUNT(*) FROM firma_personelleri WHERE id = ?");
        $stmt_check->execute([$personel_id]);
        if ($stmt_check->fetchColumn() == 0) {
            $personel_id = null; // geçerli değilse null olarak ayarla
        }
    }

    // Kasa hareketini kaydet
    $stmt = $conn->prepare("INSERT INTO kasa_hareketleri (
        tip, 
        kategori, 
        referans_tip,
        tutar, 
        aciklama, 
        personel_id,
        tarih
    ) VALUES (?, ?, ?, ?, ?, ?, NOW())");

    $stmt->execute([
        $tip,
        $kategori,
        $referans_tip,
        $tutar,
        $aciklama,
        $personel_id
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'İşlem başarıyla kaydedildi'
    ]);

} catch(Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} catch(Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} 