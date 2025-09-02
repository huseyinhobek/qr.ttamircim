<?php
require_once '../../includes/config.php';
checkLogin();

// Filtreleme
$where = "WHERE 1=1";
if (isset($_GET['durum'])) {
    if (!empty($_GET['durum'])) {
        if ($_GET['durum'] == 'SERVISTE') {
            // Serviste seçeneği seçildiğinde BEKLEMEDE, ISLEMDE, TAMAMLANDI ve IADE_EDILECEK durumundaki cihazları göster
            $where .= " AND sk.durum IN ('BEKLEMEDE', 'ISLEMDE', 'TAMAMLANDI', 'IADE_EDILECEK')";
        } else {
            $where .= " AND sk.durum = '" . $_GET['durum'] . "'";
        }
    }
    // Boş değer seçildiğinde (Tüm Durumlar) herhangi bir filtreleme yapma
} else {
    // Durum seçilmemişse, varsayılan olarak Serviste seçeneğini uygula
    $where .= " AND sk.durum IN ('BEKLEMEDE', 'ISLEMDE', 'TAMAMLANDI', 'IADE_EDILECEK')";
}

if (isset($_GET['arama']) && !empty($_GET['arama'])) {
    $arama = $_GET['arama'];
    $where .= " AND (
        sk.tt_no LIKE '%$arama%' OR 
        m.ad_soyad LIKE '%$arama%' OR 
        m.telefon LIKE '%$arama%' OR
        sk.marka LIKE '%$arama%' OR 
        sk.model LIKE '%$arama%'
    )";
}

// Servis kayıtlarını getir
$sql = "SELECT sk.*, 
        COALESCE(m.ad_soyad, 'Müşteri bilgisi yok') as ad_soyad,
        COALESCE(m.telefon, '-') as telefon,
        COALESCE(p.ad_soyad, 'Atanmadı') as personel_adi
        FROM servis_kayitlari sk
        LEFT JOIN musteriler m ON sk.musteri_id = m.id
        LEFT JOIN personel p ON sk.personel_id = p.id
        $where
        ORDER BY sk.id DESC";
$stmt = $conn->query($sql);
$kayitlar = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once '../../includes/header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Servis Kayıtları</h2>
        <div>
            <button type="button" class="btn btn-info me-2" onclick="bekleyenCihazlarAnalizi()">
                <i class="fas fa-chart-line"></i> Bekleyen Cihazlar Analizi
            </button>
            <a href="yeni-kayit.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Yeni Kayıt
            </a>
        </div>
    </div>

    <!-- Filtreler -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <input type="text" name="arama" class="form-control" 
                           placeholder="TT No, müşteri adı veya telefon ile ara..." 
                           value="<?php echo $_GET['arama'] ?? ''; ?>">
                </div>
                <div class="col-md-3">
                    <select name="durum" class="form-select">
                        <option value="">Tüm Durumlar</option>
                        <option value="SERVISTE" <?php echo (!isset($_GET['durum']) || $_GET['durum'] == 'SERVISTE') ? 'selected' : ''; ?>>Serviste</option>
                        <option value="BEKLEMEDE" <?php echo (isset($_GET['durum']) && $_GET['durum'] == 'BEKLEMEDE') ? 'selected' : ''; ?>>Beklemede</option>
                        <option value="ISLEMDE" <?php echo (isset($_GET['durum']) && $_GET['durum'] == 'ISLEMDE') ? 'selected' : ''; ?>>İşlemde</option>
                        <option value="TAMAMLANDI" <?php echo (isset($_GET['durum']) && $_GET['durum'] == 'TAMAMLANDI') ? 'selected' : ''; ?>>Tamamlandı</option>
                        <option value="IADE_EDILECEK" <?php echo (isset($_GET['durum']) && $_GET['durum'] == 'IADE_EDILECEK') ? 'selected' : ''; ?>>İade Edilecek</option>
                        <option value="IADE_EDILDI" <?php echo (isset($_GET['durum']) && $_GET['durum'] == 'IADE_EDILDI') ? 'selected' : ''; ?>>İade Edildi</option>
                        <option value="TESLIM_EDILDI" <?php echo (isset($_GET['durum']) && $_GET['durum'] == 'TESLIM_EDILDI') ? 'selected' : ''; ?>>Teslim Edildi</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary">Filtrele</button>
                    <?php if (isset($_GET['arama']) || isset($_GET['durum'])): ?>
                        <a href="servis-listesi.php" class="btn btn-secondary">Temizle</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Servis Listesi -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>TT No</th>
                            <th>Müşteri</th>
                            <th>Cihaz</th>
                            <th>Durum</th>
                            <th>Personel</th>
                            <th>Tarih</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kayitlar as $kayit): ?>
                        <tr>
                            <td><?php echo h($kayit['tt_no']); ?></td>
                            <td>
                                <?php if ($kayit['ad_soyad']): ?>
                                    <a href="javascript:void(0)" onclick="musteriDetayModalAc(<?php echo $kayit['musteri_id']; ?>, <?php echo $kayit['id']; ?>)" class="text-decoration-none">
                                        <?php echo h($kayit['ad_soyad']); ?><br>
                                        <small class="text-muted"><?php echo h($kayit['telefon']); ?></small>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Müşteri bilgisi yok</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo h($kayit['marka']); ?><br>
                                <small class="text-muted"><?php echo h($kayit['model']); ?></small>
                            </td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $kayit['durum'] == 'BEKLEMEDE' ? 'warning' : 
                                        ($kayit['durum'] == 'ISLEMDE' ? 'info' : 
                                        ($kayit['durum'] == 'TAMAMLANDI' ? 'success' : 'secondary')); 
                                ?>">
                                    <?php echo $kayit['durum']; ?>
                                </span>
                            </td>
                            <td><?php echo h($kayit['personel_adi']); ?></td>
                            <td><?php echo date('d.m.Y H:i', strtotime($kayit['kayit_tarihi'])); ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-info" 
                                        onclick="servisDetay(<?php echo $kayit['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-success" 
                                        onclick="servisFis(<?php echo $kayit['id']; ?>)">
                                    <i class="fas fa-print"></i>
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

<!-- Servis Detay Modal -->
<div class="modal fade" id="servisDetayModal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Servis Detayları</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Ajax ile doldurulacak -->
            </div>
        </div>
    </div>
</div>

<!-- Bekleyen Cihazlar Analizi Modal -->
<div class="modal fade" id="bekleyenCihazlarModal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Bekleyen Cihazlar Analizi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <h5 class="card-title">Toplam Tahmini Gelir</h5>
                                <p class="display-6" id="toplamGelir">0.00 ₺</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-danger text-white">
                            <div class="card-body">
                                <h5 class="card-title">Toplam Maliyet</h5>
                                <p class="display-6" id="toplamMaliyet">0.00 ₺</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <h5 class="card-title">Net Kar</h5>
                                <p class="display-6" id="netKar">0.00 ₺</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <h5 class="card-title">Dolar Kuru</h5>
                                <p class="display-6" id="dolarKuru">0.00 ₺</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover" id="bekleyenCihazlarTable">
                        <thead>
                            <tr>
                                <th>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="tumunuSec">
                                    </div>
                                </th>
                                <th>TT No</th>
                                <th>Müşteri</th>
                                <th>Cihaz</th>
                                <th>Arıza</th>
                                <th>Tahmini Ücret (₺)</th>
                                <th>Maliyet ($)</th>
                                <th>Kar (₺)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Ajax ile doldurulacak -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
                <button type="button" class="btn btn-primary" onclick="seciliCihazlariGuncelle()">Seçili Cihazları Güncelle</button>
            </div>
        </div>
    </div>
</div>

<script>
function servisDetay(id) {
    fetch(`servis-detay.php?id=${id}`)
        .then(response => response.text())
        .then(html => {
            const modalElement = document.getElementById('servisDetayModal');
            const modalBody = modalElement.querySelector('.modal-body');
            modalBody.innerHTML = html;
            
            const modal = new bootstrap.Modal(modalElement);
            
            // Modal açılmadan önce
            modalElement.addEventListener('shown.bs.modal', function() {
                // İlk odaklanılabilir elemana odaklan
                const firstFocusable = modalElement.querySelector('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
                if (firstFocusable) {
                    firstFocusable.focus();
                }
            });
            
            // Modal kapanmadan önce
            modalElement.addEventListener('hide.bs.modal', function() {
                // Tüm form elemanlarının disabled özelliğini kaldır
                const formElements = modalElement.querySelectorAll('input, select, textarea, button');
                formElements.forEach(element => {
                    element.disabled = false;
                });
            });
            
            modal.show();
            
            // Form submit olayını dinle
            const form = modalElement.querySelector('#servisDetayForm');
            if (form) {
                form.addEventListener('submit', async function(e) {
                    e.preventDefault();
                    
                    try {
                        const formData = new FormData(this);
                        
                        // FormData içeriğini kontrol et
                        console.log('Gönderilen veriler:');
                        for (let pair of formData.entries()) {
                            console.log(pair[0] + ': ' + pair[1]);
                        }
                        
                        const response = await fetch('servis-detay.php?id=' + id, {
                            method: 'POST',
                            body: formData
                        });
                        
                        const data = await response.text();
                        console.log('Sunucu yanıtı:', data);
                        
                        try {
                            const jsonData = JSON.parse(data);
                            if (jsonData.success) {
                                alert(jsonData.message);
                                modal.hide();
                                window.location.reload(); // Sayfayı yenile
                            } else {
                                alert('Hata: ' + jsonData.error);
                            }
                        } catch (e) {
                            console.error('JSON parse hatası:', e);
                            console.log('Ham veri:', data);
                            alert('Sunucu yanıtı işlenemedi');
                        }
                    } catch (error) {
                        console.error('Hata:', error);
                        alert('Bir hata oluştu: ' + error.message);
                    }
                });
            }
        });
}

function servisFis(id) {
    window.open(`servis-fis.php?id=${id}`, '_blank');
}

function whatsappGonder(id) {
    fetch(`whatsapp-mesaj.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.open(data.url, '_blank');
            } else {
                alert('Hata: ' + data.error);
            }
        });
}

function bekleyenCihazlarAnalizi() {
    fetch('bekleyen-cihazlar-analizi.php')
        .then(response => {
            if (!response.ok) {
                throw new Error('Sunucu yanıt vermedi: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            if (data.error) {
                throw new Error(data.error);
            }
            
            const tbody = document.querySelector('#bekleyenCihazlarTable tbody');
            tbody.innerHTML = '';
            
            // Dolar kurunu göster
            const dolarKuru = data.dolar_kuru;
            document.getElementById('dolarKuru').textContent = dolarKuru.toFixed(2) + ' ₺';
            
            // Toplamları sıfırla
            document.getElementById('toplamGelir').textContent = '0.00 ₺';
            document.getElementById('toplamMaliyet').textContent = '0.00 ₺';
            document.getElementById('netKar').textContent = '0.00 ₺';
            
            data.kayitlar.forEach(item => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>
                        <div class="form-check">
                            <input class="form-check-input cihaz-sec" type="checkbox" value="${item.id}" onchange="hesaplaToplamlar()">
                        </div>
                    </td>
                    <td>${item.tt_no}</td>
                    <td>${item.musteri_adi}</td>
                    <td>${item.marka} ${item.model}</td>
                    <td>${item.ariza}</td>
                    <td>
                        <input type="number" class="form-control form-control-sm tahmini-ucret" 
                               value="${item.tahmini_ucret || 0}" data-id="${item.id}" onchange="hesaplaToplamlar()">
                    </td>
                    <td>
                        <input type="number" class="form-control form-control-sm maliyet" 
                               value="${item.maliyet_dolar || 0}" data-id="${item.id}" onchange="hesaplaToplamlar()">
                        <small class="text-muted">$</small>
                    </td>
                    <td class="kar-hesapla" data-gelir="${item.tahmini_ucret || 0}" data-maliyet="${item.maliyet_dolar || 0}">
                        ${((item.tahmini_ucret || 0) - ((item.maliyet_dolar || 0) * dolarKuru)).toFixed(2)} ₺
                    </td>
                `;
                tbody.appendChild(row);
            });
            
            // Tümünü seç/kaldır işlevselliği
            document.getElementById('tumunuSec').addEventListener('change', function() {
                const checkboxes = document.querySelectorAll('.cihaz-sec');
                checkboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
                hesaplaToplamlar();
            });
            
            new bootstrap.Modal(document.getElementById('bekleyenCihazlarModal')).show();
        })
        .catch(error => {
            console.error('Hata:', error);
            alert('Bekleyen cihazlar analizi yüklenirken bir hata oluştu: ' + error.message);
        });
}

function hesaplaToplamlar() {
    let toplamGelir = 0;
    let toplamMaliyet = 0;
    const dolarKuru = parseFloat(document.getElementById('dolarKuru').textContent);
    
    // Sadece seçili cihazları hesapla
    document.querySelectorAll('.cihaz-sec:checked').forEach(checkbox => {
        const row = checkbox.closest('tr');
        const gelir = parseFloat(row.querySelector('.tahmini-ucret').value) || 0;
        const maliyetDolar = parseFloat(row.querySelector('.maliyet').value) || 0;
        const maliyetTL = maliyetDolar * dolarKuru;
        
        toplamGelir += gelir;
        toplamMaliyet += maliyetTL;
        
        // Kar hücresini güncelle
        const karHesapla = row.querySelector('.kar-hesapla');
        karHesapla.textContent = (gelir - maliyetTL).toFixed(2) + ' ₺';
        karHesapla.dataset.gelir = gelir;
        karHesapla.dataset.maliyet = maliyetDolar;
    });
    
    document.getElementById('toplamGelir').textContent = toplamGelir.toFixed(2) + ' ₺';
    document.getElementById('toplamMaliyet').textContent = toplamMaliyet.toFixed(2) + ' ₺';
    document.getElementById('netKar').textContent = (toplamGelir - toplamMaliyet).toFixed(2) + ' ₺';
}

function seciliCihazlariGuncelle() {
    const seciliCihazlar = [];
    
    document.querySelectorAll('.cihaz-sec:checked').forEach(checkbox => {
        const row = checkbox.closest('tr');
        const id = checkbox.value;
        const tahminiUcret = parseFloat(row.querySelector('.tahmini-ucret').value) || 0;
        const maliyetDolar = parseFloat(row.querySelector('.maliyet').value) || 0;
        
        seciliCihazlar.push({
            id: id,
            tahmini_ucret: tahminiUcret,
            maliyet: maliyetDolar
        });
    });
    
    if (seciliCihazlar.length === 0) {
        alert('Lütfen en az bir cihaz seçin.');
        return;
    }
    
    fetch('bekleyen-cihazlar-guncelle.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(seciliCihazlar)
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Sunucu yanıt vermedi: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            alert('Seçili cihazlar başarıyla güncellendi.');
            bekleyenCihazlarAnalizi(); // Tabloyu yenile
        } else {
            throw new Error(data.error || 'Bilinmeyen bir hata oluştu');
        }
    })
    .catch(error => {
        console.error('Hata:', error);
        alert('Cihazlar güncellenirken bir hata oluştu: ' + error.message);
    });
}

function musteriDetayModalAc(id) {
    fetch(`/modules/musteri/musteri-detay.php?id=${id}`)
        .then(response => response.text())
        .then(html => {
            let modal = document.createElement('div');
            modal.className = 'modal fade';
            modal.id = 'musteriDetayModal';
            modal.innerHTML = `
                <div class="modal-dialog modal-xl">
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
            
            document.body.appendChild(modal);
            new bootstrap.Modal(modal).show();
            
            modal.addEventListener('hidden.bs.modal', function() {
                document.body.removeChild(modal);
            });
        });
}
</script>

<?php require_once '../../includes/footer.php'; ?> 