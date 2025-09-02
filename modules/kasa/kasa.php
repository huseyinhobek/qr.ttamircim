<?php
// Önce gerekli dosyaları dahil et
require_once '../../includes/config.php';  // Veritabanı bağlantısı
require_once '../../includes/functions.php';  // Yardımcı fonksiyonlar
require_once '../../includes/auth.php';  // Session ve yetkilendirme

// Session kontrolü
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit;
}

$sayfa_basligi = "Kasa Hareketleri";
require_once '../../includes/header.php';
require_once 'kategoriler.php';
checkLogin();

// Filtreleme için değişkenler
$baslangic = !empty($_GET['baslangic']) ? $_GET['baslangic'] : date('Y-m-01');
$bitis = !empty($_GET['bitis']) ? $_GET['bitis'] : date('Y-m-d');
$secili_kategori = isset($_GET['kategori']) && trim($_GET['kategori']) !== '' ? trim($_GET['kategori']) : '';

// Tarihleri doğru formata çevir
$baslangic_timestamp = strtotime($baslangic);
$bitis_timestamp = strtotime($bitis);

if ($baslangic_timestamp === false || $bitis_timestamp === false) {
    $baslangic = date('Y-m-01');
    $bitis = date('Y-m-d');
}

// Kategorileri getir
$kategoriler = KASA_KATEGORI;
$referans_tipler = KASA_REFERANS;

// SQL sorgusu
$sql = "SELECT kh.*, p.ad_soyad as personel_adi 
        FROM kasa_hareketleri kh
        LEFT JOIN personel p ON kh.personel_id = p.id
        WHERE DATE(kh.tarih) BETWEEN ? AND ?";

$params = [$baslangic . ' 00:00:00', $bitis . ' 23:59:59'];

// Kategori filtresi ekle
if ($secili_kategori !== '') {
    $sql .= " AND kh.kategori = ?";
    $params[] = $secili_kategori;
}

$sql .= " ORDER BY kh.tarih DESC";

try {
    // Hareketleri getir
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $hareketler = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Servis referanslarını getir
    $servis_ids = [];
    foreach ($hareketler as $hareket) {
        if ($hareket['referans_tip'] == 'SERVIS' && !empty($hareket['referans_id'])) {
            $servis_ids[] = $hareket['referans_id'];
        }
    }
    
    $servis_detaylari = [];
    if (!empty($servis_ids)) {
        $servis_ids_str = implode(',', $servis_ids);
        $servis_sql = "SELECT s.id, s.tt_no, s.marka, s.model, s.ariza, m.ad_soyad as musteri_adi 
                       FROM servis_kayitlari s
                       LEFT JOIN musteriler m ON s.musteri_id = m.id
                       WHERE s.id IN ($servis_ids_str)";
        
        $servis_stmt = $conn->query($servis_sql);
        $servis_kayitlari = $servis_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($servis_kayitlari as $servis) {
            $servis_detaylari[$servis['id']] = $servis;
        }
    }
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Veritabanı hatası: " . $e->getMessage() . "</div>";
}

// Özet bilgileri hesapla
$ozet_sql = "SELECT 
    SUM(CASE WHEN tip = 'GELIR' THEN tutar ELSE 0 END) as toplam_gelir,
    SUM(CASE WHEN tip = 'GIDER' THEN tutar ELSE 0 END) as toplam_gider
    FROM kasa_hareketleri kh
    WHERE DATE(kh.tarih) BETWEEN ? AND ?";

if (!empty($secili_kategori)) {
    $ozet_sql .= " AND kh.kategori = ?";
}

try {
    $stmt = $conn->prepare($ozet_sql);
    $stmt->execute($params);
    $ozet = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Özet SQL Hatası: " . $e->getMessage());
}

// Debug: Form değerlerini kontrol et
error_log("GET parametreleri: " . print_r($_GET, true));
?>

<!-- Filtre Formu -->
<div class="card mb-4">
    <div class="card-header">
        <form method="GET" class="row g-3" id="filterForm">
            <div class="col-md-3">
                <label class="form-label">Başlangıç Tarihi</label>
                <input type="date" name="baslangic" class="form-control" value="<?php echo $baslangic; ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Bitiş Tarihi</label>
                <input type="date" name="bitis" class="form-control" value="<?php echo $bitis; ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">İşlem Türü</label>
                <select name="kategori" class="form-select">
                    <option value="">Tümü</option>
                    <?php foreach (KASA_KATEGORI as $key => $value): ?>
                    <option value="<?php echo $key; ?>" <?php echo ($secili_kategori == $key) ? 'selected' : ''; ?>>
                        <?php echo $value['ad']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2">Filtrele</button>
                <a href="kasa.php" class="btn btn-secondary">Sıfırla</a>
            </div>
        </form>
    </div>
</div>

<!-- İçerik Başlangıç -->
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <!-- Sayfa Başlığı -->
            <div class="page-title-box d-flex align-items-center justify-content-between">
                <h4 class="mb-0"><?php echo $sayfa_basligi; ?></h4>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#yeniHareketModal">
                    <i class="fas fa-plus"></i> Yeni Hareket
                </button>
            </div>

            <!-- Özet Kartları -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h5 class="card-title">Toplam Gelir</h5>
                            <p class="display-6"><?php echo number_format($ozet['toplam_gelir'] ?? 0, 2); ?> ₺</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <h5 class="card-title">Toplam Gider</h5>
                            <p class="display-6"><?php echo number_format($ozet['toplam_gider'] ?? 0, 2); ?> ₺</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <h5 class="card-title">Net Durum</h5>
                            <p class="display-6"><?php echo number_format(($ozet['toplam_gelir'] ?? 0) - ($ozet['toplam_gider'] ?? 0), 2); ?> ₺</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Hareket Listesi -->
            <div class="card">
                <div class="card-body">
                    <?php if (empty($hareketler)): ?>
                        <div class="alert alert-info">
                            Seçilen kriterlere uygun hareket bulunamadı.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Tarih</th>
                                        <th>Tip</th>
                                        <th>Kategori</th>
                                        <th>Açıklama</th>
                                        <th>Tutar</th>
                                        <th>Personel</th>
                                        <th>İşlemler</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($hareketler as $hareket): ?>
                                        <tr>
                                            <td><?php echo date('d.m.Y H:i', strtotime($hareket['tarih'])); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $hareket['tip'] == 'GELIR' ? 'success' : 'danger'; ?>">
                                                    <?php echo $hareket['tip'] == 'GELIR' ? 'GELİR' : 'GİDER'; ?>
                                                </span>
                                            </td>
                                            <td><?php echo KASA_KATEGORI[$hareket['kategori']]['ad'] ?? $hareket['kategori']; ?></td>
                                            <td>
                                            <?php 
                                        // Servis ödemeleri için detaylı açıklama göster
                                        if ($hareket['referans_tip'] == 'SERVIS' && !empty($hareket['referans_id']) && isset($servis_detaylari[$hareket['referans_id']])) {
                                            $servis = $servis_detaylari[$hareket['referans_id']];
                                            echo sprintf(
                                                '<strong>%s</strong> - %s %s - %s %s',
                                                $servis['tt_no'],
                                                $servis['musteri_adi'],
                                                $servis['marka'],
                                                $servis['model'],
                                                $servis['ariza']
                                            );
                                        } else {
                                            // Manuel eklenen işlemler için açıklamayı göster
                                            echo !empty($hareket['aciklama']) ? h($hareket['aciklama']) : '-';
                                        }
                                        ?>
                                            </td>
                                            <td class="text-<?php echo $hareket['tip'] == 'GELIR' ? 'success' : 'danger'; ?>">
                                                <?php echo number_format($hareket['tutar'], 2); ?> ₺
                                            </td>
                                            <td><?php echo htmlspecialchars($hareket['personel_adi']); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-info" onclick="fisYazdir(<?php echo $hareket['id']; ?>)">
                                                    <i class="fas fa-print"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger" onclick="hareketSil(<?php echo $hareket['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- İçerik Bitiş -->

<!-- Modallar -->
<!-- Yeni Hareket Modal -->
<div class="modal fade" id="yeniHareketModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Yeni Kasa Hareketi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="yeniHareketForm">
                    <div class="mb-3">
                        <label class="form-label">Hareket Tipi *</label>
                        <select name="tip" class="form-select" required onchange="tipDegistiModal(this)">
                            <option value="GELIR">Gelir (+)</option>
                            <option value="GIDER">Gider (-)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori *</label>
                        <select name="kategori" class="form-select" required>
                            <?php foreach (KASA_KATEGORI as $key => $value): ?>
                            <option value="<?php echo $key; ?>" data-tip="<?php echo $value['tip']; ?>">
                                <?php echo $value['ad']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tutar *</label>
                        <input type="number" name="tutar" class="form-control" required step="0.01" min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Açıklama</label>
                        <textarea name="aciklama" class="form-control" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
                <button type="button" class="btn btn-primary" onclick="hareketKaydet()">Kaydet</button>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
// Yeni hareket modalında kategori filtreleme
function tipDegistiModal(select) {
    const tip = select.value;
    const modal = select.closest('.modal');
    const kategoriSelect = modal.querySelector('[name="kategori"]');
    const options = kategoriSelect.querySelectorAll('option');
    
    options.forEach(option => {
        const kategoriTip = option.dataset.tip;
        option.style.display = (kategoriTip === tip || kategoriTip === 'HEPSI') ? '' : 'none';
    });
    
    // İlk görünür opsiyonu seç
    const ilkGorunurOpsiyon = Array.from(options).find(opt => 
        opt.style.display !== 'none'
    );
    if (ilkGorunurOpsiyon) {
        ilkGorunurOpsiyon.selected = true;
    }
}

// Yeni hareket kaydet
function hareketKaydet() {
    const form = document.getElementById('yeniHareketForm');
    const formData = new FormData(form);
    
    fetch('hareket-kaydet.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            location.reload();
        } else {
            alert('Hata: ' + data.error);
        }
    });
}

// Hareket sil
function hareketSil(id) {
    if (!confirm('Bu hareketi silmek istediğinize emin misiniz?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('id', id);
    
    fetch('hareket-sil.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            location.reload();
        } else {
            alert('Hata: ' + data.error);
        }
    });
}

// Fiş yazdır
function fisYazdir(id) {
    window.open('fis.php?id=' + id, '_blank');
}

// Sayfa yüklendiğinde sadece modal içindeki kategori filtrelemesini aktifleştir
document.addEventListener('DOMContentLoaded', function() {
    const modalTipSelect = document.querySelector('#yeniHareketModal [name="tip"]');
    if (modalTipSelect) {
        tipDegistiModal(modalTipSelect);
    }
});

// Yeni sekmede açılma sorununu çözmek için
document.getElementById('filterForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const queryString = new URLSearchParams(formData).toString();
    window.location.href = 'kasa.php?' + queryString;
});
</script>

<?php require_once '../../includes/footer.php'; ?> 