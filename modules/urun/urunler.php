<?php
require_once '../../includes/config.php';
checkLogin();

$where = "WHERE 1=1";
if (isset($_GET['arama']) && !empty($_GET['arama'])) {
    $arama = $_GET['arama'];
    $where .= " AND (
        barkod LIKE '%$arama%' OR 
        ad LIKE '%$arama%' OR 
        marka LIKE '%$arama%' OR 
        model LIKE '%$arama%'
    )";
}

$sql = "SELECT * FROM urunler $where ORDER BY id DESC";
$stmt = $conn->query($sql);
$urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once '../../includes/header.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/quagga@0.12.1/dist/quagga.min.js"></script>

<div class="container-fluid py-4">
    <!-- Başlık ve Butonlar -->
    <div class="mb-4">
        <h2 class="mb-3">Ürün Listesi</h2>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-dark" onclick="etiketYazdir(true)">
                <i class="fas fa-print"></i> <span class="d-none d-sm-inline">Tümünü Yazdır</span>
            </button>
            <button class="btn btn-secondary" onclick="etiketYazdir(false)">
                <i class="fas fa-print"></i> <span class="d-none d-sm-inline">Seçilenleri Yazdır</span>
            </button>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#topluUrunModal">
                <i class="fas fa-file-import"></i> <span class="d-none d-sm-inline">Toplu Ekle</span>
            </button>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#yeniUrunModal">
                <i class="fas fa-plus"></i> <span class="d-none d-sm-inline">Yeni Ürün</span>
            </button>
        </div>
    </div>

    <!-- Arama Kartı -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-12 col-md-8">
                    <input type="text" name="arama" class="form-control" 
                           placeholder="Barkod, ürün adı, marka veya model ile ara..." 
                           value="<?php echo $_GET['arama'] ?? ''; ?>">
                </div>
                <div class="col-12 col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="fas fa-search"></i> Ara
                    </button>
                    <?php if (isset($_GET['arama'])): ?>
                        <a href="urunler.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Temizle
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Ürün Tablosu -->
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th class="px-3"><input type="checkbox" id="tumunuSec"></th>
                            <th>Barkod</th>
                            <th>Ürün</th>
                            <th>Marka/Model</th>
                            <th>Stok</th>
                            <th>Alış</th>
                            <th>Satış</th>
                            <th class="text-end px-3">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($urunler as $urun): ?>
                        <tr>
                            <td class="px-3"><input type="checkbox" class="urunSec" value="<?php echo $urun['id']; ?>"></td>
                            <td class="text-nowrap"><?php echo htmlspecialchars($urun['barkod']); ?></td>
                            <td><?php echo htmlspecialchars($urun['ad']); ?></td>
                            <td>
                                <div class="text-nowrap"><?php echo htmlspecialchars($urun['marka']); ?></div>
                                <small class="text-muted"><?php echo htmlspecialchars($urun['model']); ?></small>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $urun['stok_adedi'] <= 5 ? 'danger' : 'success'; ?>">
                                    <?php echo $urun['stok_adedi']; ?> adet
                                </span>
                            </td>
                            <td class="text-nowrap"><?php echo number_format($urun['alis_fiyati'], 2); ?> ₺</td>
                            <td class="text-nowrap"><?php echo number_format($urun['satis_fiyati'], 2); ?> ₺</td>
                            <td>
                                <div class="d-flex gap-1 justify-content-end px-3">
                                    <button class="btn btn-sm btn-info" onclick="urunDetay(<?php echo $urun['id']; ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-warning" onclick="stokHareketi(<?php echo $urun['id']; ?>)">
                                        <i class="fas fa-exchange-alt"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="urunSil(<?php echo $urun['id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <button class="btn btn-sm btn-dark" onclick="stokKadarYazdir(<?php echo $urun['id']; ?>)">
                                        <i class="fas fa-print"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Yeni Ürün Modal -->
<div class="modal fade" id="yeniUrunModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Yeni Ürün Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="yeniUrunForm">
                    <div class="mb-3">
                        <label class="form-label">Barkod *</label>
                        <div class="input-group">
                            <input type="text" name="barkod" id="yeniUrunBarkod" class="form-control" required>
                            <button class="btn btn-outline-secondary" type="button" onclick="yeniUrunBarkodOku()">
                                <i class="fas fa-camera"></i>
                            </button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <div class="input-group">
                            <input type="text" id="kategoriArama" class="form-control" placeholder="Kategori ara veya yeni ekle...">
                            <input type="hidden" name="kategori_id" id="kategori_id">
                            <button class="btn btn-outline-success" type="button" onclick="yeniKategoriEkle()">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        <div id="kategoriListesi" class="list-group mt-2" style="display:none; max-height: 200px; overflow-y: auto;"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ürün Adı *</label>
                        <input type="text" name="ad" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Marka</label>
                                <input type="text" name="marka" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Model</label>
                                <input type="text" name="model" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Stok Adedi *</label>
                                <input type="number" name="stok_adedi" class="form-control" required min="0">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Alış Fiyatı *</label>
                                <input type="number" name="alis_fiyati" class="form-control" required step="0.01" min="0">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Satış Fiyatı *</label>
                                <input type="number" name="satis_fiyati" class="form-control" required step="0.01" min="0">
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
                <button type="button" class="btn btn-primary" onclick="urunKaydet()">Kaydet</button>
            </div>
        </div>
    </div>
</div>

<!-- Toplu Ürün Ekleme Modal -->
<div class="modal fade" id="topluUrunModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Toplu Ürün Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="topluUrunForm">
                    <div class="mb-3">
                        <label class="form-label">CSV Dosyası (.csv)</label>
                        <input type="file" name="csv_dosya" class="form-control" accept=".csv" required>
                        <small class="text-muted">CSV dosyası şu sütunları içermelidir: Barkod, Ürün Adı, Marka, Model, Stok Adedi, Alış Fiyatı, Satış Fiyatı</small>
                        <div class="mt-2">
                            <a href="ornek.csv" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-download"></i> Örnek CSV İndir
                            </a>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
                <button type="button" class="btn btn-primary" onclick="topluUrunKaydet()">Yükle</button>
            </div>
        </div>
    </div>
</div>

<!-- Kamera alanı -->
<div id="kamera-alani" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 9999;">
    <div id="kamera-container" style="position: relative; width: 100%; height: 100%;">
        <video id="kamera-video" style="width: 100%; height: 100%; object-fit: cover;" autoplay playsinline></video>
        <div id="interactive" class="viewport" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;"></div>
        <button type="button" class="btn btn-danger" style="position: absolute; top: 20px; right: 20px;" onclick="kameraKapat()">
            <i class="fas fa-times"></i> Kapat
                </button>
        <div style="position: absolute; bottom: 20px; left: 0; width: 100%; text-align: center; color: white;">
            Barkodu kameraya gösterin
        </div>
    </div>
</div>

<script>
// Kamera değişkenleri
let kameraAktif = false;
let isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
let kameraIzniVerildi = localStorage.getItem('kameraIzniVerildi') === 'true';

// Kamera API desteğini kontrol et
function hasGetUserMedia() {
    return !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
}

// Kamera aç
async function kameraAc() {
    console.log("Kamera açılıyor...");
    
    const kameraAlani = document.getElementById('kamera-alani');
    if (!kameraAlani) {
        console.error("Kamera alanı bulunamadı!");
        return;
    }
    
    kameraAlani.style.display = 'block';
    kameraAktif = true;
    
    try {
        if (!hasGetUserMedia()) {
            alert("Tarayıcınız kamera erişimini desteklemiyor!");
            kameraKapat();
            return;
        }

        const videoConstraints = {
            audio: false,
            video: {
                facingMode: isMobile ? {exact: "environment"} : "user",
                width: { min: 640, ideal: 1280, max: 1920 },
                height: { min: 480, ideal: 720, max: 1080 }
            }
        };

        if (kameraIzniVerildi) {
            startQuagga(videoConstraints);
        } else {
            try {
                const stream = await navigator.mediaDevices.getUserMedia(videoConstraints);
                localStorage.setItem('kameraIzniVerildi', 'true');
                kameraIzniVerildi = true;
                startQuagga(videoConstraints);
            } catch (err) {
                console.error("Kamera erişim hatası:", err);
                alert("Kamera erişim izni alınamadı.");
                kameraKapat();
            }
        }
    } catch (err) {
        console.error("Kamera açma hatası:", err);
        alert("Kamera açılırken bir hata oluştu.");
        kameraKapat();
    }
}

// QuaggaJS başlatma fonksiyonu
function startQuagga(videoConstraints) {
    Quagga.init({
        inputStream: {
            name: "Live",
            type: "LiveStream",
            target: document.querySelector("#interactive"),
            constraints: videoConstraints
        },
        locator: {
            patchSize: "medium",
            halfSample: true
        },
        numOfWorkers: navigator.hardwareConcurrency || 4,
        decoder: {
            readers: ["ean_reader", "ean_8_reader", "code_128_reader", "code_39_reader", "upc_reader", "upc_e_reader"]
        },
        locate: true
    }, function(err) {
        if (err) {
            console.error("Quagga başlatma hatası:", err);
            return;
        }
        console.log("Quagga başarıyla başlatıldı");
        Quagga.start();
    });
}

// Kamera kapat
function kameraKapat() {
    const kameraAlani = document.getElementById('kamera-alani');
    if (kameraAlani) {
        kameraAlani.style.display = 'none';
        
        const videoElement = kameraAlani.querySelector('video');
        if (videoElement && videoElement.srcObject) {
            const tracks = videoElement.srcObject.getTracks();
            tracks.forEach(track => track.stop());
            videoElement.srcObject = null;
        }
    }
    
    kameraAktif = false;
    if (typeof Quagga !== 'undefined' && Quagga) {
        try {
            Quagga.stop();
        } catch (e) {
            console.error("Quagga durdurma hatası:", e);
        }
    }
}

document.getElementById('tumunuSec').addEventListener('change', function () {
    document.querySelectorAll('.urunSec').forEach(cb => cb.checked = this.checked);
});

function etiketYazdir(tumu) {
    let ids = [];
    if (!tumu) {
        document.querySelectorAll('.urunSec:checked').forEach(el => ids.push(el.value));
        if (ids.length === 0) return alert("Lütfen yazdırmak için ürün seçin.");
    }
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'etiketler.php';
    form.target = '_blank';
    if (!tumu) {
        ids.forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = id;
            form.appendChild(input);
        });
    }
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

function stokKadarYazdir(id) {
    fetch(`urun-bilgi.php?id=${id}`)
        .then(res => res.json())
        .then(data => {
            if (!data.success) return alert("Ürün bilgisi alınamadı.");
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'etiketler.php';
            form.target = '_blank';
            for (let i = 0; i < data.urun.stok_adedi; i++) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = id;
                form.appendChild(input);
            }
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        });
}

function urunKaydet() {
    const form = document.getElementById('yeniUrunForm');
    const formData = new FormData(form);
    
    fetch('urun-kaydet.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Ürün başarıyla kaydedildi');
            location.reload();
        } else {
            alert('Hata: ' + data.error);
        }
    });
}

function topluUrunKaydet() {
    const form = document.getElementById('topluUrunForm');
    const formData = new FormData(form);
    
    fetch('toplu-urun-kaydet.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Ürünler başarıyla kaydedildi');
            location.reload();
        } else {
            alert('Hata: ' + data.error);
        }
    });
}

// Yeni ürün için barkod okuma
function yeniUrunBarkodOku() {
    if (!kameraAktif) {
        kameraAc();
        Quagga.onDetected(function(result) {
            let code = result.codeResult.code;
            document.getElementById('yeniUrunBarkod').value = code;
            kameraKapat();
        });
    } else {
        kameraKapat();
    }
}

// Kategori arama ve otomatik tamamlama
let kategoriler = [];
document.getElementById('kategoriArama').addEventListener('input', function(e) {
    const aranan = e.target.value.toLowerCase();
    const liste = document.getElementById('kategoriListesi');
    
    // Kategorileri getir
    fetch('/modules/urun/kategoriler.php?q=' + encodeURIComponent(aranan))
        .then(response => response.json())
        .then(data => {
            kategoriler = data;
            let html = '';
            
            if (kategoriler.length > 0) {
                kategoriler.forEach(kategori => {
                    html += `<a href="#" class="list-group-item list-group-item-action" 
                            onclick="kategoriSec(${kategori.id}, '${kategori.ad}')">${kategori.ad}</a>`;
                });
                liste.innerHTML = html;
                liste.style.display = 'block';
            } else {
                liste.style.display = 'none';
            }
        });
});

// Kategori seç
function kategoriSec(id, ad) {
    document.getElementById('kategoriArama').value = ad;
    document.getElementById('kategori_id').value = id;
    document.getElementById('kategoriListesi').style.display = 'none';
}

// Yeni kategori ekle
function yeniKategoriEkle() {
    const kategoriAdi = document.getElementById('kategoriArama').value.trim();
    if (!kategoriAdi) {
        alert('Lütfen kategori adı girin');
        return;
    }
    
    fetch('/modules/urun/kategori-ekle.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ ad: kategoriAdi })
    })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
            kategoriSec(data.kategori.id, data.kategori.ad);
                } else {
            alert('Kategori eklenirken bir hata oluştu: ' + data.error);
                }
            });
}
</script>

<!-- Stil Eklemeleri -->
<style>
@media (max-width: 768px) {
    .table {
        font-size: 0.875rem;
    }
    
    .btn-sm {
        padding: 0.25rem 0.5rem;
    }

    .table td, .table th {
        padding: 0.5rem;
        vertical-align: middle;
    }

    /* Mobilde yatay scroll için gölge efekti */
    .table-responsive {
        background: 
            linear-gradient(to right, white 30%, rgba(255,255,255,0)),
            linear-gradient(to right, rgba(255,255,255,0), white 70%) 0 100%,
            radial-gradient(farthest-side at 0% 50%, rgba(0,0,0,.2), rgba(0,0,0,0)),
            radial-gradient(farthest-side at 100% 50%, rgba(0,0,0,.2), rgba(0,0,0,0)) 0 100%;
        background-repeat: no-repeat;
        background-size: 40px 100%, 40px 100%, 14px 100%, 14px 100%;
        background-position: 0 0, 100% 0, 0 0, 100% 0;
        background-attachment: local, local, scroll, scroll;
    }
}

/* Genel stil iyileştirmeleri */
.btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    white-space: nowrap;
}

.table tr:last-child td {
    border-bottom: none;
}

.card {
    border-radius: 0.5rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}
</style>

<?php require_once '../../includes/footer.php'; ?> 
