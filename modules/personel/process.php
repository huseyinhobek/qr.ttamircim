<?php
// Hata ayıklama
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Hataları log'a kaydet
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// Doğru yol için __DIR__ kullanarak ana dizine çıkalım
$root = dirname(dirname(dirname(__FILE__)));

require_once $root . '/includes/config.php';

try {
    // JSON header'ı ekle
    header('Content-Type: application/json');

    // Yetki kontrolü
    if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'admin_personel') {
        throw new Exception('Yetkisiz erişim');
    }

    // POST kontrolü
    if ($_SERVER['REQUEST_METHOD'] != 'POST') {
        throw new Exception('Geçersiz istek');
    }

    // Action kontrolü
    if (!isset($_POST['action'])) {
        throw new Exception('İşlem belirtilmedi');
    }

    if ($_POST['action'] == 'maasOdeme') {
        // Gerekli alanların kontrolü
        if (!isset($_POST['personel_id']) || !isset($_POST['tutar'])) {
            throw new Exception('Eksik bilgi gönderildi');
        }

        $personel_id = intval($_POST['personel_id']);
        $tutar = floatval($_POST['tutar']);
        $aciklama = isset($_POST['aciklama']) ? trim($_POST['aciklama']) : '';

        if ($tutar <= 0) {
            throw new Exception('Geçersiz ödeme tutarı');
        }

        // Personel bilgilerini al - firma_personelleri tablosundan ve firma kontrolü ile
        $stmt = $conn->prepare("SELECT ad_soyad FROM firma_personelleri WHERE id = ? AND firma_id = ?");
        $stmt->execute([$personel_id, $_SESSION['firma_id']]);
        $personel = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$personel) {
            throw new Exception('Personel bulunamadı');
        }

        // Transaction başlat
        $conn->beginTransaction();

        try {
            // Kasa hareketine ekle
            $hareket_aciklama = $personel['ad_soyad'] . " adlı personele maaş ödemesi";
            if ($aciklama) {
                $hareket_aciklama .= " - " . $aciklama;
            }
            // Ödeme dönemini ekle
            $hareket_aciklama .= " (" . date('m/Y') . " dönemi)";

            $stmt = $conn->prepare("INSERT INTO kasa_hareketleri (
                tip,
                kategori,
                aciklama,
                referans_tip,
                referans_id,
                tutar,
                tarih,
                personel_id
            ) VALUES (
                'GIDER',
                'MAAS',
                ?,
                'PERSONEL_MAAS',
                ?,
                ?,
                NOW(),
                ?
            )");

            $stmt->execute([
                $hareket_aciklama,
                $personel_id,
                $tutar,
                $personel_id
            ]);

            $conn->commit();
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Maaş ödemesi başarıyla kaydedildi'
            ]);

        } catch (Exception $e) {
            $conn->rollBack();
            throw $e;
        }
    } else {
        throw new Exception('Geçersiz işlem');
    }

} catch (Exception $e) {
    // Hata durumunda JSON döndür
    error_log("Maaş ödeme hatası: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?> 