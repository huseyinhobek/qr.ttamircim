<?php
require_once '../../includes/config.php';
checkLogin();

if (!isset($_GET['id'])) {
    exit('ID parametresi gerekli');
}

$id = intval($_GET['id']);

// Servis kaydını getir
$stmt = $conn->prepare("SELECT s.*, 
                       m.ad_soyad as musteri_adi, 
                       m.telefon as musteri_telefon,
                       p.ad_soyad as personel_adi
                       FROM servis_kayitlari s
                       LEFT JOIN musteriler m ON s.musteri_id = m.id
                       LEFT JOIN personel p ON s.personel_id = p.id
                       WHERE s.id = ?");
$stmt->execute([$id]);
$kayit = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$kayit) {
    exit('Kayıt bulunamadı');
}

// POST işlemi - Servis güncelleme
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $conn->beginTransaction();

        // Teslim edildi durumunda borç kontrolü
        if ($_POST['durum'] == 'TESLIM_EDILDI') {
            $toplamUcret = floatval($_POST['ucret']);
            $mevcutOdeme = floatval($kayit['on_odeme']);
            $yeniOdeme = floatval($_POST['yeni_odeme'] ?? 0);
            $kalanBorc = $toplamUcret - ($mevcutOdeme + $yeniOdeme);

            if ($kalanBorc > 0 && empty($_POST['veresiye'])) {
                throw new Exception("Kalan {$kalanBorc} ₺ ödenmedi. Veresiye seçeneğini işaretleyin veya ödemeyi tamamlayın.");
            }

            // Veresiye kaydı oluştur
            if ($kalanBorc > 0 && !empty($_POST['veresiye'])) {
                if (empty($_POST['vade_tarihi'])) {
                    throw new Exception("Veresiye için vade tarihi seçilmedi!");
                }

                $sql = "INSERT INTO veresiye (
                    musteri_id, tutar, vade_tarihi, aciklama, 
                    referans_tip, referans_id, kayit_tarihi, durum
                ) VALUES (?, ?, ?, ?, ?, ?, NOW(), 'ODENMEDI')";
                
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    $kayit['musteri_id'],
                    $kalanBorc,
                    $_POST['vade_tarihi'],
                    'Servis bedeli (TT No: ' . $kayit['tt_no'] . ')',
                    'SERVIS',
                    $id
                ]);
            }
        }

        // Servis kaydını güncelle - tahmini_ucret ve ucret alanlarını birlikte güncelle
        $sql = "UPDATE servis_kayitlari SET 
            durum = :durum,
            ucret = :ucret,
            tahmini_ucret = :ucret,
            yapilan_islem = CASE 
                WHEN :yeni_islem != '' 
                THEN CONCAT(:tarih, ' - ', :yeni_islem, '\n-------------------\n', COALESCE(yapilan_islem, ''))
                ELSE yapilan_islem 
            END,
            guncelleme_tarihi = NOW()
            WHERE id = :id";
        
        $params = [
            ':durum' => $_POST['durum'],
            ':ucret' => floatval($_POST['ucret']),
            ':yeni_islem' => $_POST['yeni_islem'] ?? '',
            ':tarih' => date('d.m.Y H:i'),
            ':id' => $id
        ];
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);

        // Yeni ödeme varsa ekle
        if (!empty($_POST['yeni_odeme']) && floatval($_POST['yeni_odeme']) > 0) {
            // Kasa hareketi ekle
            $sql = "INSERT INTO kasa_hareketleri (
                tip, kategori, tutar, aciklama, referans_id, referans_tip, personel_id
            ) VALUES ('GELIR', 'SERVIS', :tutar, :aciklama, :referans_id, 'SERVIS', :personel_id)";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':tutar' => floatval($_POST['yeni_odeme']),
                ':aciklama' => sprintf('Servis ödemesi (TT No: %s) - %s - %s %s - %s', 
                    $kayit['tt_no'],
                    $kayit['musteri_adi'],
                    $kayit['marka'],
                    $kayit['model'],
                    $kayit['ariza']
                ),
                ':referans_id' => $id,
                ':personel_id' => $_SESSION['user_id']
            ]);

            // Ön ödemeyi güncelle
            $sql = "UPDATE servis_kayitlari SET 
                on_odeme = COALESCE(on_odeme, 0) + :yeni_odeme 
                WHERE id = :id";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':yeni_odeme' => floatval($_POST['yeni_odeme']),
                ':id' => $id
            ]);
        }

        $conn->commit();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Servis kaydı güncellendi']);
        exit;

    } catch(Exception $e) {
        $conn->rollBack();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// Null değerler için varsayılan değerler ata
$kayit = array_merge([
    'tt_no' => '',
    'musteri_adi' => 'Bilinmiyor',
    'musteri_telefon' => '-',
    'marka' => '',
    'model' => '',
    'ariza' => '',
    'tahmini_ucret' => 0,
    'on_odeme' => 0,
    'ucret' => 0,
    'yapilan_islem' => '',
    'notlar' => '',
    'durum' => 'BEKLEMEDE',
    'kayit_tarihi' => date('Y-m-d H:i:s'),
    'guncelleme_tarihi' => date('Y-m-d H:i:s'),
    'teslim_tarihi' => null,
    'personel_adi' => 'Atanmadı'
], $kayit);
?>

<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="card-title mb-0">Servis Detayları - <?php echo h($kayit['tt_no']); ?></h5>
            <span class="badge bg-<?php 
                echo $kayit['durum'] == 'BEKLEMEDE' ? 'warning' : 
                    ($kayit['durum'] == 'ISLEMDE' ? 'info' : 
                    ($kayit['durum'] == 'TAMAMLANDI' ? 'success' : 
                    ($kayit['durum'] == 'TESLIM_EDILDI' ? 'primary' :
                    ($kayit['durum'] == 'IADE_EDILECEK' ? 'danger' :
                    ($kayit['durum'] == 'IADE_EDILDI' ? 'dark' : 'secondary'))))); 
            ?>"><?php echo $kayit['durum']; ?></span>
        </div>

        <!-- Müşteri ve Cihaz Bilgileri -->
        <div class="row mb-3">
            <div class="col-md-6">
                <h6>Müşteri Bilgileri</h6>
                <p class="mb-1"><strong>Ad Soyad:</strong> <?php echo h($kayit['musteri_adi']); ?></p>
                <p class="mb-1"><strong>Telefon:</strong> <?php echo h($kayit['musteri_telefon']); ?></p>
                <button type="button" class="btn btn-sm btn-info" onclick="musteriDetayModalAc(<?php echo $kayit['musteri_id']; ?>, <?php echo $id; ?>)">
                    <i class="fas fa-user"></i> Müşteri Detayı
                </button>
            </div>
            <div class="col-md-6">
                <h6>Cihaz Bilgileri</h6>
                <p class="mb-1"><strong>Marka/Model:</strong> <?php echo h($kayit['marka'] . ' / ' . $kayit['model']); ?></p>
                <p class="mb-1"><strong>Arıza:</strong> <?php echo h($kayit['ariza']); ?></p>
            </div>
        </div>

        <form method="POST" id="servisDetayForm">
            <input type="hidden" name="tt_no" value="<?php echo $kayit['tt_no']; ?>">
            <input type="hidden" name="musteri_id" value="<?php echo $kayit['musteri_id']; ?>">
            
            <!-- Ücret Bilgileri -->
            <div class="alert alert-info mb-3">
                <div class="row align-items-center">
                    <div class="col-md-4">
                        <label class="form-label">Toplam Ücret *</label>
                        <input type="number" name="ucret" class="form-control" step="0.01" min="0" 
                               value="<?php echo $kayit['ucret'] > 0 ? $kayit['ucret'] : $kayit['tahmini_ucret']; ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Ödenen</label>
                        <input type="text" class="form-control" value="<?php echo number_format($kayit['on_odeme'], 2); ?> ₺" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Yeni Ödeme</label>
                        <input type="number" name="yeni_odeme" class="form-control" step="0.01" min="0" value="0">
                    </div>
                </div>
            </div>

            <!-- Durum ve İşlem -->
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Durum *</label>
                    <select name="durum" class="form-select" required>
                        <option value="BEKLEMEDE" <?php echo $kayit['durum'] == 'BEKLEMEDE' ? 'selected' : ''; ?>>Beklemede</option>
                        <option value="ISLEMDE" <?php echo $kayit['durum'] == 'ISLEMDE' ? 'selected' : ''; ?>>İşlemde</option>
                        <option value="TAMAMLANDI" <?php echo $kayit['durum'] == 'TAMAMLANDI' ? 'selected' : ''; ?>>Tamamlandı</option>
                        <option value="TESLIM_EDILDI" <?php echo $kayit['durum'] == 'TESLIM_EDILDI' ? 'selected' : ''; ?>>Teslim Edildi</option>
                        <option value="IADE_EDILECEK" <?php echo $kayit['durum'] == 'IADE_EDILECEK' ? 'selected' : ''; ?>>İade Edilecek</option>
                        <option value="IADE_EDILDI" <?php echo $kayit['durum'] == 'IADE_EDILDI' ? 'selected' : ''; ?>>İade Edildi</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Yeni İşlem Notu</label>
                    <textarea name="yeni_islem" class="form-control" rows="3"></textarea>
                </div>
            </div>

            <!-- Yapılan İşlemler Geçmişi -->
            <?php if (!empty($kayit['yapilan_islem'])): ?>
            <div class="mb-3">
                <h6>Yapılan İşlemler</h6>
                <div class="border rounded p-2 bg-light">
                    <?php echo nl2br(h($kayit['yapilan_islem'])); ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Veresiye Seçeneği -->
            <div id="veresiyeAlani" class="mb-3">
                <div class="alert alert-warning">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-check">
                                <input type="checkbox" name="veresiye" value="1" class="form-check-input" id="veresiyeCheck">
                                <label class="form-check-label" for="veresiyeCheck">
                                    <strong>Veresiye Teslim</strong>
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6" id="vadeTarihiAlani">
                            <label class="form-label">Vade Tarihi *</label>
                            <input type="date" name="vade_tarihi" class="form-control">
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-end mt-3">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
                <button type="submit" class="btn btn-primary">Güncelle</button>
            </div>
        </form>
    </div>
</div>

<script>
// Durum değişikliğini kontrol et
document.querySelector('select[name="durum"]').addEventListener('change', function() {
    const durum = this.value;
    const toplamUcret = parseFloat(document.querySelector('input[name="ucret"]').value) || 0;
    const odemeler = parseFloat(document.querySelector('input[readonly]').value.replace('₺', '').trim()) || 0;
    const yeniOdeme = parseFloat(document.querySelector('input[name="yeni_odeme"]').value) || 0;
    const kalanBorc = toplamUcret - (odemeler + yeniOdeme);

    // Veresiye alanını göster/gizle
    document.getElementById('veresiyeAlani').style.display = 
        (durum === 'TESLIM_EDILDI' && kalanBorc > 0) ? 'block' : 'none';

    // Teslim edildi seçildiğinde ve kalan borç varsa
    if (durum === 'TESLIM_EDILDI' && kalanBorc > 0) {
        alert(`Kalan ${kalanBorc.toFixed(2)} ₺ borç var. Veresiye seçeneğini işaretleyin veya ödemeyi tamamlayın.`);
        
        // Varsayılan vade tarihi olarak 1 ay sonrasını ayarla
        const birAySonra = new Date();
        birAySonra.setMonth(birAySonra.getMonth() + 1);
        document.querySelector('input[name="vade_tarihi"]').value = birAySonra.toISOString().split('T')[0];
    }
});

// Yeni ödeme değiştiğinde kalan borcu kontrol et
document.querySelector('input[name="yeni_odeme"]').addEventListener('input', function() {
    const durum = document.querySelector('select[name="durum"]').value;
    if (durum === 'TESLIM_EDILDI') {
        const toplamUcret = parseFloat(document.querySelector('input[name="ucret"]').value) || 0;
        const odemeler = parseFloat(document.querySelector('input[readonly]').value.replace('₺', '').trim()) || 0;
        const yeniOdeme = parseFloat(this.value) || 0;
        const kalanBorc = toplamUcret - (odemeler + yeniOdeme);

        // Veresiye alanını göster/gizle
        document.getElementById('veresiyeAlani').style.display = kalanBorc > 0 ? 'block' : 'none';
    }
});

// Veresiye checkbox değiştiğinde vade tarihi alanını göster/gizle
document.getElementById('veresiyeCheck').addEventListener('change', function() {
    document.getElementById('vadeTarihiAlani').style.display = 
        this.checked ? 'block' : 'none';
});

// Form gönderilmeden önce kontrol
document.getElementById('servisDetayForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const durum = document.querySelector('select[name="durum"]').value;
    if (durum === 'TESLIM_EDILDI') {
        const toplamUcret = parseFloat(document.querySelector('input[name="ucret"]').value) || 0;
        const odemeler = parseFloat(document.querySelector('input[readonly]').value.replace('₺', '').trim()) || 0;
        const yeniOdeme = parseFloat(document.querySelector('input[name="yeni_odeme"]').value) || 0;
        const kalanBorc = toplamUcret - (odemeler + yeniOdeme);

        if (kalanBorc > 0) {
            const veresiyeCheck = document.getElementById('veresiyeCheck');
            if (!veresiyeCheck.checked) {
                alert(`Kalan ${kalanBorc.toFixed(2)} ₺ ödenmedi. Veresiye seçeneğini işaretleyin veya ödemeyi tamamlayın.`);
                return;
            }

            const vadeTarihi = document.querySelector('input[name="vade_tarihi"]').value;
            if (!vadeTarihi) {
                alert('Veresiye için vade tarihi seçilmedi!');
                return;
            }
        }
    }

    // Form verilerini gönder
    try {
        const formData = new FormData(this);
        const response = await fetch('servis-detay.php?id=' + <?php echo $id; ?>, {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        if (data.success) {
            alert(data.message);
            window.location.reload();
        } else {
            alert('Hata: ' + data.error);
        }
    } catch (error) {
        alert('Bir hata oluştu: ' + error.message);
    }
});

function musteriDetayModalAc(id, servisId) {
    // Mevcut servis detay modalını kapat
    const servisDetayModal = bootstrap.Modal.getInstance(document.getElementById('servisDetayModal'));
    if (servisDetayModal) {
        servisDetayModal.hide();
    }
    
    // Müşteri detay modalını aç
    fetch(`../musteri/musteri-detay.php?id=${id}`)
        .then(response => response.text())
        .then(html => {
            // Modal oluştur
            let modal = document.createElement('div');
            modal.className = 'modal fade';
            modal.id = 'musteriDetayModal';
            modal.innerHTML = `
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Müşteri Detayı</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            ${html}
                        </div>
                    </div>
                </div>
            `;
            
            // Modalı sayfaya ekle
            document.body.appendChild(modal);
            
            // Modalı göster
            new bootstrap.Modal(modal).show();
            
            // Modal kapandığında DOM'dan kaldır ve servis detay modalını tekrar aç
            modal.addEventListener('hidden.bs.modal', function() {
                document.body.removeChild(modal);
                // Servis detay modalını tekrar aç
                servisDetay(servisId);
            });
        });
}
</script> 