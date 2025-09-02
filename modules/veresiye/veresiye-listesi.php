<?php
require_once '../../includes/config.php';
checkLogin();

// Filtreleme
$where = "WHERE 1=1";
if (isset($_GET['durum']) && !empty($_GET['durum'])) {
    $where .= " AND v.durum = '" . $_GET['durum'] . "'";
}

if (isset($_GET['arama']) && !empty($_GET['arama'])) {
    $arama = $_GET['arama'];
    $where .= " AND (
        m.ad_soyad LIKE '%$arama%' OR 
        m.telefon LIKE '%$arama%' OR
        v.aciklama LIKE '%$arama%'
    )";
}

// Veresiye kayıtlarını getir
$sql = "SELECT v.*, 
        m.ad_soyad as musteri_adi,
        m.telefon as musteri_telefon,
        COALESCE(v.odenen, 0) as odenen,
        v.tutar - COALESCE(v.odenen, 0) as kalan
        FROM veresiye v
        LEFT JOIN musteriler m ON v.musteri_id = m.id
        $where
        ORDER BY v.vade_tarihi ASC";
$stmt = $conn->query($sql);
$kayitlar = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once '../../includes/header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Veresiye Listesi</h2>
        <div>
            <button type="button" class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#veresiyeEkleModal">
                <i class="fas fa-plus"></i> Veresiye Ekle
            </button>
            <button type="button" class="btn btn-success" onclick="topluTahsilat()">
                <i class="fas fa-money-bill-wave"></i> Toplu Tahsilat
            </button>
        </div>
    </div>

    <!-- Filtreler -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <input type="text" name="arama" class="form-control" 
                           placeholder="Müşteri adı, telefon veya açıklama ile ara..." 
                           value="<?php echo $_GET['arama'] ?? ''; ?>">
                </div>
                <div class="col-md-3">
                    <select name="durum" class="form-select">
                        <option value="">Tüm Durumlar</option>
                        <option value="ODENMEDI" <?php echo ($_GET['durum'] ?? '') == 'ODENMEDI' ? 'selected' : ''; ?>>Ödenmedi</option>
                        <option value="KISMI_ODEME" <?php echo ($_GET['durum'] ?? '') == 'KISMI_ODEME' ? 'selected' : ''; ?>>Kısmi Ödeme</option>
                        <option value="ODENDI" <?php echo ($_GET['durum'] ?? '') == 'ODENDI' ? 'selected' : ''; ?>>Ödendi</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary">Filtrele</button>
                    <?php if (isset($_GET['arama']) || isset($_GET['durum'])): ?>
                        <a href="veresiye-listesi.php" class="btn btn-secondary">Temizle</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Veresiye Listesi -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="tumunuSec">
                                </div>
                            </th>
                            <th>Müşteri</th>
                            <th>Tutar</th>
                            <th>Ödenen</th>
                            <th>Kalan</th>
                            <th>Vade Tarihi</th>
                            <th>Durum</th>
                            <th>Açıklama</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kayitlar as $kayit): 
                            $kalan = $kayit['tutar'] - $kayit['odenen'];
                        ?>
                        <tr>
                            <td>
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input kayit-sec" 
                                           value="<?php echo $kayit['id']; ?>"
                                           data-kalan="<?php echo $kalan; ?>">
                                </div>
                            </td>
                            <td>
                                <?php echo h($kayit['musteri_adi']); ?><br>
                                <small class="text-muted"><?php echo h($kayit['musteri_telefon']); ?></small>
                            </td>
                            <td><?php echo number_format($kayit['tutar'], 2); ?> ₺</td>
                            <td><?php echo number_format($kayit['odenen'] ?? 0, 2); ?> ₺</td>
                            <td class="fw-bold <?php echo ($kayit['kalan'] ?? $kayit['tutar']) > 0 ? 'text-danger' : 'text-success'; ?>">
                                <?php echo number_format($kayit['kalan'] ?? $kayit['tutar'], 2); ?> ₺
                            </td>
                            <td>
                                <?php 
                                $vade = strtotime($kayit['vade_tarihi']);
                                $bugun = strtotime('today');
                                $class = $vade < $bugun ? 'text-danger' : ($vade == $bugun ? 'text-warning' : 'text-success');
                                ?>
                                <span class="<?php echo $class; ?>">
                                    <?php echo date('d.m.Y', $vade); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $kayit['durum'] == 'ODENMEDI' ? 'danger' : 
                                        ($kayit['durum'] == 'KISMI_ODEME' ? 'warning' : 'success'); 
                                ?>">
                                    <?php echo $kayit['durum']; ?>
                                </span>
                            </td>
                            <td><?php echo h($kayit['aciklama']); ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-success" 
                                        onclick="tahsilatYap(<?php echo $kayit['id']; ?>, <?php echo $kalan; ?>)">
                                    <i class="fas fa-money-bill-wave"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-info" 
                                        onclick="odemelerGor(<?php echo $kayit['id']; ?>)">
                                    <i class="fas fa-list"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-primary" 
                                        onclick="whatsappGonder(<?php echo $kayit['id']; ?>)">
                                    <i class="fab fa-whatsapp"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Tahsilat Modal -->
<div class="modal fade" id="tahsilatModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tahsilat Yap</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="tahsilatForm">
                    <input type="hidden" name="veresiye_id" id="veresiye_id">
                    <div class="mb-3">
                        <label class="form-label">Tahsilat Tutarı</label>
                        <input type="number" name="tutar" class="form-control" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Açıklama</label>
                        <textarea name="aciklama" class="form-control" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-primary" onclick="tahsilatKaydet()">Kaydet</button>
            </div>
        </div>
    </div>
</div>

<!-- Veresiye Ekle Modal -->
<div class="modal fade" id="veresiyeEkleModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Veresiye Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="veresiyeEkleForm">
                    <div class="mb-3">
                        <label class="form-label">Müşteri *</label>
                        <div class="input-group">
                            <input type="text" id="musteriArama" class="form-control" placeholder="Müşteri ara..." autocomplete="off">
                            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#musteriEkleModal">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        <div id="musteriSonuclar" class="list-group mt-1 position-absolute shadow-sm" style="z-index: 1000; width: 93%; display: none;"></div>
                        <input type="hidden" id="musteri_id" name="musteri_id" required>
                        <div id="seciliMusteri" class="mt-2 d-none">
                            <span class="badge bg-primary"></span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tutar *</label>
                        <input type="number" name="tutar" class="form-control" required step="0.01" min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Vade Tarihi *</label>
                        <input type="date" name="vade_tarihi" class="form-control" required value="<?php echo date('Y-m-d', strtotime('+1 month')); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Açıklama</label>
                        <textarea name="aciklama" class="form-control" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-primary" onclick="veresiyeKaydet()">Kaydet</button>
            </div>
        </div>
    </div>
</div>

<!-- Yeni Müşteri Ekle Modal -->
<div class="modal fade" id="musteriEkleModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Yeni Müşteri Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="musteriEkleForm">
                    <div class="mb-3">
                        <label class="form-label">Ad Soyad *</label>
                        <input type="text" name="ad_soyad" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Telefon *</label>
                        <input type="text" name="telefon" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">E-posta</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Adres</label>
                        <textarea name="adres" class="form-control" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-primary" onclick="musteriKaydet()">Kaydet</button>
            </div>
        </div>
    </div>
</div>

<script>
// Tümünü seç/kaldır
document.getElementById('tumunuSec').addEventListener('change', function() {
    document.querySelectorAll('.kayit-sec').forEach(checkbox => {
        checkbox.checked = this.checked;
    });
});

// Müşteri arama fonksiyonu
let zamanlayici;
document.getElementById('musteriArama').addEventListener('input', function() {
    clearTimeout(zamanlayici);
    const aranan = this.value.trim();
    
    if (aranan.length < 3) {
        document.getElementById('musteriSonuclar').style.display = 'none';
        return;
    }
    
    zamanlayici = setTimeout(() => {
        fetch('musteri-ara.php?q=' + encodeURIComponent(aranan))
            .then(response => response.json())
            .then(data => {
                const sonuclarDiv = document.getElementById('musteriSonuclar');
                sonuclarDiv.innerHTML = '';
                
                if (data.length === 0) {
                    sonuclarDiv.innerHTML = '<div class="list-group-item">Sonuç bulunamadı</div>';
                    sonuclarDiv.style.display = 'block';
                    return;
                }
                
                data.forEach(musteri => {
                    const div = document.createElement('div');
                    div.className = 'list-group-item list-group-item-action';
                    div.innerHTML = `<b>${musteri.ad_soyad}</b> - ${musteri.telefon}`;
                    div.addEventListener('click', function() {
                        document.getElementById('musteri_id').value = musteri.id;
                        document.getElementById('musteriArama').value = musteri.ad_soyad;
                        document.getElementById('seciliMusteri').querySelector('span').textContent = 
                            `${musteri.ad_soyad} - ${musteri.telefon}`;
                        document.getElementById('seciliMusteri').classList.remove('d-none');
                        sonuclarDiv.style.display = 'none';
                    });
                    sonuclarDiv.appendChild(div);
                });
                
                sonuclarDiv.style.display = 'block';
            })
            .catch(error => console.error('Hata:', error));
    }, 300);
});

// Tıklama ile müşteri sonuçlarını gizle
document.addEventListener('click', function(e) {
    if (e.target.id !== 'musteriArama' && e.target.id !== 'musteriSonuclar') {
        document.getElementById('musteriSonuclar').style.display = 'none';
    }
});

// Veresiye kaydet
function veresiyeKaydet() {
    const form = document.getElementById('veresiyeEkleForm');
    const formData = new FormData(form);
    
    // Müşteri seçilmiş mi kontrol et
    if (!formData.get('musteri_id')) {
        alert('Lütfen bir müşteri seçin');
        return;
    }
    
    fetch('veresiye-kaydet.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Veresiye kaydı başarıyla oluşturuldu');
            window.location.reload();
        } else {
            alert('Hata: ' + data.error);
        }
    })
    .catch(error => {
        console.error('Hata:', error);
        alert('Bir hata oluştu');
    });
}

// Yeni müşteri kaydet
function musteriKaydet() {
    const form = document.getElementById('musteriEkleForm');
    const formData = new FormData(form);
    
    fetch('../musteri/musteri-kaydet.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Müşteri başarıyla kaydedildi');
            
            // Eklenen müşteriyi seç
            document.getElementById('musteri_id').value = data.id;
            document.getElementById('musteriArama').value = formData.get('ad_soyad');
            document.getElementById('seciliMusteri').querySelector('span').textContent = 
                `${formData.get('ad_soyad')} - ${formData.get('telefon')}`;
            document.getElementById('seciliMusteri').classList.remove('d-none');
            
            // Bootstrap ile modalı kapat
            bootstrap.Modal.getInstance(document.getElementById('musteriEkleModal')).hide();
        } else {
            alert('Hata: ' + data.error);
        }
    })
    .catch(error => {
        console.error('Hata:', error);
        alert('Bir hata oluştu');
    });
}

// Tahsilat yap
function tahsilatYap(id, kalan) {
    document.getElementById('veresiye_id').value = id;
    document.querySelector('input[name="tutar"]').value = kalan;
    document.querySelector('input[name="tutar"]').max = kalan;
    
    const modal = new bootstrap.Modal(document.getElementById('tahsilatModal'));
    modal.show();
}

// Tahsilat kaydet
async function tahsilatKaydet() {
    const form = document.getElementById('tahsilatForm');
    const formData = new FormData(form);
    
    try {
        const response = await fetch('tahsilat-kaydet.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Tahsilat başarıyla kaydedildi');
            window.location.reload();
        } else {
            alert('Hata: ' + data.error);
        }
    } catch (error) {
        alert('Bir hata oluştu: ' + error.message);
    }
}

// Toplu tahsilat
function topluTahsilat() {
    const seciliKayitlar = document.querySelectorAll('.kayit-sec:checked');
    
    if (seciliKayitlar.length === 0) {
        alert('Lütfen en az bir kayıt seçin');
        return;
    }
    
    let toplamKalan = 0;
    const kayitlar = [];
    
    seciliKayitlar.forEach(checkbox => {
        const kalan = parseFloat(checkbox.dataset.kalan);
        toplamKalan += kalan;
        kayitlar.push({
            id: checkbox.value,
            kalan: kalan
        });
    });
    
    const tutar = prompt(`Toplam borç: ${toplamKalan.toFixed(2)} ₺\nTahsilat tutarını girin:`);
    
    if (tutar === null) return;
    
    const tahsilatTutari = parseFloat(tutar);
    
    if (isNaN(tahsilatTutari) || tahsilatTutari <= 0) {
        alert('Geçersiz tutar');
        return;
    }
    
    // Toplu tahsilat yap
    fetch('toplu-tahsilat.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            kayitlar: kayitlar,
            tutar: tahsilatTutari
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Toplu tahsilat başarıyla kaydedildi');
            window.location.reload();
        } else {
            alert('Hata: ' + data.error);
        }
    })
    .catch(error => {
        alert('Bir hata oluştu: ' + error.message);
    });
}

// Ödemeleri gör
function odemelerGor(id) {
    window.location.href = `odemeler.php?id=${id}`;
}

// WhatsApp mesajı gönder
function whatsappGonder(id) {
    fetch(`whatsapp-mesaj.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.open(data.url, '_blank');
            } else {
                alert('Hata: ' + data.error);
            }
        })
        .catch(error => {
            alert('Bir hata oluştu: ' + error.message);
        });
}

// Tahsilat tutarı kontrolü
document.querySelector('input[name="tutar"]').addEventListener('input', function() {
    const max = parseFloat(this.max);
    const value = parseFloat(this.value);
    
    if (value > max) {
        alert(`Tahsilat tutarı kalan borçtan (${max} ₺) fazla olamaz`);
        this.value = max;
    }
});
</script>

<?php require_once '../../includes/footer.php'; ?> 