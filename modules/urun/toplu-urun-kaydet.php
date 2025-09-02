<?php
require_once '../../includes/config.php';
checkLogin();

header('Content-Type: application/json');

try {
    if (!isset($_FILES['csv_dosya'])) {
        throw new Exception('CSV dosyası yüklenmedi');
    }

    $dosya = $_FILES['csv_dosya'];
    if ($dosya['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Dosya yükleme hatası: ' . $dosya['error']);
    }

    // CSV dosyasını oku
    $handle = fopen($dosya['tmp_name'], "r");
    if ($handle === FALSE) {
        throw new Exception('Dosya okunamadı');
    }

    // Başlık satırını oku
    $basliklar = fgetcsv($handle);
    if ($basliklar === FALSE) {
        throw new Exception('CSV dosyası boş');
    }

    // Başlıkları kontrol et ve eşleştir
    // Türkçe karakterleri düzelt ve küçük harfe çevir
    $basliklar = array_map(function($baslik) {
        $baslik = mb_strtolower($baslik, 'UTF-8');
        $baslik = str_replace(['ı', 'ğ', 'ü', 'ş', 'ö', 'ç', 'İ', 'Ğ', 'Ü', 'Ş', 'Ö', 'Ç'], 
                             ['i', 'g', 'u', 's', 'o', 'c', 'i', 'g', 'u', 's', 'o', 'c'], $baslik);
        return trim($baslik);
    }, $basliklar);
    
    // Debug için başlıkları yazdır
    error_log("CSV Başlıkları: " . implode(", ", $basliklar));
    
    // Olası başlık varyasyonları
    $baslik_eslestirme = [
        'barkod' => ['barkod'],
        'stok no' => ['stok no', 'stokno', 'stok_no'],
        'urun adi' => ['urun adi', 'urun_adi', 'urun', 'ad', 'urun adi', 'urun adı', 'ürün adı', 'ürün adi', 'ürün', 'ürün adı'],
        'marka' => ['marka'],
        'model' => ['model'],
        'stok adedi' => ['stok adedi', 'stokadedi', 'stok_adedi', 'stok', 'adedi', 'adet'],
        'alis fiyati' => ['alis fiyati', 'alis_fiyati', 'alis', 'alis fiyat', 'alış fiyatı', 'alış fiyati', 'alış', 'alış fiyat'],
        'satis fiyati' => ['satis fiyati', 'satis_fiyati', 'satis', 'satis fiyat', 'satış fiyatı', 'satış fiyati', 'satış', 'satış fiyat']
    ];
    
    // Sütun indekslerini bul
    $sutunlar = [];
    foreach ($baslik_eslestirme as $beklenen => $varyasyonlar) {
        $bulundu = false;
        foreach ($varyasyonlar as $varyasyon) {
            $index = array_search($varyasyon, $basliklar);
            if ($index !== false) {
                $sutunlar[$beklenen] = $index;
                $bulundu = true;
                break;
            }
        }
        if (!$bulundu) {
            throw new Exception("CSV dosyasında '$beklenen' sütunu bulunamadı. Olası varyasyonlar: " . implode(', ', $varyasyonlar));
        }
    }

    // Verileri işle
    $basarili = 0;
    $hatali = 0;
    $hatalar = [];

    while (($row = fgetcsv($handle)) !== FALSE) {
        // Boş satırları atla
        if (empty(array_filter($row))) {
            continue;
        }

        try {
            // Verileri hazırla
            $barkod = trim($row[$sutunlar['barkod']] ?? '');
            $stok_no = trim($row[$sutunlar['stok no']] ?? '');
            $ad = trim($row[$sutunlar['urun adi']] ?? '');
            $marka = trim($row[$sutunlar['marka']] ?? '');
            $model = trim($row[$sutunlar['model']] ?? '');
            $stok_adedi = intval($row[$sutunlar['stok adedi']] ?? 0);
            $alis_fiyati = floatval(str_replace(',', '.', $row[$sutunlar['alis fiyati']] ?? 0));
            $satis_fiyati = floatval(str_replace(',', '.', $row[$sutunlar['satis fiyati']] ?? 0));

            // Zorunlu alanları kontrol et
            if (empty($stok_no) || empty($ad)) {
                throw new Exception("Stok no ve ürün adı zorunludur");
            }

            // Barkod yoksa stok no'yu kullan
            if (empty($barkod)) {
                $barkod = $stok_no;
            }

            // Ürünü kaydet
            $sql = "INSERT INTO urunler (
                barkod, stok_no, ad, marka, model, 
                stok_adedi, alis_fiyati, satis_fiyati
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $barkod, $stok_no, $ad, $marka, $model,
                $stok_adedi, $alis_fiyati, $satis_fiyati
            ]);

            $basarili++;

        } catch (Exception $e) {
            $hatali++;
            $hatalar[] = "Satır " . ($basarili + $hatali) . ": " . $e->getMessage();
        }
    }

    fclose($handle);

    echo json_encode([
        'success' => true,
        'message' => "$basarili ürün başarıyla eklendi" . ($hatali > 0 ? ", $hatali ürün eklenemedi" : ""),
        'hatalar' => $hatalar
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} 