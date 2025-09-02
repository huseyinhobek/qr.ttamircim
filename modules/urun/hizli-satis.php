<?php
// Hata ayıklama
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once '../../includes/config.php';
require_once '../../includes/functions.php';
checkLogin();

// Giriş yapmış personelin ID'sini al
$personel_id = $_SESSION['user_id'] ?? null;

if (!$personel_id) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => 'Oturum bilgisi bulunamadı. Lütfen tekrar giriş yapın.'
    ]);
    exit;
}

// POST isteği gelirse (Satış Tamamlama İşlemi)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        // JSON verisini al
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        
        if (!$data) {
            throw new Exception('Geçersiz veri formatı');
        }
        
        if (empty($data['urunler']) || !is_array($data['urunler'])) {
            throw new Exception("Sepet boş veya geçersiz");
        }
        
        // Veritabanı bağlantısını kontrol et
        if (!$conn) {
            throw new Exception("Veritabanı bağlantısı kurulamadı");
        }
        
        // İşlem başlat
        $conn->beginTransaction();
        
        try {
            // Satış kaydı oluştur
            $toplam_tutar = isset($data['toplam_tutar']) ? floatval($data['toplam_tutar']) : 0;
            $tarih = date('Y-m-d H:i:s');
            
            $stmt = $conn->prepare("INSERT INTO satis_kayitlari (toplam_tutar, tarih, personel_id) VALUES (?, ?, ?)");
            if (!$stmt->execute([$toplam_tutar, $tarih, $personel_id])) {
                throw new Exception("Satış kaydı oluşturulamadı");
            }
            
            $satis_id = $conn->lastInsertId();
            
            // Satış detaylarını ekle
            foreach ($data['urunler'] as $urun) {
                $urun_id = isset($urun['id']) ? intval($urun['id']) : 0;
                $adet = isset($urun['adet']) ? intval($urun['adet']) : 0;
                $fiyat = isset($urun['fiyat']) ? floatval($urun['fiyat']) : 0;
                
                if ($urun_id <= 0 || $adet <= 0) {
                    continue; // Geçersiz ürünleri atla
                }
                
                // Satış detayı ekle
                $stmt = $conn->prepare("INSERT INTO satis_detay (satis_id, urun_id, adet, birim_fiyat) VALUES (?, ?, ?, ?)");
                if (!$stmt->execute([$satis_id, $urun_id, $adet, $fiyat])) {
                    throw new Exception("Satış detayı eklenemedi");
                }
                
                // Stok güncelleme
                $stmt = $conn->prepare("UPDATE urunler SET stok_adedi = stok_adedi - ? WHERE id = ? AND stok_adedi >= ?");
                if (!$stmt->execute([$adet, $urun_id, $adet])) {
                    throw new Exception("Stok güncellenemedi");
                }
                
                if ($stmt->rowCount() <= 0) {
                    throw new Exception("Ürün #" . $urun_id . " için yeterli stok bulunmuyor");
                }
            }
            
            // Kasa hareketine ekle
            $stmt = $conn->prepare("INSERT INTO kasa_hareketleri (
                tip, 
                kategori, 
                referans_tip,
                referans_id,
                tutar, 
                aciklama, 
                personel_id,
                tarih
            ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            
            if (!$stmt->execute([
                'GELIR',           // Hareket tipi
                'SATIS',          // Kategori
                'SATIS',          // Referans tipi
                $satis_id,        // Referans ID
                $toplam_tutar,    // Tutar
                'Hızlı satış',    // Açıklama
                $personel_id      // Personel ID
            ])) {
                throw new Exception("Kasa hareketi eklenemedi");
            }
            
            // İşlemi tamamla
            $conn->commit();
            
            echo json_encode([
                'success' => true,
                'satis_id' => $satis_id,
                'message' => 'Satış başarıyla tamamlandı'
            ]);
            
        } catch (Exception $e) {
            // Hata durumunda geri al
            $conn->rollBack();
            throw $e;
        }
        
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    exit;
}
}

// GET isteği - Modal içeriğini oluştur
try {
    // Ürünleri getir
    $stmt = $conn->query("SELECT * FROM urunler WHERE stok_adedi > 0 ORDER BY ad ASC");
    $urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
    <!-- Arama ve Barkod Alanı -->
    <div class="row mb-3">
        <div class="col-md-6 mb-2 mb-md-0">
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-search"></i></span>
                <input type="text" id="urunAra" class="form-control" placeholder="Ürün ara...">
            </div>
        </div>
        <div class="col-md-6">
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                <input type="text" id="barkodInput" class="form-control" placeholder="Barkod okut/gir...">
                <button type="button" id="kameraAcBtn" class="btn btn-primary" onclick="barkodOku()">
                    <i class="fas fa-camera"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Debug Bilgileri -->
    <div id="debug-info" class="d-none"></div>

    <div class="row">
        <!-- Ürün Listesi -->
        <div class="col-md-8 mb-3">
            <div class="table-responsive" style="max-height: 400px;">
                <table class="table table-hover" id="urunTablosu">
                    <thead>
                        <tr>
                            <th>Barkod</th>
                            <th>Ürün</th>
                            <th>Stok</th>
                            <th>Fiyat</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($urunler as $urun): ?>
                        <tr data-id="<?= $urun['id'] ?>">
                            <td data-barkod="<?= h($urun['barkod']) ?>"><?= h($urun['barkod']) ?></td>
                            <td><?= h($urun['ad']) ?></td>
                            <td><span class="badge bg-info"><?= $urun['stok_adedi'] ?></span></td>
                            <td><?= number_format($urun['satis_fiyati'], 2) ?> ₺</td>
                            <td>
                                <button type="button" class="btn btn-sm btn-success" 
                                        onclick="sepeteEkle({
                                            id: <?= $urun['id'] ?>,
                                            barkod: '<?= h($urun['barkod']) ?>',
                                            ad: '<?= h($urun['ad']) ?>',
                                            fiyat: <?= $urun['satis_fiyati'] ?>,
                                            stok_adedi: <?= $urun['stok_adedi'] ?>
                                        })">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Sepet -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Sepet</h5>
                    <span id="sepetOzet">0 ürün - 0,00 ₺</span>
                </div>
                <div class="card-body">
                    <div id="sepet">
                        <p class="text-muted mb-0">Sepet boş</p>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Toplam:</h5>
                        <h5 class="mb-0" id="toplamTutar">0,00 ₺</h5>
                    </div>
                    <button type="button" class="btn btn-success w-100 mt-3" onclick="satisiTamamla()">
                        <i class="fas fa-check me-2"></i>Satışı Tamamla
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Kamera alanı -->
    <div id="kamera-alani" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 9999;">
        <div id="kamera-container" style="position: relative; width: 100%; height: 100%;">
            <!-- Video elementi -->
            <video id="kamera-video" style="width: 100%; height: 100%; object-fit: cover;" playsinline autoplay muted></video>
            
            <!-- Quagga için interactive alan -->
            <div id="interactive" class="viewport" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;"></div>
            
            <!-- Tarama alanı göstergesi -->
            <div style="
                position: absolute;
                top: 30%;
                left: 10%;
                width: 80%;
                height: 40%;
                border: 2px solid #00ff00;
                border-radius: 10px;
                box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.5);
            "></div>
            
            <!-- Kapatma butonu -->
            <button type="button" class="btn btn-danger" style="position: absolute; top: 20px; right: 20px; z-index: 10000;" onclick="kameraKapat()">
                <i class="fas fa-times"></i> Kapat
            </button>
            
            <!-- Bilgi mesajı -->
            <div style="position: absolute; bottom: 20px; left: 0; width: 100%; text-align: center; color: white; text-shadow: 0 0 5px black;">
                Barkodu yeşil çerçevenin içine getirin
            </div>
        </div>
    </div>

    <!-- QuaggaJS kütüphanesi -->
    <script src="https://cdn.jsdelivr.net/npm/quagga@0.12.1/dist/quagga.min.js"></script>
<?php
} catch (Exception $e) {
    http_response_code(500);
    echo '<div class="alert alert-danger">Hata: ' . h($e->getMessage()) . '</div>';
}
?> 